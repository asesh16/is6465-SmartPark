<?php
// UC-LOT Update Parking Lot (Update)
// Lot Managers only, and only for lots they manage (ManagerID = their UserID).
// Another manager's lot sends the user to the Access Denied page.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/lot-data.php';

// Find the lot to edit from the URL or the submitted form
$lotId = (int) ($_POST['lot_id'] ?? $_GET['lot_id'] ?? 0);
$selectedLot = null;
$errors = [];
$pageError = '';

try {
    $selectedLot = sp_find_lot($pdo, $lotId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This parking lot could not be loaded right now. Please try again later.';
}

// Ownership check: managers may only edit their own lots
if ($selectedLot !== null && (int) $selectedLot['ManagerID'] !== current_user_id()) {
    sp_deny();
}

if ($selectedLot !== null) {

    // Start with the lot's current values
    $formValues = [
        'name' => $selectedLot['Name'],
        'address' => $selectedLot['Address'],
        'latitude' => (string) ($selectedLot['Latitude'] ?? ''),
        'longitude' => (string) ($selectedLot['Longitude'] ?? ''),
        'total_spots' => (string) $selectedLot['TotalSpots'],
        'available_spots' => (string) $selectedLot['AvailableSpots'],
        'hourly_rate' => number_format((float) $selectedLot['HourlyRate'], 2, '.', ''),
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        sp_require_csrf();

        $formValues = sp_read_lot_input($_POST);

        try {
            $errors = sp_validate_lot($pdo, $formValues, $lotId);

            if (empty($errors)) {
                $values = sp_lot_values($formValues);

                // WHERE includes ManagerID so a manager can never update someone else's lot
                $statement = $pdo->prepare(
                    'UPDATE parking_lots
                     SET Name = ?, Address = ?, Latitude = ?, Longitude = ?,
                         TotalSpots = ?, AvailableSpots = ?, HourlyRate = ?
                     WHERE LotID = ? AND ManagerID = ?'
                );
                $statement->execute([
                    $values['name'],
                    $values['address'],
                    $values['latitude'],
                    $values['longitude'],
                    $values['total_spots'],
                    $values['available_spots'],
                    $values['hourly_rate'],
                    $lotId,
                    current_user_id(),
                ]);

                sp_redirect('lot-list.php?updated=' . urlencode($values['name']));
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
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Parking Lot | SmartPark Solutions</title>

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

        <?php if ($selectedLot === null): ?>

            <h1 class="mb-4">Edit a Parking Lot</h1>

            <div class="alert alert-danger">
                <?= $pageError !== '' ? h($pageError) : 'The selected parking lot could not be found.' ?>
            </div>

            <a href="lot-list.php" class="btn btn-secondary">Back to parking lots</a>

        <?php else: ?>

            <h1 class="mb-2">Editing <?= h($selectedLot['Name']) ?></h1>
            <p class="text-muted mb-4">
                Update the parking lot information below.
            </p>

            <div class="card" style="max-width: 720px;">
                <div class="card-body p-4">

                    <?php if ($pageError !== ''): ?>
                        <div class="alert alert-danger"><?= h($pageError) ?></div>
                    <?php elseif (!empty($errors)): ?>
                        <div class="alert alert-danger">Please correct the highlighted fields.</div>
                    <?php endif; ?>

                    <form action="lot-update.php" method="POST" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="lot_id" value="<?= (int) $lotId ?>">

                        <?php require __DIR__ . '/lot-form-fields.php'; ?>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="lot-list.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save parking lot</button>
                        </div>
                    </form>

                </div>
            </div>

        <?php endif; ?>

    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
