<?php
// UC-LOT View Parking Lot Details (Read one)
// Loads one lot by LotID from parking_lots (JOIN users for the manager's name).
// The lot's own manager can edit or delete it; drivers can reserve it.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/lot-data.php';

$lotId = (int) ($_GET['lot_id'] ?? 0);
$selectedLot = null;
$pageError = '';

try {
    $selectedLot = sp_find_lot($pdo, $lotId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This parking lot could not be loaded right now. Please try again later.';
}

// Only the manager who owns the lot may edit or delete it
$ownsLot = $selectedLot !== null && $isLotManager && (int) $selectedLot['ManagerID'] === current_user_id();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parking Lot Details | SmartPark Solutions</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Shared SmartPark CSS -->
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">

<?php
$basePath = '../';
$activePage = $isLotManager ? 'lots' : 'find';
require __DIR__ . '/../includes/header.php';
?>

    <main class="container mt-5 mb-5">
        <h1>Parking Lot Details</h1>

        <?php if ($pageError !== ''): ?>

            <div class="alert alert-danger mt-4"><?= h($pageError) ?></div>

        <?php elseif ($selectedLot === null): ?>

            <div class="alert alert-danger mt-4">
                The selected parking lot could not be found.
            </div>

        <?php else: ?>

            <div class="card mt-4 mb-4" style="max-width: 720px;">
                <div class="card-body">
                    <h2><?= h($selectedLot['Name']) ?></h2>

                    <dl>
                        <dt>Address</dt>
                        <dd><?= h($selectedLot['Address']) ?></dd>

                        <dt>Coordinates</dt>
                        <dd>
                            <?php if ($selectedLot['Latitude'] !== null && $selectedLot['Longitude'] !== null): ?>
                                <?= h($selectedLot['Latitude']) ?>, <?= h($selectedLot['Longitude']) ?>
                            <?php else: ?>
                                <span class="text-muted">Not provided</span>
                            <?php endif; ?>
                        </dd>

                        <dt>Total Spots</dt>
                        <dd><?= h($selectedLot['TotalSpots']) ?></dd>

                        <dt>Available Spots</dt>
                        <dd><?= h($selectedLot['AvailableSpots']) ?></dd>

                        <dt>Hourly Rate</dt>
                        <dd>$<?= h(number_format((float) $selectedLot['HourlyRate'], 2)) ?></dd>

                        <dt>Lot Manager</dt>
                        <dd><?= h($selectedLot['ManagerName']) ?></dd>

                        <dt>Last Updated</dt>
                        <dd><?= h(date('F j, Y g:i A', strtotime($selectedLot['LastUpdated']))) ?></dd>
                    </dl>

                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($ownsLot): ?>
                            <a href="lot-update.php?lot_id=<?= (int) $selectedLot['LotID'] ?>" class="btn btn-warning">Edit Parking Lot</a>
                            <a href="lot-delete.php?lot_id=<?= (int) $selectedLot['LotID'] ?>" class="btn btn-danger">Delete Parking Lot</a>
                        <?php elseif ($isLotManager): ?>
                            <span class="text-muted">This lot is managed by another Lot Manager.</span>
                        <?php elseif ((int) $selectedLot['AvailableSpots'] > 0): ?>
                            <a href="../reservation-management/create-reservation.php?lot_id=<?= (int) $selectedLot['LotID'] ?>" class="btn btn-success">
                                Reserve a Spot Here
                            </a>
                        <?php else: ?>
                            <span class="badge bg-secondary">This lot is full</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php endif; ?>

        <p><a href="lot-list.php<?= $isLotManager && !$ownsLot ? '?mode=find' : '' ?>">Back to parking lots</a></p>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
