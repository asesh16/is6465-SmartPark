<?php
// =====================================================================
// Interactive Use Case 2: Lot Manager Usage Report
// Lot Managers only. Shows usage and revenue for the lots THEY manage.
//
// How the main query works (one SELECT with JOINs + GROUP BY):
//
//   parking_lots l                         -- start from the manager's lots
//     LEFT JOIN reservations r             -- each lot's reservations in the
//       ON r.LotID = l.LotID                  date range (LEFT JOIN keeps lots
//      AND r.ReservationDate BETWEEN ? AND ?  that have no reservations)
//     LEFT JOIN payments p                 -- each reservation's payments
//       ON p.ReservationID = r.ReservationID
//   WHERE l.ManagerID = ?                  -- only this manager's lots
//   GROUP BY l.LotID                       -- one result row per lot
//
// Per lot we then calculate:
//   - total / confirmed / completed / cancelled reservations
//       COUNT(DISTINCT ...) so a reservation with several payment rows is
//       still counted once
//   - revenue = SUM of payments with PaymentStatus 'Completed' only
//       (Refunded payments are excluded)
//   - current occupancy % = (TotalSpots - AvailableSpots) / TotalSpots
//
// Filters: date range (default last 30 days to 30 days ahead) and one lot.
// Clicking a lot opens usage-lot-details.php (the drill-down).
// =====================================================================

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/report-data.php';

$range = sp_report_date_range($_GET);
$from = $range['from'];
$to = $range['to'];
$notices = $range['errors'];
$lotFilter = (int) ($_GET['lot_id'] ?? 0);

$managerLots = [];
$rows = [];
$pageError = '';

try {
    $managerLots = sp_manager_lots($pdo, current_user_id());

    // Ignore a lot filter that is not one of this manager's lots
    $lotIds = array_map('intval', array_column($managerLots, 'LotID'));
    if ($lotFilter !== 0 && !in_array($lotFilter, $lotIds, true)) {
        $notices[] = 'That lot is not one of yours, so all of your lots are shown.';
        $lotFilter = 0;
    }

    $sql = "SELECT l.LotID, l.Name, l.TotalSpots, l.AvailableSpots,
                   COUNT(DISTINCT r.ReservationID) AS TotalReservations,
                   COUNT(DISTINCT CASE WHEN r.Status = 'Confirmed' THEN r.ReservationID END) AS ConfirmedCount,
                   COUNT(DISTINCT CASE WHEN r.Status = 'Completed' THEN r.ReservationID END) AS CompletedCount,
                   COUNT(DISTINCT CASE WHEN r.Status = 'Cancelled' THEN r.ReservationID END) AS CancelledCount,
                   COALESCE(SUM(CASE WHEN p.PaymentStatus = 'Completed' THEN p.Amount ELSE 0 END), 0) AS Revenue,
                   ROUND((l.TotalSpots - l.AvailableSpots) / l.TotalSpots * 100, 1) AS OccupancyPct
            FROM parking_lots l
            LEFT JOIN reservations r
                   ON r.LotID = l.LotID
                  AND r.ReservationDate BETWEEN ? AND ?
            LEFT JOIN payments p
                   ON p.ReservationID = r.ReservationID
            WHERE l.ManagerID = ?";
    $params = [$from, $to, current_user_id()];

    if ($lotFilter !== 0) {
        $sql .= ' AND l.LotID = ?';
        $params[] = $lotFilter;
    }

    $sql .= ' GROUP BY l.LotID, l.Name, l.TotalSpots, l.AvailableSpots
              ORDER BY Revenue DESC, l.Name';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $rows = $statement->fetchAll();
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'The usage report could not be loaded right now. Please try again later.';
}

// Summary cards: totals across the rows above
$totalRevenue = 0.0;
$totalReservations = 0;
$totalCancelled = 0;
foreach ($rows as $row) {
    $totalRevenue += (float) $row['Revenue'];
    $totalReservations += (int) $row['TotalReservations'];
    $totalCancelled += (int) $row['CancelledCount'];
}
$cancellationRate = $totalReservations > 0 ? $totalCancelled / $totalReservations * 100 : 0;

// Keep the current filters on the drill-down links
$filterQuery = 'from=' . urlencode($from) . '&to=' . urlencode($to);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usage Report | SmartPark Solutions</title>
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
    <h1>Lot Usage Report</h1>
    <p class="text-muted">
        Reservations, revenue, and current occupancy for the parking lots you manage,
        <?= h(sp_report_label($from, $to)) ?>.
    </p>

    <?php foreach ($notices as $notice): ?>
        <div class="alert alert-warning"><?= h($notice) ?></div>
    <?php endforeach; ?>
    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger"><?= h($pageError) ?></div>
    <?php endif; ?>

    <!-- Filters (GET so the report can be bookmarked) -->
    <form action="usage-report.php" method="get" class="card mb-4">
        <div class="card-body d-flex flex-wrap align-items-end gap-3">
            <div>
                <label for="from" class="form-label">From</label>
                <input id="from" name="from" type="date" class="form-control" value="<?= h($from) ?>">
            </div>
            <div>
                <label for="to" class="form-label">To</label>
                <input id="to" name="to" type="date" class="form-control" value="<?= h($to) ?>">
            </div>
            <div>
                <label for="lot-id" class="form-label">Lot</label>
                <select id="lot-id" name="lot_id" class="form-select">
                    <option value="0">All my lots</option>
                    <?php foreach ($managerLots as $lot): ?>
                        <option value="<?= (int) $lot['LotID'] ?>" <?= $lotFilter === (int) $lot['LotID'] ? 'selected' : '' ?>><?= h($lot['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Run Report</button>
            <a href="usage-report.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <!-- Summary cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="sp-cost-box">
                <div class="sp-cost-label">Total Revenue</div>
                <div class="sp-cost-value">$<?= h(number_format($totalRevenue, 2)) ?></div>
                <div class="sp-cost-note">Completed payments only (refunds excluded)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sp-cost-box">
                <div class="sp-cost-label">Total Reservations</div>
                <div class="sp-cost-value"><?= (int) $totalReservations ?></div>
                <div class="sp-cost-note">All statuses in the date range</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sp-cost-box">
                <div class="sp-cost-label">Cancellation Rate</div>
                <div class="sp-cost-value"><?= h(number_format($cancellationRate, 1)) ?>%</div>
                <div class="sp-cost-note"><?= (int) $totalCancelled ?> of <?= (int) $totalReservations ?> reservations cancelled</div>
            </div>
        </div>
    </div>

    <?php if ($pageError === '' && empty($rows)): ?>
        <div class="alert alert-info">You do not manage any parking lots yet. <a href="../lot-management/lot-add.php">Add a lot</a>.</div>
    <?php elseif (!empty($rows)): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Lot</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Confirmed</th>
                        <th class="text-end">Completed</th>
                        <th class="text-end">Cancelled</th>
                        <th class="text-end">Revenue</th>
                        <th style="min-width: 180px;">Current Occupancy</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <a href="usage-lot-details.php?lot_id=<?= (int) $row['LotID'] ?>&amp;<?= h($filterQuery) ?>"><?= h($row['Name']) ?></a>
                            </td>
                            <td class="text-end"><?= (int) $row['TotalReservations'] ?></td>
                            <td class="text-end"><?= (int) $row['ConfirmedCount'] ?></td>
                            <td class="text-end"><?= (int) $row['CompletedCount'] ?></td>
                            <td class="text-end"><?= (int) $row['CancelledCount'] ?></td>
                            <td class="text-end">$<?= h(number_format((float) $row['Revenue'], 2)) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" role="progressbar" aria-label="Occupancy"
                                         aria-valuenow="<?= h($row['OccupancyPct']) ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" style="width: <?= h($row['OccupancyPct']) ?>%; background-color: var(--sp-accent);"></div>
                                    </div>
                                    <small class="text-nowrap"><?= h($row['OccupancyPct']) ?>%</small>
                                </div>
                                <small class="text-muted"><?= (int) $row['TotalSpots'] - (int) $row['AvailableSpots'] ?> of <?= (int) $row['TotalSpots'] ?> spots taken</small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="text-muted small">Click a lot name to see its reservations in this date range.</p>
    <?php endif; ?>

    <p class="mt-3"><a href="../home.php">&larr; Back to Home</a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
