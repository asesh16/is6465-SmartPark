<?php
// UC-RES-01: Confirm Parking Reservation (step 3 of 3: save)
// Validates again (the details came from hidden fields), then in ONE
// transaction inserts the Confirmed reservation and takes one open spot.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';
require_once __DIR__ . '/../includes/error-page.php';

// Only accept POST requests from the Reservation Summary page
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sp_redirect('create-reservation.php');
}
sp_require_csrf();

$input = sp_read_reservation_input($_POST);

try {
    $result = sp_validate_reservation($pdo, $input);

    if (!empty($result['errors'])) {
        sp_render_error_page('Unable to Confirm Reservation', $result['errors'], 'create-reservation.php', 'Back to Reservation Form', 'reservations');
    }

    $pdo->beginTransaction();

    // Lock the lot row and make sure a spot is still open
    $statement = $pdo->prepare('SELECT AvailableSpots FROM parking_lots WHERE LotID = ? FOR UPDATE');
    $statement->execute([(int) $input['lot_id']]);
    if ((int) $statement->fetchColumn() <= 0) {
        $pdo->rollBack();
        sp_render_error_page('Unable to Confirm Reservation', ['This parking lot just filled up. Please choose another lot.'], 'create-reservation.php', 'Back to Reservation Form', 'reservations');
    }

    $statement = $pdo->prepare(
        'INSERT INTO reservations (UserID, LotID, VehicleID, ReservationDate, StartTime, EndTime, Status, TotalCost)
         VALUES (?, ?, ?, ?, ?, ?, \'Confirmed\', ?)'
    );
    $statement->execute([
        current_user_id(), (int) $input['lot_id'], (int) $input['vehicle_id'],
        $input['reservation_date'], $input['start_time'], $input['end_time'], $result['cost'],
    ]);
    $newReservationId = (int) $pdo->lastInsertId();

    $statement = $pdo->prepare('UPDATE parking_lots SET AvailableSpots = AvailableSpots - 1 WHERE LotID = ?');
    $statement->execute([(int) $input['lot_id']]);

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sp_log_db_error($exception);
    sp_render_error_page('Unable to Confirm Reservation', ['Your reservation could not be saved. Nothing was booked. Please try again.'], 'create-reservation.php', 'Back to Reservation Form', 'reservations');
}

sp_redirect('reservation-confirmation.php?id=' . $newReservationId);
