<?php
// User Management: Update User (Update)
// Lot Managers only. Edits Name, Email, Phone, and Role.
// The "new password" field is optional: the hash is replaced only if it is filled in.
// Rules: you cannot change your own role, and a Lot Manager who still
// manages parking lots cannot be changed to a Driver.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/user-data.php';

$userId = (int) ($_POST['user_id'] ?? $_GET['user_id'] ?? 0);
$user = null;
$errors = [];
$pageError = '';

try {
    $user = sp_find_user($pdo, $userId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This user could not be loaded right now. Please try again later.';
}

$isOwnAccount = ($userId === current_user_id());

if ($user !== null) {
    // Start with the user's current values
    $formValues = sp_read_user_input([
        'username' => $user['Username'],
        'name' => $user['Name'],
        'email' => $user['Email'],
        'phone' => $user['Phone'] ?? '',
        'role' => $user['Role'],
    ]);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        sp_require_csrf();

        $formValues = sp_read_user_input($_POST);
        $formValues['username'] = $user['Username']; // usernames never change

        // Your own role is fixed (prevents locking yourself out of manager pages)
        if ($isOwnAccount) {
            $formValues['role'] = $user['Role'];
        }

        try {
            $errors = sp_validate_user($pdo, $formValues, $userId);

            if (!isset($errors['role']) && $formValues['role'] === 'driver' && (int) $user['LotCount'] > 0) {
                $errors['role'] = 'This Lot Manager still manages ' . (int) $user['LotCount']
                    . ' parking lot(s), so the role cannot be changed to Driver.';
            }

            if (empty($errors)) {
                $phone = $formValues['phone'] === '' ? null : $formValues['phone'];

                if ($formValues['password'] !== '') {
                    // New password entered: store a new bcrypt hash
                    $statement = $pdo->prepare(
                        'UPDATE users SET Name = ?, Email = ?, Phone = ?, Role = ?, PasswordHash = ? WHERE UserID = ?'
                    );
                    $statement->execute([
                        $formValues['name'], $formValues['email'], $phone, $formValues['role'],
                        password_hash($formValues['password'], PASSWORD_DEFAULT), $userId,
                    ]);
                } else {
                    // No new password: keep the existing hash
                    $statement = $pdo->prepare(
                        'UPDATE users SET Name = ?, Email = ?, Phone = ?, Role = ? WHERE UserID = ?'
                    );
                    $statement->execute([
                        $formValues['name'], $formValues['email'], $phone, $formValues['role'], $userId,
                    ]);
                }

                // Keep the navigation bar's name in sync when you edit yourself
                if ($isOwnAccount) {
                    $_SESSION['user']['name'] = $formValues['name'];
                    $_SESSION['user']['email'] = $formValues['email'];
                }

                sp_redirect('user-details.php?user_id=' . $userId . '&updated=1');
            }
        } catch (PDOException $exception) {
            if (sp_is_duplicate_error($exception)) {
                $errors['email'] = 'That email address is already used by another account.';
            } else {
                sp_log_db_error($exception);
                $pageError = 'The user could not be saved right now. Please try again later.';
            }
        }
    }
}

$isNewUser = false;
$roleLocked = $isOwnAccount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | SmartPark Solutions</title>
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
    <?php if ($user === null): ?>
        <h1>Edit User</h1>
        <div class="alert alert-danger mt-4">
            <?= $pageError !== '' ? h($pageError) : 'The selected user could not be found.' ?>
        </div>
        <a href="users.php" class="btn btn-secondary">Back to users</a>
    <?php else: ?>
        <h1>Editing <?= h($user['Name']) ?></h1>

        <div class="card mt-4" style="max-width: 860px;">
            <div class="card-body">
                <?php if ($pageError !== ''): ?>
                    <div class="alert alert-danger"><?= h($pageError) ?></div>
                <?php elseif (!empty($errors)): ?>
                    <div class="alert alert-danger">Please correct the highlighted fields.</div>
                <?php endif; ?>

                <form action="user-update.php" method="POST" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $userId ?>">
                    <?php require __DIR__ . '/user-form-fields.php'; ?>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="user-details.php?user_id=<?= (int) $userId ?>" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
