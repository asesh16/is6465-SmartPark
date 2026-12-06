<?php
// SmartPark Parking Lot Management shared functions (include-only).
// Lots now live in the parking_lots table. These helpers load one lot,
// read the Add/Update form, and validate it on the server.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/helpers.php';

// Load one parking lot (plus its manager's name) by LotID, or null if missing
function sp_find_lot(PDO $pdo, int $lotId): ?array
{
    $statement = $pdo->prepare(
        'SELECT l.*, u.Name AS ManagerName
         FROM parking_lots l
         JOIN users u ON u.UserID = l.ManagerID
         WHERE l.LotID = ?'
    );
    $statement->execute([$lotId]);
    $lot = $statement->fetch();

    return $lot === false ? null : $lot;
}

// Read the lot form fields from a submitted form (all trimmed strings)
function sp_read_lot_input(array $source): array
{
    $fields = ['name', 'address', 'latitude', 'longitude', 'total_spots', 'available_spots', 'hourly_rate'];
    $input = [];

    foreach ($fields as $field) {
        $input[$field] = is_string($source[$field] ?? null) ? trim($source[$field]) : '';
    }

    return $input;
}

// Validate the Add / Update lot form. Returns field => message errors.
// $editingId is the lot being edited, so its own name is not a "duplicate".
function sp_validate_lot(PDO $pdo, array $input, ?int $editingId = null): array
{
    $errors = [];

    // Name: required, max 100 characters, unique across all lots
    if ($input['name'] === '') {
        $errors['name'] = 'Please enter the lot name.';
    } elseif (mb_strlen($input['name']) > 100) {
        $errors['name'] = 'Name cannot exceed 100 characters.';
    } else {
        $statement = $pdo->prepare('SELECT LotID FROM parking_lots WHERE Name = ? AND LotID <> ?');
        $statement->execute([$input['name'], $editingId ?? 0]);
        if ($statement->fetch() !== false) {
            $errors['name'] = 'A parking lot with this name already exists.';
        }
    }

    // Address: required, max 255 characters
    if ($input['address'] === '') {
        $errors['address'] = 'Please enter the street address.';
    } elseif (mb_strlen($input['address']) > 255) {
        $errors['address'] = 'Address cannot exceed 255 characters.';
    }

    // Latitude / Longitude: optional, but must be valid coordinates if entered
    if ($input['latitude'] !== '' && (!is_numeric($input['latitude']) || abs((float) $input['latitude']) > 90)) {
        $errors['latitude'] = 'Latitude must be a number between -90 and 90.';
    }
    if ($input['longitude'] !== '' && (!is_numeric($input['longitude']) || abs((float) $input['longitude']) > 180)) {
        $errors['longitude'] = 'Longitude must be a number between -180 and 180.';
    }

    // Total spots: whole number of at least 1
    $total = filter_var($input['total_spots'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($total === false) {
        $errors['total_spots'] = 'Total spots must be a whole number of at least 1.';
    }

    // Available spots: whole number between 0 and Total spots
    $available = filter_var($input['available_spots'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($available === false) {
        $errors['available_spots'] = 'Available spots must be a whole number of 0 or more.';
    } elseif ($total !== false && $available > $total) {
        $errors['available_spots'] = 'Available spots must be between 0 and the total spots (' . $total . ').';
    }

    // Hourly rate: 0.00 to 999.99
    if ($input['hourly_rate'] === '' || !is_numeric($input['hourly_rate']) || (float) $input['hourly_rate'] < 0) {
        $errors['hourly_rate'] = 'Hourly rate must be 0 or more.';
    } elseif ((float) $input['hourly_rate'] > 999.99) {
        $errors['hourly_rate'] = 'Hourly rate cannot exceed $999.99.';
    }

    return $errors;
}

// Convert validated form input into the values saved in parking_lots
function sp_lot_values(array $input): array
{
    return [
        'name' => $input['name'],
        'address' => $input['address'],
        'latitude' => $input['latitude'] === '' ? null : round((float) $input['latitude'], 6),
        'longitude' => $input['longitude'] === '' ? null : round((float) $input['longitude'], 6),
        'total_spots' => (int) $input['total_spots'],
        'available_spots' => (int) $input['available_spots'],
        'hourly_rate' => round((float) $input['hourly_rate'], 2),
    ];
}
