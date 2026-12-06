<?php
// UC-RES-03: Update Parking Reservation (step 3 of 3: save)
// Validates again, then in ONE transaction:
//   - updates the reservation (lot, vehicle, date, times, TotalCost)
//   - updates the Completed payment's Amount to the new TotalCost
//   - if the lot changed: frees a spot at the old lot and takes one at the new lot
// The ReservationID and Confirmed status are kept.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';
require_once __DIR__ . '/../includes/error-page.php';

// Only accept POST requests from the Review Changes page
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sp_redirect('reservations.php');
}
sp_require_csrf();

$reservationId = sp_parse_reservation_id($_POST['reservation_id'] ?? '');
$input = sp_read_reservation_input($_POST);
$backUrl = 'edit-reservation.php?id=' . $reservationId;

try {
    $original = sp_load_reservation_or_deny($pdo, $reservationId, true);

    if ($original === null || !sp_reservation_is_editable($original)) {
        sp_redirect('reservations.php');
    }

    $result = sp_validate_reservation($pdo, $input, $original);
    if (!empty($result['errors'])) {
        sp_render_error_page('Unable to Update Reservation', $result['errors'], $backUrl, 'Back to Edit Reservation', 'reservations');
    }

    $oldLotId = (int) $original['LotID'];
    $newLotId = (int) $input['lot_id'];

    $pdo->beginTransaction();

    // Moving to a different lot: lock the new lot and make sure a spot is still open
    if ($newLotId !== $oldLotId) {
        $statement = $pdo->prepare('SELECT AvailableSpots FROM parking_lots WHERE LotID = ? FOR UPDATE');
        $statement->execute([$newLotId]);
        if ((int) $statement->fetchColumn() <= 0) {
            $pdo->rollBack();
            sp_render_error_page('Unable to Update Reservation', ['That parking lot just filled up. Please choose another lot.'], $backUrl, 'Back to Edit Reservation', 'reservations');
        }
    }

    // Save the changes (WHERE also checks owner and status)
    $statement = $pdo->prepare(
        'UPDATE reservations
         SET LotID = ?, VehicleID = ?, ReservationDate = ?, StartTime = ?, EndTime = ?, TotalCost = ?
         WHERE ReservationID = ? AND UserID = ? AND Status = \'Confirmed\''
    );
    $statement->execute([
        $newLotId, (int) $input['vehicle_id'], $input['reservation_date'],
        $input['start_time'], $input['end_time'], $result['cost'],
        $reservationId, current_user_id(),
    ]);

    // Keep the payment in step with the new total cost
    $pdo->prepare(
        'UPDATE payments SET Amount = ? WHERE ReservationID = ? AND PaymentStatus = \'Completed\''
    )->execute([$result['cost'], $reservationId]);

    // Move the reserved spot from the old lot to the new lot
    if ($newLotId !== $oldLotId) {
        $pdo->prepare('UPDATE parking_lots SET AvailableSpots = LEAST(AvailableSpots + 1, TotalSpots) WHERE LotID = ?')
            ->execute([$oldLotId]);
        $pdo->prepare('UPDATE parking_lots SET AvailableSpots = AvailableSpots - 1 WHERE LotID = ?')
            ->execute([$newLotId]);
    }

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sp_log_db_error($exception);
    sp_render_error_page('Unable to Update Reservation', ['Your changes could not be saved. The original reservation was kept.'], $backUrl, 'Back to Edit Reservation', 'reservations');
}

// Show the updated Reservation Details page
sp_redirect('reservation-details.php?id=' . $reservationId . '&updated=1');
