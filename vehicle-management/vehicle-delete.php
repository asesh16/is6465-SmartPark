<?php
// Vehicle Management: Delete Vehicle (Delete)
// Drivers only, and only their own vehicles. GET shows a confirmation page;
// POST (with CSRF) deletes. A vehicle used by any reservation is protected by
// a FOREIGN KEY (ON DELETE RESTRICT), so we show a clear message instead.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/vehicle-data.php';

$vehicleId = (int) ($_POST['vehicle_id'] ?? $_GET['vehicle_id'] ?? 0);
$vehicle = null;
$pageError = '';

try {
    $vehicle = sp_find_vehicle($pdo, $vehicleId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This vehicle could not be loaded right now. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $vehicle !== null) {
    sp_require_csrf();

    try {
        $statement = $pdo->prepare('DELETE FROM vehicles WHERE VehicleID = ? AND UserID = ?');
        $statement->execute([$vehicleId, current_user_id()]);

        sp_redirect('vehicles.php?deleted=' . urlencode($vehicle['LicensePlate']));
    } catch (PDOException $exception) {
        if (sp_is_fk_error($exception)) {
            $pageError = 'This vehicle is used by ' . (int) $vehicle['ReservationCount']
                . ' reservation(s) and can\'t be deleted. Your reservation history must be kept.';
        } else {
            sp_log_db_error($exception);
            $pageError = 'The vehicle could not be deleted right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Vehicle | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'vehicles';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">
    <div class="card mx-auto" style="max-width: 560px;">
        <div class="card-body p-4 p-md-5 text-center">

            <?php if ($vehicle === null): ?>
                <h1 class="h3 mb-3">Unable to delete vehicle</h1>
                <p class="mb-4"><?= $pageError !== '' ? h($pageError) : 'The selected vehicle could not be found.' ?></p>
                <a href="vehicles.php" class="btn btn-secondary">Back to my vehicles</a>

            <?php elseif ($pageError !== ''): ?>
                <h1 class="h3 mb-3">This vehicle cannot be deleted</h1>
                <div class="alert alert-danger"><?= h($pageError) ?></div>
                <a href="vehicles.php" class="btn btn-secondary">Back to my vehicles</a>

            <?php else: ?>
                <h1 class="h3 mb-3">Delete this vehicle?</h1>
                <p class="mb-2">
                    <strong><?= h($vehicle['LicensePlate']) ?></strong>
                    (<?= h(trim(($vehicle['Color'] ?? '') . ' ' . $vehicle['VehicleType'])) ?>) will be removed.
                </p>
                <p class="text-muted mb-4">This action cannot be undone.</p>

                <form action="vehicle-delete.php" method="POST" class="d-flex justify-content-center flex-wrap gap-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="vehicle_id" value="<?= (int) $vehicleId ?>">
                    <a href="vehicles.php" class="btn btn-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Delete this vehicle</button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
