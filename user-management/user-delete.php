<?php
// User Management: Delete User (Delete)
// Lot Managers only. GET shows a confirmation page; POST (with CSRF) deletes.
// A manager cannot delete their own account.
// FOREIGN KEYS protect history: a user with reservations, or a manager who
// still manages parking lots, cannot be deleted (ON DELETE RESTRICT).
// The user's vehicles are removed automatically (ON DELETE CASCADE).

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/user-data.php';

$userId = (int) ($_POST['user_id'] ?? $_GET['user_id'] ?? 0);
$user = null;
$pageError = '';

try {
    $user = sp_find_user($pdo, $userId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This user could not be loaded right now. Please try again later.';
}

$isOwnAccount = ($userId === current_user_id());

if ($user !== null && $isOwnAccount) {
    $pageError = 'You cannot delete your own account while you are signed in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user !== null && !$isOwnAccount) {
    sp_require_csrf();

    try {
        $statement = $pdo->prepare('DELETE FROM users WHERE UserID = ?');
        $statement->execute([$userId]);

        sp_redirect('users.php?deleted=' . urlencode($user['Username']));
    } catch (PDOException $exception) {
        if (sp_is_fk_error($exception)) {
            // Explain which related records are blocking the delete
            $reasons = [];
            if ((int) $user['ReservationCount'] > 0) {
                $reasons[] = 'has ' . (int) $user['ReservationCount'] . ' reservation(s)';
            }
            if ((int) $user['LotCount'] > 0) {
                $reasons[] = 'manages ' . (int) $user['LotCount'] . ' parking lot(s)';
            }
            $pageError = 'This user ' . ($reasons ? implode(' and ', $reasons) : 'has related records')
                . ' and can\'t be deleted.';
        } else {
            sp_log_db_error($exception);
            $pageError = 'The user could not be deleted right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete User | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'users';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">
    <div class="card mx-auto" style="max-width: 560px;">
        <div class="card-body p-4 p-md-5 text-center">

            <?php if ($user === null): ?>
                <h1 class="h3 mb-3">Unable to delete user</h1>
                <p class="mb-4"><?= $pageError !== '' ? h($pageError) : 'The selected user could not be found.' ?></p>
                <a href="users.php" class="btn btn-secondary">Back to users</a>

            <?php elseif ($pageError !== ''): ?>
                <h1 class="h3 mb-3">This user cannot be deleted</h1>
                <div class="alert alert-danger"><?= h($pageError) ?></div>
                <a href="user-details.php?user_id=<?= (int) $userId ?>" class="btn btn-secondary">Back to user</a>

            <?php else: ?>
                <h1 class="h3 mb-3">Delete this user?</h1>
                <p class="mb-2">
                    <strong><?= h($user['Name']) ?></strong> (<?= h($user['Username']) ?>) will be removed,
                    along with <?= (int) $user['VehicleCount'] ?> registered vehicle(s).
                </p>
                <p class="text-muted mb-4">This action cannot be undone.</p>

                <form action="user-delete.php" method="POST" class="d-flex justify-content-center flex-wrap gap-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $userId ?>">
                    <a href="users.php" class="btn btn-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Delete this user</button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
