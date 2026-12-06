<?php
// User Management: View User Details (Read one)
// Lot Managers only. Shows one account plus how many vehicles,
// reservations, and parking lots belong to it (counted with subqueries).

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/user-data.php';

$userId = (int) ($_GET['user_id'] ?? 0);
$user = null;
$pageError = '';

try {
    $user = sp_find_user($pdo, $userId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This user could not be loaded right now. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details | SmartPark Solutions</title>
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
    <h1>User Details</h1>

    <?php if (isset($_GET['updated']) && $user !== null): ?>
        <div class="alert alert-success">The user was updated.</div>
    <?php endif; ?>

    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger mt-4"><?= h($pageError) ?></div>
    <?php elseif ($user === null): ?>
        <div class="alert alert-danger mt-4">The selected user could not be found.</div>
    <?php else: ?>
        <div class="card mt-4 mb-4" style="max-width: 720px;">
            <div class="card-header"><?= h($user['Name']) ?> (<?= h($user['Username']) ?>)</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Username</dt>
                    <dd class="col-sm-8"><?= h($user['Username']) ?></dd>

                    <dt class="col-sm-4">Name</dt>
                    <dd class="col-sm-8"><?= h($user['Name']) ?></dd>

                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><?= h($user['Email']) ?></dd>

                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8"><?= $user['Phone'] !== null ? h($user['Phone']) : '<span class="text-muted">Not provided</span>' ?></dd>

                    <dt class="col-sm-4">Role</dt>
                    <dd class="col-sm-8"><?= h($userRoles[$user['Role']] ?? $user['Role']) ?></dd>

                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= h(date('F j, Y g:i A', strtotime($user['CreatedAt']))) ?></dd>
                </dl>

                <hr>

                <!-- Related record counts -->
                <div class="row text-center g-3">
                    <div class="col-4">
                        <div class="sp-cost-box">
                            <div class="sp-cost-label">Vehicles</div>
                            <div class="sp-cost-value"><?= (int) $user['VehicleCount'] ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="sp-cost-box">
                            <div class="sp-cost-label">Reservations</div>
                            <div class="sp-cost-value"><?= (int) $user['ReservationCount'] ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="sp-cost-box">
                            <div class="sp-cost-label">Lots Managed</div>
                            <div class="sp-cost-value"><?= (int) $user['LotCount'] ?></div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="user-update.php?user_id=<?= (int) $user['UserID'] ?>" class="btn btn-warning">Edit User</a>
                    <?php if ((int) $user['UserID'] !== current_user_id()): ?>
                        <a href="user-delete.php?user_id=<?= (int) $user['UserID'] ?>" class="btn btn-danger">Delete User</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <p><a href="users.php">Back to users</a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
