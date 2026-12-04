<?php
// Authenticate the submitted username or email against the users table.

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/security/csrf.php';

$roleHomePages = [
    'driver' => 'reservation-management/reservations.php',
    'manager' => 'lot-management/lot-list.php',
];
$errors = [];
$databaseError = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedIdentity = $_POST['identity'] ?? '';
    $submittedPassword = $_POST['password'] ?? '';
    $identity = is_string($submittedIdentity) ? trim($submittedIdentity) : '';
    $identityTooLong = strlen($identity) > 254;
    $identity = substr($identity, 0, 254);
    $password = is_string($submittedPassword) ? $submittedPassword : '';

    if (!csrf_verify()) {
        $errors[] = 'Your login form expired. Please reload the page and try again.';
    } elseif ($identity === '' || $identityTooLong || $password === '' || strlen($password) > 1024) {
        $errors[] = 'Invalid username or password';
    } else {
        $connectionFile = __DIR__ . '/db/connection.php';

        if (!is_file($connectionFile)) {
            $databaseError = 'Login is temporarily unavailable because the database is not configured.';
        } else {
            try {
                require_once $connectionFile;

                if (!isset($pdo) || !($pdo instanceof PDO)) {
                    $databaseError = 'Login is temporarily unavailable because the database is not configured.';
                } else {
                    $statement = $pdo->prepare(
                        'SELECT `UserID`, `Username`, `Name`, `Email`, `PasswordHash`, `Role`
                         FROM users
                         WHERE `Username` = ? OR `Email` = ?
                         LIMIT 1'
                    );
                    $statement->execute([$identity, $identity]);
                    $user = $statement->fetch(PDO::FETCH_ASSOC);

                    if (
                        $user !== false
                        && isset($roleHomePages[$user['Role']])
                        && password_verify($password, $user['PasswordHash'])
                    ) {
                        session_regenerate_id(true);
                        unset($_SESSION['csrf_token']);
                        $_SESSION['user'] = [
                            'id' => (int) $user['UserID'],
                            'username' => $user['Username'],
                            'name' => $user['Name'],
                            'email' => $user['Email'],
                            'role' => $user['Role'],
                        ];
                        $_SESSION['last_activity'] = time();

                        header('Location: ' . $roleHomePages[$user['Role']]);
                        exit;
                    }

                    $errors[] = 'Invalid username or password';
                }
            } catch (PDOException $exception) {
                $databaseError = 'Login is temporarily unavailable. Please try again later.';
            }
        }
    }
}

$loggedOut = (($_GET['logged_out'] ?? '') === '1');
$timedOut = (($_GET['timeout'] ?? '') === '1');
$loginRequired = (($_GET['required'] ?? '') === 'login');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
?>

<main class="container sp-login-page">
    <div class="card sp-login-card mx-auto">
        <div class="row g-0">
            <div class="col-md-5 sp-login-panel">
                <h2 class="h4">Welcome back</h2>
                <p>
                    Log in to reserve parking, manage your reservations, or update
                    your parking lots.
                </p>
                <ul class="sp-login-points">
                    <li>Drivers: find and reserve parking</li>
                    <li>Lot Managers: keep lot details current</li>
                </ul>
            </div>

            <div class="col-md-7">
                <div class="card-body">
                    <?php if ($currentUser !== null): ?>
                        <h1 class="h3 mb-3">You are logged in</h1>
                        <p class="text-muted">
                            Signed in as
                            <strong><?= htmlspecialchars($currentUser['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                            (<?= $isLotManager ? 'Lot Manager' : 'Driver' ?>).
                        </p>
                        <div class="d-grid gap-2 mt-4">
                            <a href="<?= htmlspecialchars($roleHomePages[$currentRole], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                                Continue
                            </a>
                            <a href="logout.php" class="btn btn-secondary">Log Out</a>
                        </div>
                    <?php else: ?>
                        <h1 class="h3 mb-1">Log in to SmartPark</h1>
                        <p class="text-muted mb-4">Enter your username or email and password.</p>

                        <?php if ($loggedOut): ?>
                            <div class="alert alert-success">You have been logged out.</div>
                        <?php endif; ?>
                        <?php if ($timedOut): ?>
                            <div class="alert alert-warning">You were logged out after 30 minutes of inactivity.</div>
                        <?php endif; ?>
                        <?php if ($loginRequired): ?>
                            <div class="alert alert-warning">Please log in to continue.</div>
                        <?php endif; ?>
                        <?php if ($databaseError !== ''): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($databaseError, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <?php if ($errors !== []): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form action="login.php" method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="identity" class="form-label">Username or Email</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="identity"
                                    name="identity"
                                    maxlength="254"
                                    autocomplete="username"
                                    value="<?= htmlspecialchars($identity, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password"
                                    name="password"
                                    maxlength="1024"
                                    autocomplete="current-password"
                                    required
                                >
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Log In</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <p class="text-center mt-4">
        <a href="home.php">&larr; Back to Home</a>
    </p>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
