<?php
// SmartPark Parking Reservation Management shared functions (include-only).
// Reservations live in the reservations table and are always read with JOINs:
//   reservations r
//     JOIN parking_lots l  ON l.LotID     = r.LotID      (lot name, rate, manager)
//     JOIN vehicles v      ON v.VehicleID = r.VehicleID  (plate, type)
//     JOIN users u         ON u.UserID    = r.UserID     (driver's name)
//     LEFT JOIN payments p (latest payment, if any)
// Access rules:
//   - A driver may only see their own reservations (r.UserID = their UserID).
//   - A Lot Manager may only see reservations at lots they manage (l.ManagerID).

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/helpers.php';

// Shared SELECT used by every page that shows a reservation
const SP_RESERVATION_SELECT = '
    SELECT r.ReservationID, r.UserID, r.LotID, r.VehicleID, r.ReservationDate,
           r.StartTime, r.EndTime, r.Status, r.TotalCost,
           l.Name AS LotName, l.Address AS LotAddress, l.HourlyRate, l.ManagerID,
           v.LicensePlate, v.VehicleType, v.Color,
           u.Name AS DriverName, u.Username AS DriverUsername,
           p.PaymentID, p.Amount, p.PaymentMethod, p.PaymentStatus, p.TransactionRef, p.PaidAt
    FROM reservations r
    JOIN parking_lots l ON l.LotID = r.LotID
    JOIN vehicles v     ON v.VehicleID = r.VehicleID
    JOIN users u        ON u.UserID = r.UserID
    LEFT JOIN payments p ON p.PaymentID = (
        SELECT MAX(p2.PaymentID) FROM payments p2 WHERE p2.ReservationID = r.ReservationID
    )';

// Turn "RES-1001" or "1001" from a URL or form into the number 1001
function sp_parse_reservation_id($raw): int
{
    return is_scalar($raw) ? (int) preg_replace('/\D/', '', (string) $raw) : 0;
}

// Load one reservation with its lot, vehicle, driver, and payment, or null
function sp_find_reservation(PDO $pdo, int $reservationId): ?array
{
    $statement = $pdo->prepare(SP_RESERVATION_SELECT . ' WHERE r.ReservationID = ?');
    $statement->execute([$reservationId]);
    $reservation = $statement->fetch();

    return $reservation === false ? null : $reservation;
}

// Load a reservation and enforce the ownership rules.
//   $ownerOnly = true  -> only the driver who owns it (edit / cancel pages)
//   $ownerOnly = false -> the owner, or the manager of the reservation's lot
// Missing reservation: returns null. Not allowed: redirects to Access Denied.
function sp_load_reservation_or_deny(PDO $pdo, int $reservationId, bool $ownerOnly = false): ?array
{
    global $isLotManager;

    $reservation = sp_find_reservation($pdo, $reservationId);
    if ($reservation === null) {
        return null;
    }

    $isOwner = !$isLotManager && (int) $reservation['UserID'] === current_user_id();
    $isLotManagerForLot = $isLotManager && (int) $reservation['ManagerID'] === current_user_id();

    if (!$isOwner && ($ownerOnly || !$isLotManagerForLot)) {
        sp_deny();
    }

    return $reservation;
}

// True when the reservation has not started yet
function sp_reservation_is_upcoming(array $reservation): bool
{
    return ($reservation['ReservationDate'] . ' ' . $reservation['StartTime']) > date('Y-m-d H:i:s');
}

// Drivers may edit only their own Confirmed reservations that have not started
function sp_reservation_is_editable(array $reservation): bool
{
    return $reservation['Status'] === 'Confirmed' && sp_reservation_is_upcoming($reservation);
}

// Format helpers for dates and times stored in MySQL
function sp_fmt_date(string $date): string
{
    return date('F j, Y', strtotime($date));
}

function sp_fmt_time(string $time): string
{
    return date('g:i A', strtotime($time));
}

// All lots for the reservation form's dropdown (name, open spots, rate)
function sp_lot_options(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT LotID, Name, AvailableSpots, TotalSpots, HourlyRate FROM parking_lots ORDER BY Name'
    );
    $statement->execute();

    return $statement->fetchAll();
}

// The logged-in driver's own vehicles for the reservation form's dropdown
function sp_driver_vehicles(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT VehicleID, LicensePlate, VehicleType, Color FROM vehicles WHERE UserID = ? ORDER BY LicensePlate'
    );
    $statement->execute([$userId]);

    return $statement->fetchAll();
}

// Read the five reservation fields from a submitted form
function sp_read_reservation_input(array $source): array
{
    $read = function ($field) use ($source) {
        return is_string($source[$field] ?? null) ? trim($source[$field]) : '';
    };

    return [
        'lot_id' => $read('lot_id'),
        'vehicle_id' => $read('vehicle_id'),
        'reservation_date' => $read('reservation_date'),
        'start_time' => $read('start_time'),
        'end_time' => $read('end_time'),
    ];
}

// Validate a new or edited reservation and calculate its cost.
//   $editing - the existing reservation row when editing (null when creating);
//              it is excluded from the conflict check and may stay at its
//              current lot even if that lot is now full.
// Returns ['errors' => [...], 'hours', 'rate', 'cost', 'lot' => row, 'vehicle' => row]
function sp_validate_reservation(PDO $pdo, array $input, ?array $editing = null): array
{
    $errors = [];
    $lot = null;
    $vehicle = null;

    // Required fields
    foreach ($input as $value) {
        if ($value === '') {
            $errors[] = 'Please complete all required fields.';
            break;
        }
    }

    // Parking lot must exist and have open spots
    if ($input['lot_id'] !== '') {
        $statement = $pdo->prepare('SELECT LotID, Name, AvailableSpots, HourlyRate FROM parking_lots WHERE LotID = ?');
        $statement->execute([(int) $input['lot_id']]);
        $lot = $statement->fetch() ?: null;

        $keepingSameLot = $editing !== null && (int) $editing['LotID'] === (int) $input['lot_id'];

        if ($lot === null) {
            $errors[] = 'Please select a valid parking lot.';
        } elseif (!$keepingSameLot && (int) $lot['AvailableSpots'] <= 0) {
            $errors[] = $lot['Name'] . ' is full. Please choose another parking lot.';
        }
    }

    // Vehicle must belong to the logged-in driver
    if ($input['vehicle_id'] !== '') {
        $statement = $pdo->prepare(
            'SELECT VehicleID, LicensePlate, VehicleType, Color FROM vehicles WHERE VehicleID = ? AND UserID = ?'
        );
        $statement->execute([(int) $input['vehicle_id'], current_user_id()]);
        $vehicle = $statement->fetch() ?: null;

        if ($vehicle === null) {
            $errors[] = 'Please select one of your registered vehicles.';
        }
    }

    // Reservation date must be valid and not in the past
    $date = $input['reservation_date'];
    if ($date !== '') {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            $errors[] = 'Please enter a valid reservation date.';
        } elseif ($date < date('Y-m-d')) {
            $errors[] = 'Reservation dates cannot be in the past.';
        }
    }

    // Times use 30-minute increments and end after they start
    $start = $input['start_time'];
    $end = $input['end_time'];
    $validTimeFormat = '/^([01][0-9]|2[0-3]):(00|30)$/';

    if ($start !== '' && $end !== '') {
        if (!preg_match($validTimeFormat, $start) || !preg_match($validTimeFormat, $end)) {
            $errors[] = 'Reservations must start and end on the hour or half-hour.';
        } elseif ($end <= $start) {
            $errors[] = 'End time must be later than start time.';
        } elseif ($date === date('Y-m-d') && $start <= date('H:i')) {
            $errors[] = 'That start time has already passed today. Please choose a later time.';
        }
    }

    // Conflict check in SQL: the same vehicle cannot have another Confirmed
    // reservation that overlaps this date and time
    if (empty($errors)) {
        $statement = $pdo->prepare(
            'SELECT ReservationID FROM reservations
             WHERE VehicleID = ?
               AND Status = \'Confirmed\'
               AND ReservationDate = ?
               AND StartTime < ?
               AND EndTime > ?
               AND ReservationID <> ?
             LIMIT 1'
        );
        $statement->execute([
            (int) $input['vehicle_id'],
            $date,
            $end . ':00',
            $start . ':00',
            $editing !== null ? (int) $editing['ReservationID'] : 0,
        ]);
        $conflict = $statement->fetch();

        if ($conflict !== false) {
            $errors[] = 'This vehicle already has a confirmed reservation (' . sp_res_code($conflict['ReservationID'])
                . ') that overlaps the selected time. Please choose another time.';
        }
    }

    // Total cost = hours x the lot's hourly rate
    $hours = 0;
    $rate = 0;
    $cost = 0;

    if (empty($errors)) {
        $hours = (strtotime($date . ' ' . $end) - strtotime($date . ' ' . $start)) / 3600;
        $rate = (float) $lot['HourlyRate'];
        $cost = round($hours * $rate, 2);
    }

    return [
        'errors' => $errors,
        'hours' => $hours,
        'rate' => $rate,
        'cost' => $cost,
        'lot' => $lot,
        'vehicle' => $vehicle,
    ];
}

// Payment methods offered at checkout (matches payments.PaymentMethod).
// SmartPark never collects or stores card numbers.
const SP_PAYMENT_METHODS = ['Credit Card', 'Debit Card', 'Mobile Wallet'];

// Simulated payment gateway: a unique reference like TXN-20261206-4821
function sp_generate_transaction_ref(PDO $pdo): string
{
    $check = $pdo->prepare('SELECT 1 FROM payments WHERE TransactionRef = ?');

    do {
        $reference = 'TXN-' . date('Ymd') . '-' . random_int(1000, 9999);
        $check->execute([$reference]);
    } while ($check->fetchColumn() !== false);

    return $reference;
}

// Hidden form fields that carry reservation details to the next step
function sp_hidden_reservation_fields(array $input): string
{
    $html = '';

    foreach ($input as $name => $value) {
        $html .= '<input type="hidden" name="' . h($name) . '" value="' . h($value) . "\">\n";
    }

    return $html;
}
