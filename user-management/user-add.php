<?php
// User Management: Add User (Create)
// Lot Managers only. Inserts a new account into users.
// The password is stored only as a bcrypt hash from password_hash().
// Username and Email must be unique.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/user-data.php';

$formValues = sp_read_user_input(['role' => 'driver']);
$errors = [];
$pageError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sp_require_csrf();
    $formValues = sp_read_user_input($_POST);

    try {
        $errors = sp_validate_user($pdo, $formValues);

        if (empty($errors)) {
            $statement = $pdo->prepare(
                'INSERT INTO users (Username, Name, Email, Phone, PasswordHash, Role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $formValues['username'],
                $formValues['name'],
                $formValues['email'],
                $formValues['phone'] === '' ? null : $formValues['phone'],
                password_hash($formValues['password'], PASSWORD_DEFAULT),
                $formValues['role'],
            ]);

            sp_redirect('users.php?added=' . urlencode($formValues['username']));
        }
    } catch (PDOException $exception) {
        if (sp_is_duplicate_error($exception)) {
            $pageError = 'That username or email address is already in use.';
        } else {
            sp_log_db_error($exception);
            $pageError = 'The user could not be saved right now. Please try again later.';
        }
    }
}

$isNewUser = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add a User | SmartPark Solutions</title>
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
    <h1>Add a User</h1>

    <div class="card mt-4" style="max-width: 860px;">
        <div class="card-body">
            <?php if ($pageError !== ''): ?>
                <div class="alert alert-danger"><?= h($pageError) ?></div>
            <?php elseif (!empty($errors)): ?>
                <div class="alert alert-danger">Please correct the highlighted fields.</div>
            <?php endif; ?>

            <form action="user-add.php" method="POST" novalidate>
                <?= csrf_field() ?>
                <?php require __DIR__ . '/user-form-fields.php'; ?>

                <div class="d-flex flex-wrap gap-2">
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Create user</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
