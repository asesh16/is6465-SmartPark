<?php
// Lot Manager Usage Report: lot drill-down
// Lot Managers only, and only for a lot they manage.
// Lists the lot's reservations in the selected date range with:
//   reservations r
//     JOIN users u      ON u.UserID = r.UserID        -> driver's name
//     JOIN vehicles v   ON v.VehicleID = r.VehicleID  -> license plate
//     LEFT JOIN payments p (latest payment)           -> payment status
//       (LEFT JOIN because Pending reservations may have no payment yet)

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/report-data.php';

$range = sp_report_date_range($_GET);
$from = $range['from'];
$to = $range['to'];
$lotId = (int) ($_GET['lot_id'] ?? 0);

$lot = null;
$reservations = [];
$pageError = '';

try {
    $statement = $pdo->prepare('SELECT LotID, ManagerID, Name, TotalSpots, AvailableSpots FROM parking_lots WHERE LotID = ?');
    $statement->execute([$lotId]);
    $lot = $statement->fetch() ?: null;

    // Ownership check: only the lot's own manager may see its report
    if ($lot !== null && (int) $lot['ManagerID'] !== current_user_id()) {
        sp_deny();
    }

    if ($lot !== null) {
        $statement = $pdo->prepare(
            'SELECT r.ReservationID, r.ReservationDate, r.StartTime, r.EndTime, r.Status, r.TotalCost,
                    u.Name AS DriverName, v.LicensePlate,
                    p.Amount, p.PaymentStatus
             FROM reservations r
             JOIN users u    ON u.UserID = r.UserID
             JOIN vehicles v ON v.VehicleID = r.VehicleID
             LEFT JOIN payments p ON p.PaymentID = (
                 SELECT MAX(p2.PaymentID) FROM payments p2 WHERE p2.ReservationID = r.ReservationID
             )
             WHERE r.LotID = ? AND r.ReservationDate BETWEEN ? AND ?
             ORDER BY r.ReservationDate, r.StartTime'
        );
        $statement->execute([$lotId, $from, $to]);
        $reservations = $statement->fetchAll();
    }
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'The lot report could not be loaded right now. Please try again later.';
}

// Revenue for this lot: Completed payments only
$lotRevenue = 0.0;
foreach ($reservations as $reservation) {
    if ($reservation['PaymentStatus'] === 'Completed') {
        $lotRevenue += (float) $reservation['Amount'];
    }
}

$backUrl = 'usage-report.php?from=' . urlencode($from) . '&to=' . urlencode($to);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lot Usage Details | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'report';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">
    <?php if ($pageError !== ''): ?>
        <h1>Lot Usage Details</h1>
        <div class="alert alert-danger"><?= h($pageError) ?></div>
    <?php elseif ($lot === null): ?>
        <h1>Lot Usage Details</h1>
        <div class="alert alert-danger">The selected parking lot could not be found.</div>
    <?php else: ?>
        <h1><?= h($lot['Name']) ?></h1>
        <p class="text-muted">
            Reservations <?= h(sp_report_label($from, $to)) ?> &middot;
            <?= count($reservations) ?> reservation(s) &middot;
            revenue $<?= h(number_format($lotRevenue, 2)) ?> &middot;
            <?= (int) $lot['TotalSpots'] - (int) $lot['AvailableSpots'] ?> of <?= (int) $lot['TotalSpots'] ?> spots taken now
        </p>

        <?php if (empty($reservations)): ?>
            <div class="alert alert-info">No reservations at this lot in the selected date range.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Reservation</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Driver</th>
                            <th>Vehicle Plate</th>
                            <th class="text-end">Cost</th>
                            <th>Status</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td>
                                    <a href="../reservation-management/reservation-details.php?id=<?= (int) $reservation['ReservationID'] ?>">
                                        <?= h(sp_res_code($reservation['ReservationID'])) ?>
                                    </a>
                                </td>
                                <td><?= h(date('M j, Y', strtotime($reservation['ReservationDate']))) ?></td>
                                <td class="text-nowrap">
                                    <?= h(date('g:i A', strtotime($reservation['StartTime']))) ?> &ndash;
                                    <?= h(date('g:i A', strtotime($reservation['EndTime']))) ?>
                                </td>
                                <td><?= h($reservation['DriverName']) ?></td>
                                <td><?= h($reservation['LicensePlate']) ?></td>
                                <td class="text-end">$<?= h(number_format((float) $reservation['TotalCost'], 2)) ?></td>
                                <td><?= sp_status_badge($reservation['Status']) ?></td>
                                <td><?= $reservation['PaymentStatus'] !== null ? sp_status_badge($reservation['PaymentStatus']) : '<span class="text-muted">No payment</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <a href="<?= h($backUrl) ?>" class="btn btn-secondary mt-3">Back to Usage Report</a>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
