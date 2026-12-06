<?php
// UC-RES-03: Review Reservation Changes (step 2 of 3)
// Validates the proposed changes, recalculates TotalCost = HourlyRate x hours,
// and asks the driver to confirm.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

// Only accept POST requests from the Edit Reservation form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sp_redirect('reservations.php');
}
sp_require_csrf();

$reservationId = sp_parse_reservation_id($_POST['reservation_id'] ?? '');
$input = sp_read_reservation_input($_POST);
$errors = [];

try {
    $originalReservation = sp_load_reservation_or_deny($pdo, $reservationId, true);

    // Prevent changes to missing, cancelled, or already-started reservations
    if ($originalReservation === null || !sp_reservation_is_editable($originalReservation)) {
        sp_redirect('reservations.php');
    }

    $result = sp_validate_reservation($pdo, $input, $originalReservation);
    $errors = $result['errors'];
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    sp_render_message_page('Review Changes', 'Your changes could not be checked right now. Please try again later.', 'reservations.php', 'Back to My Reservations');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Review Changes | SmartPark</title>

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

    <h1>Review Reservation Changes</h1>

    <p class="text-muted">
        Reservation <?= h(sp_res_code($reservationId)) ?>.
        Confirm the updated details below, or go back to make more changes.
    </p>

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger mt-4">
            <h5>Unable to Update Reservation</h5>

            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <form action="edit-reservation.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="reservation_id" value="<?= (int) $reservationId ?>">
                <?= sp_hidden_reservation_fields($input) ?>
                <button type="submit" class="btn btn-secondary">Back to Edit</button>
            </form>

            <a href="reservation-details.php?id=<?= (int) $reservationId ?>&amp;discarded=1" class="btn btn-outline-secondary">
                Discard Changes
            </a>
        </div>

    <?php else: ?>

        <?php
        $summary = $input;
        $summaryCost = $result;
        require __DIR__ . '/reservation-summary-card.php';
        ?>

        <p class="text-muted mt-3">
            Original cost: $<?= h(number_format((float) $originalReservation['TotalCost'], 2)) ?>
            &rarr; updated cost: <strong>$<?= h(number_format($result['cost'], 2)) ?></strong>
            <?php if ($originalReservation['PaymentID'] !== null): ?>
                (your <?= h($originalReservation['PaymentMethod']) ?> payment will be adjusted to the new amount)
            <?php endif; ?>
        </p>

        <div class="d-flex flex-wrap gap-2 mt-4 mb-5">

            <form action="update-reservation.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="reservation_id" value="<?= (int) $reservationId ?>">
                <?= sp_hidden_reservation_fields($input) ?>
                <button type="submit" class="btn btn-primary">Confirm Changes</button>
            </form>

            <form action="edit-reservation.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="reservation_id" value="<?= (int) $reservationId ?>">
                <?= sp_hidden_reservation_fields($input) ?>
                <button type="submit" class="btn btn-secondary">Back to Edit</button>
            </form>

            <a href="reservation-details.php?id=<?= (int) $reservationId ?>&amp;discarded=1" class="btn btn-outline-secondary">
                Discard Changes
            </a>

        </div>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
