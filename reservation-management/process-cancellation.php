<?php
// UC-RES-04: Process Parking Reservation Cancellation (step 2 of 2: save)
// Soft delete: the reservation is kept with Status = 'Cancelled'.
// In ONE transaction we cancel the reservation and free its spot
// (AvailableSpots + 1, never above TotalSpots).

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

// Only accept cancellation requests submitted through POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sp_redirect('reservations.php');
}
sp_require_csrf();

$reservationId = sp_parse_reservation_id($_POST['reservation_id'] ?? '');

try {
    // Only the owner, and only a Confirmed reservation
    $reservation = sp_load_reservation_or_deny($pdo, $reservationId, true);
    if ($reservation === null || $reservation['Status'] !== 'Confirmed') {
        sp_redirect('reservations.php');
    }

    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'UPDATE reservations SET Status = \'Cancelled\'
         WHERE ReservationID = ? AND UserID = ? AND Status = \'Confirmed\''
    );
    $statement->execute([$reservationId, current_user_id()]);

    // Only free a spot if this request actually cancelled the reservation
    if ($statement->rowCount() === 1) {
        $pdo->prepare('UPDATE parking_lots SET AvailableSpots = LEAST(AvailableSpots + 1, TotalSpots) WHERE LotID = ?')
            ->execute([(int) $reservation['LotID']]);
    }

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sp_log_db_error($exception);
    sp_render_message_page('Unable to Cancel Reservation', 'Your reservation could not be cancelled right now. Nothing was changed. Please try again.', 'reservations.php', 'Back to My Reservations');
}

// Redirect to the cancellation confirmation page
sp_redirect('cancellation-confirmation.php?id=' . $reservationId);
