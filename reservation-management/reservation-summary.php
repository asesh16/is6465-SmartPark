<?php
// UC-RES-01: Reservation Summary (step 2 of 3: review)
// Validates the form (date not in the past, end after start, lot not full,
// vehicle belongs to the driver, no overlapping Confirmed reservation for
// the same vehicle) and shows the total cost and payment options before
// the driver pays and confirms.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

// Only accept form submissions using POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sp_redirect('create-reservation.php');
}
sp_require_csrf();

$input = sp_read_reservation_input($_POST);
$errors = [];

try {
    $result = sp_validate_reservation($pdo, $input);
    $errors = $result['errors'];
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $errors = ['Your reservation could not be checked right now. Please try again later.'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservation Summary | SmartPark</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Shared SmartPark CSS -->
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">

<?php
$basePath = '../';
$activePage = 'reservations';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5">

    <h1>Reservation Summary</h1>

    <p class="text-muted">
        Review your parking reservation before confirming.
    </p>

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger mt-4">
            <h5>Unable to Continue</h5>

            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Return to the form with the entered details kept -->
        <form action="create-reservation.php" method="POST" class="mt-3">
            <?= csrf_field() ?>
            <?= sp_hidden_reservation_fields($input) ?>
            <button type="submit" class="btn btn-secondary">Back to Reservation Form</button>
        </form>

    <?php else: ?>

        <?php
        $summary = $input;
        $summaryCost = $result;
        require __DIR__ . '/reservation-summary-card.php';
        ?>

        <div class="mt-4 mb-5">

            <form action="confirm-reservation.php" method="POST" class="w-100">
                <?= csrf_field() ?>
                <?= sp_hidden_reservation_fields($input) ?>

                <!-- Payment section (simulated gateway: no card numbers are collected) -->
                <div class="card mb-3">
                    <div class="card-header">Payment</div>
                    <div class="card-body">
                        <p class="mb-3">
                            Amount due now: <strong>$<?= h(number_format($result['cost'], 2)) ?></strong>
                        </p>
                        <fieldset>
                            <legend class="form-label fs-6">Payment Method</legend>
                            <?php foreach (SP_PAYMENT_METHODS as $index => $method): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method"
                                           id="payment-<?= $index ?>" value="<?= h($method) ?>" required
                                           <?= $index === 0 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="payment-<?= $index ?>"><?= h($method) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="form-text mt-3 mb-0">
                            This is a class project: payment is simulated and no card details are collected or stored.
                        </p>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Pay &amp; Confirm Reservation</button>
            </form>

            <!-- Back to Edit keeps the entered details -->
            <form action="create-reservation.php" method="POST" class="mt-2">
                <?= csrf_field() ?>
                <?= sp_hidden_reservation_fields($input) ?>
                <button type="submit" class="btn btn-secondary">Back to Edit</button>
            </form>

        </div>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
