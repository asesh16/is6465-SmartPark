<?php
// UC-LOT Delete Parking Lot (Delete)
// Lot Managers only, and only for lots they manage.
// GET shows a confirmation page; POST (with CSRF token) deletes the row.
// A lot that still has reservations is protected by a FOREIGN KEY
// (ON DELETE RESTRICT), so MySQL refuses the delete and we explain why.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/lot-data.php';

// Find the lot from the URL or the submitted form
$lotId = (int) ($_POST['lot_id'] ?? $_GET['lot_id'] ?? 0);
$selectedLot = null;
$pageError = '';

try {
    $selectedLot = sp_find_lot($pdo, $lotId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This parking lot could not be loaded right now. Please try again later.';
}

// Ownership check: managers may only delete their own lots
if ($selectedLot !== null && (int) $selectedLot['ManagerID'] !== current_user_id()) {
    sp_deny();
}

// Delete only after the Lot Manager confirms
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedLot !== null) {
    sp_require_csrf();

    try {
        $statement = $pdo->prepare('DELETE FROM parking_lots WHERE LotID = ? AND ManagerID = ?');
        $statement->execute([$lotId, current_user_id()]);

        sp_redirect('lot-list.php?deleted=' . urlencode($selectedLot['Name']));
    } catch (PDOException $exception) {
        if (sp_is_fk_error($exception)) {
            $pageError = 'This lot has reservations and can\'t be deleted. '
                . 'Its reservation history must be kept.';
        } else {
            sp_log_db_error($exception);
            $pageError = 'The parking lot could not be deleted right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Parking Lot | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'lots';
require __DIR__ . '/../includes/header.php';
?>

    <main class="container mt-5 mb-5">
        <div class="card mx-auto" style="max-width: 560px;">

            <?php if ($selectedLot === null): ?>

                <!-- Lot not found -->
                <div class="card-body p-4 p-md-5 text-center">
                    <h1 class="h3 mb-3">Unable to delete parking lot</h1>
                    <p class="mb-4"><?= $pageError !== '' ? h($pageError) : 'The selected parking lot could not be found.' ?></p>
                    <a href="lot-list.php" class="btn btn-secondary">Back to parking lots</a>
                </div>

            <?php elseif ($pageError !== ''): ?>

                <!-- Delete refused (e.g. the lot has reservations) -->
                <div class="card-body p-4 p-md-5 text-center">
                    <h1 class="h3 mb-3">This lot cannot be deleted</h1>
                    <div class="alert alert-danger"><?= h($pageError) ?></div>
                    <a href="lot-list.php" class="btn btn-secondary">Back to parking lots</a>
                </div>

            <?php else: ?>

                <!-- Deletion confirmation (lot-delete wireframe) -->
                <div class="card-body p-4 p-md-5 text-center">
                    <h1 class="h3 mb-3">Delete this parking lot?</h1>
                    <p class="mb-2">
                        <strong><?= h($selectedLot['Name']) ?></strong> will be removed.
                    </p>
                    <p class="text-muted mb-4">This action cannot be undone.</p>

                    <form action="lot-delete.php" method="POST" class="d-flex justify-content-center flex-wrap gap-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="lot_id" value="<?= (int) $lotId ?>">

                        <a href="lot-list.php" class="btn btn-secondary px-4">Cancel</a>

                        <button type="submit" class="btn btn-danger px-4">Delete this lot</button>
                    </form>
                </div>

            <?php endif; ?>

        </div>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
