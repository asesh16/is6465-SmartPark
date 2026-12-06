<?php
// UC-LOT Add Parking Lot (Create)
// Lot Managers only. Inserts a new row into parking_lots with
// ManagerID = the logged-in manager. Lot names must be unique.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/lot-data.php';

$formValues = sp_read_lot_input([]);
$errors = [];
$pageError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sp_require_csrf();

    // Receive the submitted lot details. If Available Spots is left blank,
    // a new lot starts with every spot available.
    $formValues = sp_read_lot_input($_POST);
    if ($formValues['available_spots'] === '') {
        $formValues['available_spots'] = $formValues['total_spots'];
    }

    try {
        $errors = sp_validate_lot($pdo, $formValues);

        if (empty($errors)) {
            $values = sp_lot_values($formValues);

            $statement = $pdo->prepare(
                'INSERT INTO parking_lots
                    (ManagerID, Name, Address, Latitude, Longitude, TotalSpots, AvailableSpots, HourlyRate)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                current_user_id(),
                $values['name'],
                $values['address'],
                $values['latitude'],
                $values['longitude'],
                $values['total_spots'],
                $values['available_spots'],
                $values['hourly_rate'],
            ]);

            sp_redirect('lot-list.php?added=' . urlencode($values['name']));
        }
    } catch (PDOException $exception) {
        if (sp_is_duplicate_error($exception)) {
            $errors['name'] = 'A parking lot with this name already exists.';
        } else {
            sp_log_db_error($exception);
            $pageError = 'The parking lot could not be saved right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add a Parking Lot | SmartPark Solutions</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Shared SmartPark CSS -->
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'lots';
require __DIR__ . '/../includes/header.php';
?>

    <main class="container mt-5 mb-5">
        <h1>Add a Parking Lot</h1>

        <!-- Collect the details for a new lot. -->
        <div class="card mt-4" style="max-width: 720px;">
            <div class="card-body">

                <?php if ($pageError !== ''): ?>
                    <div class="alert alert-danger"><?= h($pageError) ?></div>
                <?php elseif (!empty($errors)): ?>
                    <div class="alert alert-danger">Please correct the highlighted fields.</div>
                <?php endif; ?>

                <form action="lot-add.php" method="POST" novalidate>
                    <?= csrf_field() ?>

                    <?php require __DIR__ . '/lot-form-fields.php'; ?>

                    <!-- Return to the lot list or save the new lot -->
                    <div class="d-flex flex-wrap gap-2">
                        <a href="lot-list.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save parking lot</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
