<?php
// =====================================================================
// Interactive Use Case 1: "Reserve and Pay" checkout
// UC-RES-01 step 3 of 3: Confirm Parking Reservation
//
// This use case touches FIVE tables:
//   1. parking_lots  - re-check (and lock) the lot's AvailableSpots, then
//                      take one spot (AvailableSpots - 1)
//   2. vehicles      - the vehicle must belong to the logged-in driver
//                      (checked by sp_validate_reservation)
//   3. reservations  - INSERT the new Confirmed reservation with TotalCost
//   4. payments      - INSERT a Completed payment (Amount = TotalCost) with
//                      a simulated gateway TransactionRef (no card numbers)
//   5. notifications - INSERT a 'Confirmation' notification for the driver
//
// All writes run in ONE database transaction:
//   $pdo->beginTransaction() ... $pdo->commit()
// If any step fails, $pdo->rollBack() undoes every step, so the driver is
// never charged without a reservation (or given a spot without paying).
// =====================================================================

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/reservation-data.php';
require_once __DIR__ . '/../includes/error-page.php';

// Only accept POST requests from the Reservation Summary page
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sp_redirect('create-reservation.php');
}
sp_require_csrf();

$input = sp_read_reservation_input($_POST);
$paymentMethod = is_string($_POST['payment_method'] ?? null) ? $_POST['payment_method'] : '';

$backUrl = 'create-reservation.php';
$backLabel = 'Back to Reservation Form';

try {
    // Validate again before saving (the details came from hidden fields)
    $result = sp_validate_reservation($pdo, $input);
    $errors = $result['errors'];

    if (!in_array($paymentMethod, SP_PAYMENT_METHODS, true)) {
        $errors[] = 'Please choose a payment method.';
    }

    if (!empty($errors)) {
        sp_render_error_page('Unable to Confirm Reservation', $errors, $backUrl, $backLabel, 'reservations');
    }

    $lotId = (int) $input['lot_id'];
    $cost = $result['cost'];

    $pdo->beginTransaction();

    // Step 1: re-check the lot still has an open spot. FOR UPDATE locks the
    // row until COMMIT, so two drivers cannot take the last spot at once.
    $statement = $pdo->prepare('SELECT Name, AvailableSpots FROM parking_lots WHERE LotID = ? FOR UPDATE');
    $statement->execute([$lotId]);
    $lot = $statement->fetch();

    if ($lot === false || (int) $lot['AvailableSpots'] <= 0) {
        $pdo->rollBack();
        sp_render_error_page('Unable to Confirm Reservation', ['This parking lot just filled up. You were not charged. Please choose another lot.'], $backUrl, $backLabel, 'reservations');
    }

    // Step 2: INSERT the Confirmed reservation
    $statement = $pdo->prepare(
        'INSERT INTO reservations (UserID, LotID, VehicleID, ReservationDate, StartTime, EndTime, Status, TotalCost)
         VALUES (?, ?, ?, ?, ?, ?, \'Confirmed\', ?)'
    );
    $statement->execute([
        current_user_id(), $lotId, (int) $input['vehicle_id'],
        $input['reservation_date'], $input['start_time'], $input['end_time'], $cost,
    ]);
    $newReservationId = (int) $pdo->lastInsertId();

    // Step 3: INSERT the payment (simulated gateway approves it immediately)
    $statement = $pdo->prepare(
        'INSERT INTO payments (ReservationID, Amount, PaymentMethod, PaymentStatus, TransactionRef, PaidAt)
         VALUES (?, ?, ?, \'Completed\', ?, NOW())'
    );
    $statement->execute([$newReservationId, $cost, $paymentMethod, sp_generate_transaction_ref($pdo)]);

    // Step 4: take one spot at the lot
    $statement = $pdo->prepare('UPDATE parking_lots SET AvailableSpots = AvailableSpots - 1 WHERE LotID = ?');
    $statement->execute([$lotId]);

    // Step 5: confirmation notification for the driver's inbox
    create_notification(
        $pdo,
        $newReservationId,
        'Confirmation',
        'Your reservation ' . sp_res_code($newReservationId) . ' at ' . $lot['Name']
            . ' on ' . date('M j, Y', strtotime($input['reservation_date']))
            . ' from ' . sp_fmt_time($input['start_time']) . ' to ' . sp_fmt_time($input['end_time'])
            . ' is confirmed. Paid $' . number_format($cost, 2) . ' by ' . $paymentMethod . '.'
    );

    // Everything worked: make all five changes permanent together
    $pdo->commit();
} catch (PDOException $exception) {
    // Something failed: undo every step of the checkout
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sp_log_db_error($exception);
    sp_render_error_page('Unable to Confirm Reservation', ['Your reservation could not be completed. You were not charged and nothing was booked. Please try again.'], $backUrl, $backLabel, 'reservations');
}

sp_redirect('reservation-confirmation.php?id=' . $newReservationId);
