<?php
// UC-RES-04: Process Parking Reservation Cancellation (step 2 of 2: save)
// Soft delete: the reservation is kept with Status = 'Cancelled'.
// In ONE transaction we:
//   1. set the reservation's Status to 'Cancelled'
//   2. mark its Completed payment as 'Refunded'
//   3. free its spot (AvailableSpots + 1, never above TotalSpots)
//   4. create a 'Cancellation' notification
// If any step fails, everything is rolled back.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';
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

    // Only continue if this request actually cancelled the reservation
    // (protects against a double-submitted form)
    if ($statement->rowCount() === 1) {
        // Refund the payment
        $refund = $pdo->prepare(
            'UPDATE payments SET PaymentStatus = \'Refunded\'
             WHERE ReservationID = ? AND PaymentStatus = \'Completed\''
        );
        $refund->execute([$reservationId]);
        $wasRefunded = $refund->rowCount() > 0;

        // Free the spot, never going above TotalSpots
        $pdo->prepare('UPDATE parking_lots SET AvailableSpots = LEAST(AvailableSpots + 1, TotalSpots) WHERE LotID = ?')
            ->execute([(int) $reservation['LotID']]);

        // Cancellation notification for the driver's inbox
        create_notification(
            $pdo,
            $reservationId,
            'Cancellation',
            'Your reservation ' . sp_res_code($reservationId) . ' at ' . $reservation['LotName']
                . ' on ' . date('M j, Y', strtotime($reservation['ReservationDate'])) . ' was cancelled.'
                . ($wasRefunded ? ' A refund of $' . number_format((float) $reservation['TotalCost'], 2) . ' was issued.' : '')
        );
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
