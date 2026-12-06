<?php
// SmartPark Vehicle Management shared functions (include-only).
// Loads vehicles with an ownership check, reads the vehicle form,
// and validates it on the server.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/helpers.php';

// Allowed values for vehicles.VehicleType
$validVehicleTypes = ['Sedan', 'SUV', 'Truck', 'Van', 'Motorcycle', 'Other'];

// Load one vehicle (with owner name and reservation count) by VehicleID, or null.
// Ownership rule: a driver may only open their own vehicles; anything else
// sends them to the Access Denied page. Managers may view every vehicle.
function sp_find_vehicle(PDO $pdo, int $vehicleId): ?array
{
    global $isLotManager;

    $statement = $pdo->prepare(
        'SELECT v.VehicleID, v.UserID, v.LicensePlate, v.VehicleType, v.Color,
                u.Name AS OwnerName, u.Username AS OwnerUsername,
                (SELECT COUNT(*) FROM reservations r WHERE r.VehicleID = v.VehicleID) AS ReservationCount
         FROM vehicles v
         JOIN users u ON u.UserID = v.UserID
         WHERE v.VehicleID = ?'
    );
    $statement->execute([$vehicleId]);
    $vehicle = $statement->fetch();

    if ($vehicle === false) {
        return null;
    }

    if (!$isLotManager && (int) $vehicle['UserID'] !== current_user_id()) {
        sp_deny();
    }

    return $vehicle;
}

// Read the vehicle form; license plates are stored in uppercase
function sp_read_vehicle_input(array $source): array
{
    $read = function ($field) use ($source) {
        return is_string($source[$field] ?? null) ? trim($source[$field]) : '';
    };

    return [
        'license_plate' => strtoupper(preg_replace('/\s+/', ' ', $read('license_plate'))),
        'vehicle_type' => $read('vehicle_type'),
        'color' => $read('color'),
    ];
}

// Validate the vehicle form. Returns field => message errors.
// License plates must be unique across ALL vehicles.
function sp_validate_vehicle(PDO $pdo, array $input, ?int $editingId = null): array
{
    global $validVehicleTypes;
    $errors = [];

    if (!preg_match('/^[A-Z0-9][A-Z0-9 -]{0,14}$/', $input['license_plate'])) {
        $errors['license_plate'] = 'License plate must be 1-15 letters, numbers, spaces, or dashes.';
    } else {
        $statement = $pdo->prepare('SELECT VehicleID FROM vehicles WHERE LicensePlate = ? AND VehicleID <> ?');
        $statement->execute([$input['license_plate'], $editingId ?? 0]);
        if ($statement->fetch() !== false) {
            $errors['license_plate'] = 'A vehicle with this license plate is already registered.';
        }
    }

    if (!in_array($input['vehicle_type'], $validVehicleTypes, true)) {
        $errors['vehicle_type'] = 'Please choose a vehicle type.';
    }

    if (mb_strlen($input['color']) > 30) {
        $errors['color'] = 'Color cannot exceed 30 characters.';
    } elseif ($input['color'] !== '' && !preg_match('/^[\p{L} -]+$/u', $input['color'])) {
        $errors['color'] = 'Color may contain letters, spaces, and dashes only.';
    }

    return $errors;
}
