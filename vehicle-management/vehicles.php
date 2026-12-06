<?php
// Vehicle Management: View Vehicles (Read)
//   - Drivers see only their own vehicles (WHERE v.UserID = their UserID)
//     and can add, edit, or delete them.
//   - Lot Managers see every vehicle with its owner's name (JOIN users),
//     read-only.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/vehicle-data.php';

$vehicles = [];
$pageError = '';

try {
    $sql = 'SELECT v.VehicleID, v.LicensePlate, v.VehicleType, v.Color,
                   u.Name AS OwnerName, u.Username AS OwnerUsername
            FROM vehicles v
            JOIN users u ON u.UserID = v.UserID';

    if ($isLotManager) {
        $statement = $pdo->prepare($sql . ' ORDER BY u.Name, v.LicensePlate');
        $statement->execute();
    } else {
        $statement = $pdo->prepare($sql . ' WHERE v.UserID = ? ORDER BY v.LicensePlate');
        $statement->execute([current_user_id()]);
    }

    $vehicles = $statement->fetchAll();
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'Vehicles could not be loaded right now. Please try again later.';
}

$message = '';
if (isset($_GET['added'])) {
    $message = 'Vehicle ' . $_GET['added'] . ' was added.';
} elseif (isset($_GET['updated'])) {
    $message = 'Vehicle ' . $_GET['updated'] . ' was updated.';
} elseif (isset($_GET['deleted'])) {
    $message = 'Vehicle ' . $_GET['deleted'] . ' was deleted.';
}

$pageTitle = $isLotManager ? 'All Vehicles' : 'My Vehicles';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> | SmartPark Solutions</title>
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
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h1 class="mb-0"><?= h($pageTitle) ?></h1>
        <?php if (!$isLotManager): ?>
            <a href="vehicle-add.php" class="btn btn-primary">+ Add a Vehicle</a>
        <?php endif; ?>
    </div>
    <p class="text-muted mt-2">
        <?= $isLotManager
            ? 'Every vehicle registered with SmartPark and the driver who owns it.'
            : 'Register the vehicles you park so you can pick one when you reserve a spot.' ?>
    </p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?= h($message) ?></div>
    <?php endif; ?>
    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger"><?= h($pageError) ?></div>
    <?php endif; ?>

    <?php if ($pageError === '' && empty($vehicles)): ?>
        <div class="card mt-4">
            <div class="card-body text-center p-5">
                <h2 class="h4">No vehicles registered yet</h2>
                <?php if (!$isLotManager): ?>
                    <p class="text-muted">Add a vehicle before making your first reservation.</p>
                    <a href="vehicle-add.php" class="btn btn-primary">Add a Vehicle</a>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif (!empty($vehicles)): ?>
        <div class="table-responsive mt-4">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>License Plate</th>
                        <th>Type</th>
                        <th>Color</th>
                        <?php if ($isLotManager): ?><th>Owner</th><?php endif; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <tr>
                            <td><strong><?= h($vehicle['LicensePlate']) ?></strong></td>
                            <td><?= h($vehicle['VehicleType']) ?></td>
                            <td><?= $vehicle['Color'] !== null && $vehicle['Color'] !== '' ? h($vehicle['Color']) : '<span class="text-muted">&mdash;</span>' ?></td>
                            <?php if ($isLotManager): ?>
                                <td><?= h($vehicle['OwnerName']) ?> <span class="text-muted">(<?= h($vehicle['OwnerUsername']) ?>)</span></td>
                            <?php endif; ?>
                            <td>
                                <a href="vehicle-details.php?vehicle_id=<?= (int) $vehicle['VehicleID'] ?>" class="btn btn-primary btn-sm">View</a>
                                <?php if (!$isLotManager): ?>
                                    <a href="vehicle-update.php?vehicle_id=<?= (int) $vehicle['VehicleID'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="vehicle-delete.php?vehicle_id=<?= (int) $vehicle['VehicleID'] ?>" class="btn btn-danger btn-sm">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="mt-3"><a href="../home.php">&larr; Back to Home</a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
