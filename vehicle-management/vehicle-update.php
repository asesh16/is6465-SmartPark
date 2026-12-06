<?php
// Vehicle Management: Update Vehicle (Update)
// Drivers only, and only their own vehicles (ownership check in
// sp_find_vehicle, plus "AND UserID = ?" in the UPDATE itself).

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/vehicle-data.php';

$vehicleId = (int) ($_POST['vehicle_id'] ?? $_GET['vehicle_id'] ?? 0);
$vehicle = null;
$errors = [];
$pageError = '';

try {
    $vehicle = sp_find_vehicle($pdo, $vehicleId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This vehicle could not be loaded right now. Please try again later.';
}

if ($vehicle !== null) {
    $formValues = [
        'license_plate' => $vehicle['LicensePlate'],
        'vehicle_type' => $vehicle['VehicleType'],
        'color' => $vehicle['Color'] ?? '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        sp_require_csrf();
        $formValues = sp_read_vehicle_input($_POST);

        try {
            $errors = sp_validate_vehicle($pdo, $formValues, $vehicleId);

            if (empty($errors)) {
                $statement = $pdo->prepare(
                    'UPDATE vehicles SET LicensePlate = ?, VehicleType = ?, Color = ?
                     WHERE VehicleID = ? AND UserID = ?'
                );
                $statement->execute([
                    $formValues['license_plate'],
                    $formValues['vehicle_type'],
                    $formValues['color'] === '' ? null : $formValues['color'],
                    $vehicleId,
                    current_user_id(),
                ]);

                sp_redirect('vehicles.php?updated=' . urlencode($formValues['license_plate']));
            }
        } catch (PDOException $exception) {
            if (sp_is_duplicate_error($exception)) {
                $errors['license_plate'] = 'A vehicle with this license plate is already registered.';
            } else {
                sp_log_db_error($exception);
                $pageError = 'The vehicle could not be saved right now. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Vehicle | SmartPark Solutions</title>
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
    <?php if ($vehicle === null): ?>
        <h1>Edit Vehicle</h1>
        <div class="alert alert-danger mt-4">
            <?= $pageError !== '' ? h($pageError) : 'The selected vehicle could not be found.' ?>
        </div>
        <a href="vehicles.php" class="btn btn-secondary">Back to my vehicles</a>
    <?php else: ?>
        <h1>Editing <?= h($vehicle['LicensePlate']) ?></h1>

        <div class="card mt-4" style="max-width: 640px;">
            <div class="card-body">
                <?php if ($pageError !== ''): ?>
                    <div class="alert alert-danger"><?= h($pageError) ?></div>
                <?php elseif (!empty($errors)): ?>
                    <div class="alert alert-danger">Please correct the highlighted fields.</div>
                <?php endif; ?>

                <form action="vehicle-update.php" method="POST" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="vehicle_id" value="<?= (int) $vehicleId ?>">
                    <?php require __DIR__ . '/vehicle-form-fields.php'; ?>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="vehicles.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save vehicle</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
