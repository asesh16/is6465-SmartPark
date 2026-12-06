<?php
// User Management: View Users (Read)
// Lot Managers only. Lists every account in the users table,
// with an optional filter by role.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/user-data.php';

// Role filter from the URL: '', 'manager', or 'driver'
$roleFilter = is_string($_GET['role'] ?? null) ? $_GET['role'] : '';
if (!array_key_exists($roleFilter, $userRoles)) {
    $roleFilter = '';
}

$users = [];
$pageError = '';

try {
    if ($roleFilter === '') {
        $statement = $pdo->prepare(
            'SELECT UserID, Username, Name, Email, Phone, Role, CreatedAt FROM users ORDER BY Role DESC, Name'
        );
        $statement->execute();
    } else {
        $statement = $pdo->prepare(
            'SELECT UserID, Username, Name, Email, Phone, Role, CreatedAt FROM users WHERE Role = ? ORDER BY Name'
        );
        $statement->execute([$roleFilter]);
    }
    $users = $statement->fetchAll();
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'Users could not be loaded right now. Please try again later.';
}

// Success messages after Add, Update, or Delete
$message = '';
if (isset($_GET['added'])) {
    $message = 'User ' . $_GET['added'] . ' was added.';
} elseif (isset($_GET['deleted'])) {
    $message = 'User ' . $_GET['deleted'] . ' was deleted.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | SmartPark Solutions</title>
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
    <h1>Manage Users</h1>
    <p class="text-muted">Add, review, update, or remove SmartPark driver and Lot Manager accounts.</p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?= h($message) ?></div>
    <?php endif; ?>
    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger"><?= h($pageError) ?></div>
    <?php endif; ?>

    <!-- Role filter (GET) and the Add User button -->
    <form action="users.php" method="get" class="d-flex flex-wrap align-items-end gap-3 mb-4">
        <div>
            <label for="role-filter" class="form-label">Filter by role</label>
            <select id="role-filter" name="role" class="form-select">
                <option value="">All roles</option>
                <?php foreach ($userRoles as $roleValue => $roleLabel): ?>
                    <option value="<?= h($roleValue) ?>" <?= $roleFilter === $roleValue ? 'selected' : '' ?>><?= h($roleLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($roleFilter !== ''): ?>
            <a href="users.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
        <a href="user-add.php" class="btn btn-primary ms-md-auto">+ Add a User</a>
    </form>

    <?php if ($pageError === '' && empty($users)): ?>
        <div class="alert alert-info">No users found.</div>
    <?php elseif (!empty($users)): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= h($user['Username']) ?></td>
                            <td><?= h($user['Name']) ?></td>
                            <td><?= h($user['Email']) ?></td>
                            <td><?= $user['Phone'] !== null ? h($user['Phone']) : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td>
                                <span class="badge <?= $user['Role'] === 'manager' ? 'bg-primary' : 'bg-info text-dark' ?>">
                                    <?= h($userRoles[$user['Role']] ?? $user['Role']) ?>
                                </span>
                            </td>
                            <td><?= h(date('M j, Y', strtotime($user['CreatedAt']))) ?></td>
                            <td>
                                <a href="user-details.php?user_id=<?= (int) $user['UserID'] ?>" class="btn btn-primary btn-sm">View</a>
                                <a href="user-update.php?user_id=<?= (int) $user['UserID'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                <?php if ((int) $user['UserID'] !== current_user_id()): ?>
                                    <a href="user-delete.php?user_id=<?= (int) $user['UserID'] ?>" class="btn btn-danger btn-sm">Delete</a>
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
