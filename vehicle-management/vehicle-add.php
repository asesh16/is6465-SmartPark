<?php
// Vehicle Management: Add Vehicle (Create)
// Drivers only. Inserts a vehicle owned by the logged-in driver
// (UserID = current_user_id()). Plates are uppercase and unique.
// Opened with ?return=reservation from the reservation form, it sends the
// driver back to Create Reservation after saving.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/vehicle-data.php';

// Only one known return target is allowed (never redirect to user-supplied URLs)
$returnTo = (($_POST['return'] ?? $_GET['return'] ?? '') === 'reservation') ? 'reservation' : '';

$formValues = sp_read_vehicle_input([]);
$errors = [];
$pageError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sp_require_csrf();
    $formValues = sp_read_vehicle_input($_POST);

    try {
        $errors = sp_validate_vehicle($pdo, $formValues);

        if (empty($errors)) {
            $statement = $pdo->prepare(
                'INSERT INTO vehicles (UserID, LicensePlate, VehicleType, Color) VALUES (?, ?, ?, ?)'
            );
            $statement->execute([
                current_user_id(),
                $formValues['license_plate'],
                $formValues['vehicle_type'],
                $formValues['color'] === '' ? null : $formValues['color'],
            ]);

            if ($returnTo === 'reservation') {
                sp_redirect('../reservation-management/create-reservation.php?vehicle_id=' . (int) $pdo->lastInsertId());
            }
            sp_redirect('vehicles.php?added=' . urlencode($formValues['license_plate']));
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

$cancelUrl = $returnTo === 'reservation' ? '../reservation-management/create-reservation.php' : 'vehicles.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add a Vehicle | SmartPark Solutions</title>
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
    <h1>Add a Vehicle</h1>

    <div class="card mt-4" style="max-width: 640px;">
        <div class="card-body">
            <?php if ($pageError !== ''): ?>
                <div class="alert alert-danger"><?= h($pageError) ?></div>
            <?php elseif (!empty($errors)): ?>
                <div class="alert alert-danger">Please correct the highlighted fields.</div>
            <?php endif; ?>

            <form action="vehicle-add.php" method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="return" value="<?= h($returnTo) ?>">
                <?php require __DIR__ . '/vehicle-form-fields.php'; ?>

                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= h($cancelUrl) ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save vehicle</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
