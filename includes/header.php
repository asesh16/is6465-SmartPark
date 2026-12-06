<?php
// SmartPark shared navigation header
// Before including, set:
//   $basePath   - '' for root pages, '../' for pages inside a folder
//   $activePage - home, find, reservations, lots, vehicles, users,
//                 notifications, report, or login

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/session.php';

$basePath = $basePath ?? '';
$activePage = $activePage ?? '';

// Read the login state from the global scope so the header also works when
// it is included from inside a function (e.g. the shared error pages)
$currentUser = $GLOBALS['currentUser'] ?? null;
$isLotManager = $GLOBALS['isLotManager'] ?? false;

// Build a navigation link and mark the current page as active.
// $badge (optional) shows a small red count, e.g. unread notifications.
if (!function_exists('sp_nav_link')) {
function sp_nav_link($href, $label, $key, $activePage, $badge = 0)
{
    $isActive = ($key === $activePage);
    $attributes = $isActive ? ' class="active" aria-current="page"' : '';
    $badgeHtml = $badge > 0
        ? ' <span class="badge rounded-pill bg-danger">' . (int) $badge . '<span class="visually-hidden"> unread</span></span>'
        : '';

    return '<a href="' . htmlspecialchars($href, ENT_QUOTES) . '"' . $attributes . '>' .
           htmlspecialchars($label) . $badgeHtml . '</a>';
}
}

// Unread notification count for a logged-in driver (hidden if the database is down)
$unreadNotifications = 0;
if ($currentUser !== null && !$isLotManager) {
    try {
        require_once __DIR__ . '/notifications.php';
        $unreadNotifications = sp_unread_notification_count(sp_pdo(), (int) $currentUser['id']);
    } catch (PDOException $exception) {
        $unreadNotifications = 0;
    }
}
?>
<!-- SmartPark Navigation (shared by all pages) -->
<header class="smartpark-header">
    <div class="container smartpark-navbar">

        <a href="<?= $basePath ?>home.php" class="smartpark-brand">
            SmartPark Solutions
        </a>

        <nav class="smartpark-nav-links" aria-label="Main navigation">

            <?= sp_nav_link($basePath . 'home.php', 'Home', 'home', $activePage) ?>

            <?php if ($isLotManager): ?>
                <!-- Lot Manager navigation (lot management wireframes) -->
                <?= sp_nav_link($basePath . 'lot-management/lot-list.php', 'Manage Lots', 'lots', $activePage) ?>
                <?= sp_nav_link($basePath . 'lot-management/lot-list.php?mode=find', 'Find Parking', 'find', $activePage) ?>
                <?= sp_nav_link($basePath . 'reservation-management/reservations.php', 'All Reservations', 'reservations', $activePage) ?>
                <?= sp_nav_link($basePath . 'vehicle-management/vehicles.php', 'All Vehicles', 'vehicles', $activePage) ?>
                <?= sp_nav_link($basePath . 'user-management/users.php', 'Manage Users', 'users', $activePage) ?>
                <?= sp_nav_link($basePath . 'notification-management/notifications.php', 'Notifications', 'notifications', $activePage) ?>
                <?= sp_nav_link($basePath . 'reports/usage-report.php', 'Usage Report', 'report', $activePage) ?>
            <?php else: ?>
                <!-- Driver and visitor navigation (reservation wireframes) -->
                <?= sp_nav_link($basePath . 'reservation-management/reservations.php', 'My Reservations', 'reservations', $activePage) ?>
                <?= sp_nav_link($basePath . 'lot-management/lot-list.php', 'Find Parking', 'find', $activePage) ?>
                <?php if ($currentUser !== null): ?>
                    <?= sp_nav_link($basePath . 'vehicle-management/vehicles.php', 'My Vehicles', 'vehicles', $activePage) ?>
                    <?= sp_nav_link($basePath . 'notification-management/notifications.php', 'Notifications', 'notifications', $activePage, $unreadNotifications) ?>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <span class="smartpark-user">
                    <?= htmlspecialchars($currentUser['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    (<?= $isLotManager ? 'Lot Manager' : 'Driver' ?>)
                </span>
                <a href="<?= $basePath ?>logout.php">Log Out</a>
            <?php else: ?>
                <?= sp_nav_link($basePath . 'login.php', 'Login', 'login', $activePage) ?>
            <?php endif; ?>

        </nav>

    </div>
</header>
