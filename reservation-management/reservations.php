<?php
// UC-RES-02: View Parking Reservations (Read)
// One JOIN query (reservations + parking_lots + vehicles + users + payments):
//   - Drivers see only their own reservations:      WHERE r.UserID = their UserID
//   - Lot Managers see reservations at their lots:  WHERE l.ManagerID = their UserID
//     (with the driver's name from users)

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

// Optional status filter
$validStatuses = ['Confirmed', 'Pending', 'Completed', 'Cancelled'];
$statusFilter = is_string($_GET['status'] ?? null) && in_array($_GET['status'], $validStatuses, true)
    ? $_GET['status']
    : '';

$reservations = [];
$pageError = '';

try {
    $sql = SP_RESERVATION_SELECT . ($isLotManager ? ' WHERE l.ManagerID = ?' : ' WHERE r.UserID = ?');
    $params = [current_user_id()];

    if ($statusFilter !== '') {
        $sql .= ' AND r.Status = ?';
        $params[] = $statusFilter;
    }

    // Newest dates first
    $sql .= ' ORDER BY r.ReservationDate DESC, r.StartTime DESC';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $reservations = $statement->fetchAll();
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'Reservations could not be loaded right now. Please try again later.';
}

$pageTitle = $isLotManager ? 'Reservations at My Lots' : 'My Reservations';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> | SmartPark</title>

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

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-2">
        <h1 class="mb-0"><?= h($pageTitle) ?></h1>
    </div>
    <p class="text-muted">
        <?= $isLotManager
            ? 'Review reservations for the parking lots you manage.'
            : 'View and manage your parking reservations.' ?>
    </p>

    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger"><?= h($pageError) ?></div>
    <?php endif; ?>

    <!-- Status filter -->
    <form action="reservations.php" method="get" class="d-flex flex-wrap align-items-end gap-3 mb-3">
        <div>
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                <?php foreach ($validStatuses as $status): ?>
                    <option value="<?= h($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= h($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($statusFilter !== ''): ?>
            <a href="reservations.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>

<?php if ($pageError === '' && empty($reservations)): ?>

    <!-- UC-RES-02: no reservations available -->
    <div class="card mt-4">
        <div class="card-body text-center p-5">
            <h2 class="h4"><?= $isLotManager ? 'No reservations found for your lots' : 'You have no parking reservations yet' ?></h2>
            <?php if (!$isLotManager): ?>
                <p class="text-muted">Create a reservation to see it here.</p>
            <?php endif; ?>
            <div class="d-flex justify-content-center flex-wrap gap-2">
                <?php if (!$isLotManager): ?>
                    <a href="create-reservation.php" class="btn btn-primary">Create New Reservation</a>
                <?php endif; ?>
                <a href="../home.php" class="btn btn-secondary">Return Home</a>
            </div>
        </div>
    </div>

<?php elseif (!empty($reservations)): ?>

<div class="table-responsive mt-4">
    <table class="table table-striped table-hover align-middle">
        <thead>
            <tr>
                <th>Reservation ID</th>
                <th>Parking Lot</th>
                <?php if ($isLotManager): ?><th>Driver</th><?php endif; ?>
                <th>Vehicle</th>
                <th>Date</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Cost</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= h(sp_res_code($reservation['ReservationID'])) ?></td>
                    <td><?= h($reservation['LotName']) ?></td>
                    <?php if ($isLotManager): ?><td><?= h($reservation['DriverName']) ?></td><?php endif; ?>
                    <td><?= h($reservation['LicensePlate']) ?></td>
                    <td><?= h(sp_fmt_date($reservation['ReservationDate'])) ?></td>
                    <td><?= h(sp_fmt_time($reservation['StartTime'])) ?></td>
                    <td><?= h(sp_fmt_time($reservation['EndTime'])) ?></td>
                    <td>$<?= h(number_format((float) $reservation['TotalCost'], 2)) ?></td>
                    <td><?= sp_status_badge($reservation['Status']) ?></td>
                    <td>
                        <a href="reservation-details.php?id=<?= (int) $reservation['ReservationID'] ?>" class="btn btn-sm btn-primary">View</a>

                        <?php if (!$isLotManager && sp_reservation_is_editable($reservation)): ?>
                            <a href="edit-reservation.php?id=<?= (int) $reservation['ReservationID'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <?php endif; ?>
                        <?php if (!$isLotManager && $reservation['Status'] === 'Confirmed'): ?>
                            <a href="cancel-reservation.php?id=<?= (int) $reservation['ReservationID'] ?>" class="btn btn-danger btn-sm">Cancel</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php endif; ?>

<!-- My Reservations wireframe: actions below the table -->
<div class="d-flex justify-content-center flex-wrap gap-3 mt-4 mb-5">
    <?php if (!$isLotManager): ?>
        <a href="create-reservation.php" class="btn btn-primary">Create New Reservation</a>
    <?php endif; ?>
    <a href="../home.php" class="btn btn-secondary">Return to Home</a>
</div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
