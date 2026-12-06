<?php
// SmartPark notification helpers (include-only).
// Notifications belong to a reservation (there is no UserID column), so a
// driver's notifications are found through reservations.UserID.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/helpers.php';

// Allowed values for notifications.Type
const SP_NOTIFICATION_TYPES = ['Confirmation', 'Time Limit', 'Cancellation'];

// Insert one unread notification for a reservation and return its ID.
// Called inside the checkout and cancellation transactions, so it uses the
// same $pdo and is rolled back with them if anything fails.
function create_notification(PDO $pdo, int $reservationId, string $type, string $message): int
{
    if (!in_array($type, SP_NOTIFICATION_TYPES, true)) {
        throw new InvalidArgumentException('Unknown notification type: ' . $type);
    }

    // notifications.Message is VARCHAR(255)
    $message = mb_substr(trim($message), 0, 255);

    $statement = $pdo->prepare(
        'INSERT INTO notifications (ReservationID, Type, Message, SentAt, IsRead) VALUES (?, ?, ?, NOW(), 0)'
    );
    $statement->execute([$reservationId, $type, $message]);

    return (int) $pdo->lastInsertId();
}

// Number of unread notifications for a driver (JOIN through reservations)
function sp_unread_notification_count(PDO $pdo, int $userId): int
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM notifications n
         JOIN reservations r ON r.ReservationID = n.ReservationID
         WHERE r.UserID = ? AND n.IsRead = 0'
    );
    $statement->execute([$userId]);

    return (int) $statement->fetchColumn();
}

// Load one notification with its reservation, lot, and driver, or null.
// Ownership rules (anyone else is sent to Access Denied):
//   - a driver may only open notifications for their own reservations
//   - a Lot Manager may only open notifications for reservations at their lots
function sp_load_notification_or_deny(PDO $pdo, int $notificationId): ?array
{
    global $isLotManager;

    $statement = $pdo->prepare(
        'SELECT n.NotificationID, n.ReservationID, n.Type, n.Message, n.SentAt, n.IsRead,
                r.UserID, r.ReservationDate, r.StartTime, r.EndTime,
                l.Name AS LotName, l.ManagerID, u.Name AS DriverName
         FROM notifications n
         JOIN reservations r ON r.ReservationID = n.ReservationID
         JOIN parking_lots l ON l.LotID = r.LotID
         JOIN users u        ON u.UserID = r.UserID
         WHERE n.NotificationID = ?'
    );
    $statement->execute([$notificationId]);
    $notification = $statement->fetch();

    if ($notification === false) {
        return null;
    }

    $allowed = $isLotManager
        ? (int) $notification['ManagerID'] === current_user_id()
        : (int) $notification['UserID'] === current_user_id();

    if (!$allowed) {
        sp_deny();
    }

    return $notification;
}
