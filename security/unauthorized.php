<?php
// Show a friendly 403 page to a signed-in user without the required role.

require_once __DIR__ . '/require-login.php';
http_response_code(403);

$roleLabel = $isLotManager ? 'Lot Manager' : 'Driver';
$homePage = $isLotManager
    ? '../lot-management/lot-list.php'
    : '../reservation-management/reservations.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>
<main class="container mt-5 mb-5">
    <div class="card mx-auto" style="max-width: 640px;">
        <div class="card-body text-center p-5">
            <h1 class="h3">You don't have permission to view this page</h1>
            <p class="text-muted">Your current role is <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <a class="btn btn-primary" href="<?= htmlspecialchars($homePage, ENT_QUOTES, 'UTF-8') ?>">
                Back to your home page
            </a>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
