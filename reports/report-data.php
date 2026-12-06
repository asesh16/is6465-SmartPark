<?php
// SmartPark Lot Manager Usage Report shared functions (include-only).
// Reads and validates the report filters (date range and lot).

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/helpers.php';

// Read the date range from the URL.
// Default: the last 30 days through 30 days ahead.
// Returns ['from' => 'Y-m-d', 'to' => 'Y-m-d', 'errors' => [...]]
function sp_report_date_range(array $query): array
{
    $from = is_string($query['from'] ?? null) ? $query['from'] : '';
    $to = is_string($query['to'] ?? null) ? $query['to'] : '';
    $errors = [];

    $isValidDate = function ($date) {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    };

    if ($from === '') {
        $from = date('Y-m-d', strtotime('-30 days'));
    } elseif (!$isValidDate($from)) {
        $errors[] = 'The start date is not valid, so the default range is shown.';
        $from = date('Y-m-d', strtotime('-30 days'));
    }

    if ($to === '') {
        $to = date('Y-m-d', strtotime('+30 days'));
    } elseif (!$isValidDate($to)) {
        $errors[] = 'The end date is not valid, so the default range is shown.';
        $to = date('Y-m-d', strtotime('+30 days'));
    }

    // If the dates are reversed, swap them
    if ($from > $to) {
        [$from, $to] = [$to, $from];
        $errors[] = 'The start date was after the end date, so the dates were swapped.';
    }

    return ['from' => $from, 'to' => $to, 'errors' => $errors];
}

// The logged-in manager's lots (for the lot filter dropdown)
function sp_manager_lots(PDO $pdo, int $managerId): array
{
    $statement = $pdo->prepare('SELECT LotID, Name FROM parking_lots WHERE ManagerID = ? ORDER BY Name');
    $statement->execute([$managerId]);

    return $statement->fetchAll();
}

// Readable description of the date range, e.g. "from Nov 6, 2026 to Jan 5, 2027"
function sp_report_label(string $from, string $to): string
{
    return 'from ' . date('M j, Y', strtotime($from)) . ' to ' . date('M j, Y', strtotime($to));
}
