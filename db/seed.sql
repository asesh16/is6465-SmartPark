-- =====================================================================
-- SmartPark Solutions - sample data
-- IS 6465 Group Project
--
-- Load AFTER security/users.sql and db/schema.sql.
--
-- Adds 18 users (3 Lot Managers, 15 drivers), 20 Utah parking lots,
-- 20 vehicles, 30 reservations, 25 payments, and 22 notifications.
-- Dates are relative to December 5, 2026: earlier reservations are
-- Completed or Cancelled; later ones are Confirmed, Pending, or Cancelled.
--
-- Test logins:
--   bsmith / mysecret      (Lot Manager, from security/users.sql)
--   pjones / acrobat       (driver, from security/users.sql)
--   Every user added here: password  Password123
--     Lot Managers: mrivera, kchen, dpatel
--     Drivers:      ajohnson, bnguyen, cwilliams, dgarcia, ethompson,
--                   fanderson, glee, hmartin, iwhite, jharris, kclark,
--                   llewis, mwalker, nyoung, oking
--
-- Rules the data follows:
--   - TotalCost = parking lot HourlyRate x reservation hours.
--   - Every Confirmed or Completed reservation has a Completed payment;
--     Cancelled reservations that were paid have a Refunded payment.
--     Pending reservations, and Cancelled ones never paid, have none.
--     Payment Amount = TotalCost.
--   - AvailableSpots = TotalSpots minus the lot's Confirmed reservations.
--     Trolley Square Compact Lot is intentionally full (0 of 2).
--   - Each reservation's vehicle belongs to the same driver.
--
-- Safe to rerun: this file first deletes all rows from the five
-- application tables and the 18 sample users below, then reloads them.
-- bsmith and pjones are never deleted. Any rows the app added to these
-- tables are removed too, so only rerun it on a development database.
-- =====================================================================

SET NAMES utf8mb4;

-- Needs bsmith and pjones from security/users.sql. If they are missing,
-- the parking_lots or reservations INSERT stops with a "cannot be null"
-- error and the transaction is not committed.

-- ---------------------------------------------------------------------
-- Reset sample data (children first so foreign keys allow it)
-- ---------------------------------------------------------------------
DELETE FROM notifications;
DELETE FROM payments;
DELETE FROM reservations;
DELETE FROM vehicles;
DELETE FROM parking_lots;
DELETE FROM users WHERE `Username` IN (
    'mrivera',
    'kchen',
    'dpatel',
    'ajohnson',
    'bnguyen',
    'cwilliams',
    'dgarcia',
    'ethompson',
    'fanderson',
    'glee',
    'hmartin',
    'iwhite',
    'jharris',
    'kclark',
    'llewis',
    'mwalker',
    'nyoung',
    'oking'
);

ALTER TABLE notifications AUTO_INCREMENT = 1;
ALTER TABLE payments      AUTO_INCREMENT = 1;
ALTER TABLE reservations  AUTO_INCREMENT = 1001;
ALTER TABLE vehicles      AUTO_INCREMENT = 1;
ALTER TABLE parking_lots  AUTO_INCREMENT = 1;

START TRANSACTION;

-- ---------------------------------------------------------------------
-- users: 18 more accounts (bsmith and pjones come from security/users.sql)
-- Password for every account below: Password123 (bcrypt hash)
-- ---------------------------------------------------------------------
SET @seed_password_hash := '$2y$10$blijtpoO.NVtzmtdotj01eDWzZoNenniCrQUTJD/PeJ7Tf6WMMone';

INSERT INTO users (`Username`, `Name`, `Email`, `Phone`, `PasswordHash`, `Role`)
VALUES
    ('mrivera', 'Maria Rivera', 'mrivera@smartpark.test', '801-555-0101', @seed_password_hash, 'manager'),
    ('kchen', 'Kevin Chen', 'kchen@smartpark.test', '801-555-0102', @seed_password_hash, 'manager'),
    ('dpatel', 'Divya Patel', 'dpatel@smartpark.test', '801-555-0103', @seed_password_hash, 'manager'),
    ('ajohnson', 'Alex Johnson', 'ajohnson@smartpark.test', '801-555-0111', @seed_password_hash, 'driver'),
    ('bnguyen', 'Bao Nguyen', 'bnguyen@smartpark.test', '801-555-0112', @seed_password_hash, 'driver'),
    ('cwilliams', 'Chloe Williams', 'cwilliams@smartpark.test', '801-555-0113', @seed_password_hash, 'driver'),
    ('dgarcia', 'Diego Garcia', 'dgarcia@smartpark.test', '801-555-0114', @seed_password_hash, 'driver'),
    ('ethompson', 'Emma Thompson', 'ethompson@smartpark.test', '801-555-0115', @seed_password_hash, 'driver'),
    ('fanderson', 'Finn Anderson', 'fanderson@smartpark.test', '801-555-0116', @seed_password_hash, 'driver'),
    ('glee', 'Grace Lee', 'glee@smartpark.test', '801-555-0117', @seed_password_hash, 'driver'),
    ('hmartin', 'Hector Martin', 'hmartin@smartpark.test', '801-555-0118', @seed_password_hash, 'driver'),
    ('iwhite', 'Isla White', 'iwhite@smartpark.test', '801-555-0119', @seed_password_hash, 'driver'),
    ('jharris', 'Jamal Harris', 'jharris@smartpark.test', '801-555-0120', @seed_password_hash, 'driver'),
    ('kclark', 'Kaitlyn Clark', 'kclark@smartpark.test', '801-555-0121', @seed_password_hash, 'driver'),
    ('llewis', 'Liam Lewis', 'llewis@smartpark.test', '801-555-0122', @seed_password_hash, 'driver'),
    ('mwalker', 'Mia Walker', 'mwalker@smartpark.test', '801-555-0123', @seed_password_hash, 'driver'),
    ('nyoung', 'Noah Young', 'nyoung@smartpark.test', '801-555-0124', @seed_password_hash, 'driver'),
    ('oking', 'Olivia King', 'oking@smartpark.test', '801-555-0125', @seed_password_hash, 'driver');

-- ---------------------------------------------------------------------
-- parking_lots: 20 lots across Salt Lake, Utah, Davis, and Weber counties
-- ---------------------------------------------------------------------
INSERT INTO parking_lots
    (`ManagerID`, `Name`, `Address`, `Latitude`, `Longitude`,
     `TotalSpots`, `AvailableSpots`, `HourlyRate`, `LastUpdated`)
VALUES
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'Downtown Garage', '150 S Main St, Salt Lake City, UT 84101', 40.766000, -111.891000, 120, 118, 4.00, '2026-12-05 20:40:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'Airport Lot B', '3920 W Terminal Dr, Salt Lake City, UT 84122', 40.788400, -111.977800, 300, 299, 2.00, '2026-12-05 20:33:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'Campus Lot 4', '1901 E South Campus Dr, Salt Lake City, UT 84112', 40.762300, -111.837900, 65, 65, 5.50, '2026-12-05 20:26:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'State Street Lot 2', '455 S State St, Salt Lake City, UT 84111', 40.759000, -111.888000, 60, 60, 1.50, '2026-12-05 20:19:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'Gateway Garage', '18 N Rio Grande St, Salt Lake City, UT 84101', 40.768500, -111.903500, 250, 249, 3.00, '2026-12-05 20:12:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'Trolley Square Compact Lot', '602 E 500 S, Salt Lake City, UT 84102', 40.757000, -111.873500, 2, 0, 2.50, '2026-12-05 20:05:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bsmith'), 'Sugar House Garage', '2236 S Highland Dr, Salt Lake City, UT 84106', 40.723000, -111.853000, 210, 210, 2.25, '2026-12-05 19:58:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'mrivera'), 'BYU Stadium Lot', '1700 N Canyon Rd, Provo, UT 84604', 40.257500, -111.654600, 400, 400, 1.00, '2026-12-05 19:51:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'mrivera'), 'Provo Center Street Garage', '100 W Center St, Provo, UT 84601', 40.233800, -111.660400, 180, 179, 2.00, '2026-12-05 19:44:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'mrivera'), 'Provo FrontRunner Lot', '690 S University Ave, Provo, UT 84601', 40.225300, -111.658800, 220, 220, 0.75, '2026-12-05 19:37:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'mrivera'), 'Orem University Place Garage', '575 E University Pkwy, Orem, UT 84097', 40.274100, -111.680600, 350, 350, 1.50, '2026-12-05 19:30:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'mrivera'), 'UVU Visitor Lot', '800 W University Pkwy, Orem, UT 84058', 40.278500, -111.714600, 150, 149, 3.00, '2026-12-05 19:23:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'kchen'), 'Lehi Silicon Slopes Garage', '2600 W Executive Pkwy, Lehi, UT 84043', 40.429000, -111.889000, 500, 499, 2.50, '2026-12-05 19:16:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'kchen'), 'Thanksgiving Point Lot', '3003 Thanksgiving Way, Lehi, UT 84043', 40.427100, -111.885400, 300, 300, 1.00, '2026-12-05 19:09:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'kchen'), 'Sandy Expo Center Lot', '9575 S State St, Sandy, UT 84070', 40.579500, -111.888800, 450, 449, 3.50, '2026-12-05 19:02:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'kchen'), 'Murray Medical Center Garage', '5121 S Cottonwood St, Murray, UT 84107', 40.657300, -111.888500, 200, 200, 2.00, '2026-12-05 18:55:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'dpatel'), 'Ogden Union Station Lot', '2501 Wall Ave, Ogden, UT 84401', 41.221300, -111.981000, 120, 120, 1.25, '2026-12-05 18:48:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'dpatel'), 'Ogden 25th Street Garage', '2450 Grant Ave, Ogden, UT 84401', 41.220500, -111.971500, 160, 159, 1.50, '2026-12-05 18:41:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'dpatel'), 'Weber State Stadium Lot', '3848 Harrison Blvd, Ogden, UT 84408', 41.192500, -111.944000, 280, 280, 2.00, '2026-12-05 18:34:00'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'dpatel'), 'Layton Station Garage', '160 S Main St, Layton, UT 84041', 41.059000, -111.971500, 180, 179, 1.00, '2026-12-05 18:27:00');

-- ---------------------------------------------------------------------
-- vehicles: 20 vehicles (pjones owns 2)
-- ---------------------------------------------------------------------
INSERT INTO vehicles (`UserID`, `LicensePlate`, `VehicleType`, `Color`)
VALUES
    ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'), '7KP 42R', 'Sedan', 'Silver'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'), '3BX 19M', 'SUV', 'Blue'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'ajohnson'), 'A12 3BC', 'Sedan', 'Black'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'ajohnson'), 'A45 6DE', 'Truck', 'Red'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'bnguyen'), 'B78 9FG', 'Sedan', 'White'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'cwilliams'), 'C21 4HJ', 'SUV', 'Gray'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'dgarcia'), 'D35 7KL', 'Truck', 'Green'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'ethompson'), 'E68 1MN', 'Van', 'White'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'fanderson'), 'F92 2PQ', 'Sedan', 'Blue'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'glee'), 'G14 5RS', 'SUV', 'Red'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'glee'), 'G27 8TU', 'Motorcycle', 'Black'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'hmartin'), 'H39 3VW', 'Sedan', 'Silver'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'iwhite'), 'I51 6XY', 'SUV', 'White'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'jharris'), 'J63 9ZA', 'Sedan', 'Gray'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'kclark'), 'K75 2BC', 'Van', 'Blue'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'kclark'), 'K87 4DE', 'Sedan', 'Red'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'llewis'), 'L99 7FG', 'Truck', 'Black'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'mwalker'), 'M10 1HJ', 'Sedan', 'Silver'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'nyoung'), 'N22 3KL', 'SUV', 'Green'),
    ((SELECT `UserID` FROM users WHERE `Username` = 'oking'), 'O34 5MN', 'Other', 'Yellow');

-- ---------------------------------------------------------------------
-- reservations: 30 reservations. Each new ID is saved in @rN so the
-- payments and notifications below can point to it.
-- ---------------------------------------------------------------------
INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Campus Lot 4'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = '7KP 42R'),
        '2026-11-03', '09:00:00', '12:00:00', 'Completed', 16.50);
SET @r1 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Downtown Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = '3BX 19M'),
        '2026-11-18', '13:00:00', '16:30:00', 'Completed', 14.00);
SET @r2 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Airport Lot B'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = '7KP 42R'),
        '2026-11-26', '06:00:00', '18:00:00', 'Cancelled', 24.00);
SET @r3 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Downtown Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = '7KP 42R'),
        '2026-12-09', '09:00:00', '11:00:00', 'Confirmed', 8.00);
SET @r4 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Trolley Square Compact Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = '3BX 19M'),
        '2026-12-12', '17:30:00', '20:00:00', 'Confirmed', 6.25);
SET @r5 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'pjones'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Gateway Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = '3BX 19M'),
        '2026-12-20', '10:00:00', '14:00:00', 'Pending', 12.00);
SET @r6 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'ajohnson'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Downtown Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'A12 3BC'),
        '2026-10-14', '08:00:00', '17:00:00', 'Completed', 36.00);
SET @r7 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'ajohnson'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Gateway Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'A45 6DE'),
        '2026-12-15', '18:00:00', '22:00:00', 'Confirmed', 12.00);
SET @r8 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'bnguyen'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'BYU Stadium Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'B78 9FG'),
        '2026-10-24', '12:00:00', '16:00:00', 'Completed', 4.00);
SET @r9 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'bnguyen'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Provo Center Street Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'B78 9FG'),
        '2026-12-07', '08:30:00', '12:30:00', 'Confirmed', 8.00);
SET @r10 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'cwilliams'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Lehi Silicon Slopes Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'C21 4HJ'),
        '2026-11-10', '08:00:00', '17:30:00', 'Completed', 23.75);
SET @r11 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'cwilliams'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Lehi Silicon Slopes Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'C21 4HJ'),
        '2026-12-08', '08:00:00', '17:30:00', 'Confirmed', 23.75);
SET @r12 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'dgarcia'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Ogden Union Station Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'D35 7KL'),
        '2026-11-21', '10:00:00', '13:00:00', 'Cancelled', 3.75);
SET @r13 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'dgarcia'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Ogden 25th Street Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'D35 7KL'),
        '2026-12-19', '19:00:00', '23:00:00', 'Confirmed', 6.00);
SET @r14 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'ethompson'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Sandy Expo Center Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'E68 1MN'),
        '2026-11-29', '09:00:00', '15:00:00', 'Completed', 21.00);
SET @r15 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'ethompson'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Murray Medical Center Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'E68 1MN'),
        '2026-12-10', '07:30:00', '09:30:00', 'Pending', 4.00);
SET @r16 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'fanderson'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Campus Lot 4'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'F92 2PQ'),
        '2026-12-01', '10:00:00', '14:00:00', 'Completed', 22.00);
SET @r17 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'fanderson'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Campus Lot 4'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'F92 2PQ'),
        '2026-12-14', '10:00:00', '14:00:00', 'Cancelled', 22.00);
SET @r18 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'glee'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Trolley Square Compact Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'G14 5RS'),
        '2026-12-12', '18:00:00', '21:00:00', 'Confirmed', 7.50);
SET @r19 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'glee'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Sugar House Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'G27 8TU'),
        '2026-11-15', '11:00:00', '13:30:00', 'Completed', 5.63);
SET @r20 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'hmartin'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Weber State Stadium Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'H39 3VW'),
        '2026-11-07', '13:00:00', '17:00:00', 'Completed', 8.00);
SET @r21 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'hmartin'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Layton Station Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'H39 3VW'),
        '2026-12-22', '06:30:00', '18:30:00', 'Confirmed', 12.00);
SET @r22 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'iwhite'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Orem University Place Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'I51 6XY'),
        '2026-12-04', '15:00:00', '19:00:00', 'Completed', 6.00);
SET @r23 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'jharris'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'UVU Visitor Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'J63 9ZA'),
        '2026-12-11', '08:00:00', '12:00:00', 'Confirmed', 12.00);
SET @r24 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'kclark'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Provo FrontRunner Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'K75 2BC'),
        '2026-10-30', '07:00:00', '18:00:00', 'Completed', 8.25);
SET @r25 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'llewis'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Thanksgiving Point Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'L99 7FG'),
        '2026-12-27', '10:00:00', '16:00:00', 'Pending', 6.00);
SET @r26 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'mwalker'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'State Street Lot 2'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'M10 1HJ'),
        '2026-11-25', '12:00:00', '15:00:00', 'Cancelled', 4.50);
SET @r27 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'nyoung'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Airport Lot B'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'N22 3KL'),
        '2026-12-18', '05:00:00', '23:30:00', 'Confirmed', 37.00);
SET @r28 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'oking'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Sandy Expo Center Lot'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'O34 5MN'),
        '2026-12-31', '18:00:00', '23:30:00', 'Confirmed', 19.25);
SET @r29 := LAST_INSERT_ID();

INSERT INTO reservations
    (`UserID`, `LotID`, `VehicleID`, `ReservationDate`, `StartTime`, `EndTime`, `Status`, `TotalCost`)
VALUES ((SELECT `UserID` FROM users WHERE `Username` = 'iwhite'),
        (SELECT `LotID` FROM parking_lots WHERE `Name` = 'Downtown Garage'),
        (SELECT `VehicleID` FROM vehicles WHERE `LicensePlate` = 'I51 6XY'),
        '2026-12-05', '12:00:00', '15:00:00', 'Confirmed', 12.00);
SET @r30 := LAST_INSERT_ID();

-- ---------------------------------------------------------------------
-- payments: Completed for Confirmed/Completed reservations, Refunded for
-- paid reservations that were later cancelled. Amount = TotalCost.
-- ---------------------------------------------------------------------
INSERT INTO payments
    (`ReservationID`, `Amount`, `PaymentMethod`, `PaymentStatus`, `TransactionRef`, `PaidAt`)
VALUES
    (@r1, 16.50, 'Credit Card', 'Completed', 'TXN-20261029-4137', '2026-10-29 18:43:00'),
    (@r2, 14.00, 'Mobile Wallet', 'Completed', 'TXN-20261110-4174', '2026-11-10 18:26:00'),
    (@r3, 24.00, 'Debit Card', 'Refunded', 'TXN-20261123-4211', '2026-11-23 18:09:00'),
    (@r4, 8.00, 'Credit Card', 'Completed', 'TXN-20261203-4248', '2026-12-03 18:52:00'),
    (@r5, 6.25, 'Mobile Wallet', 'Completed', 'TXN-20261203-4285', '2026-12-03 18:35:00'),
    (@r7, 36.00, 'Credit Card', 'Completed', 'TXN-20261007-4322', '2026-10-07 18:01:00'),
    (@r8, 12.00, 'Mobile Wallet', 'Completed', 'TXN-20261203-4359', '2026-12-03 20:17:00'),
    (@r9, 4.00, 'Debit Card', 'Completed', 'TXN-20261019-4396', '2026-10-19 18:27:00'),
    (@r10, 8.00, 'Credit Card', 'Completed', 'TXN-20261129-4433', '2026-11-29 18:10:00'),
    (@r11, 23.75, 'Credit Card', 'Completed', 'TXN-20261107-4470', '2026-11-07 18:53:00'),
    (@r12, 23.75, 'Credit Card', 'Completed', 'TXN-20261202-4507', '2026-12-02 18:36:00'),
    (@r14, 6.00, 'Debit Card', 'Completed', 'TXN-20261203-4544', '2026-12-03 20:11:00'),
    (@r15, 21.00, 'Mobile Wallet', 'Completed', 'TXN-20261122-4581', '2026-11-22 18:45:00'),
    (@r17, 22.00, 'Credit Card', 'Completed', 'TXN-20261126-4618', '2026-11-26 18:11:00'),
    (@r18, 22.00, 'Credit Card', 'Refunded', 'TXN-20261203-4655', '2026-12-03 20:27:00'),
    (@r19, 7.50, 'Credit Card', 'Completed', 'TXN-20261203-4692', '2026-12-03 20:16:00'),
    (@r20, 5.63, 'Debit Card', 'Completed', 'TXN-20261109-4729', '2026-11-09 18:20:00'),
    (@r21, 8.00, 'Mobile Wallet', 'Completed', 'TXN-20261029-4766', '2026-10-29 18:03:00'),
    (@r22, 12.00, 'Debit Card', 'Completed', 'TXN-20261203-4803', '2026-12-03 20:43:00'),
    (@r23, 6.00, 'Credit Card', 'Completed', 'TXN-20261127-4840', '2026-11-27 18:29:00'),
    (@r24, 12.00, 'Mobile Wallet', 'Completed', 'TXN-20261203-4877', '2026-12-03 20:21:00'),
    (@r25, 8.25, 'Debit Card', 'Completed', 'TXN-20261025-4914', '2026-10-25 18:55:00'),
    (@r28, 37.00, 'Credit Card', 'Completed', 'TXN-20261203-4951', '2026-12-03 20:37:00'),
    (@r29, 19.25, 'Mobile Wallet', 'Completed', 'TXN-20261203-4988', '2026-12-03 20:26:00'),
    (@r30, 12.00, 'Debit Card', 'Completed', 'TXN-20261201-5025', '2026-12-01 18:30:00');

-- ---------------------------------------------------------------------
-- notifications: confirmations, 15-minute time-limit alerts, and
-- cancellations; IsRead = 1 for read, 0 for unread
-- ---------------------------------------------------------------------
INSERT INTO notifications (`ReservationID`, `Type`, `Message`, `SentAt`, `IsRead`)
VALUES
    (@r1, 'Time Limit', CONCAT('Your reservation RES-', @r1, ' at Campus Lot 4 ends in 15 minutes (12:00 PM). Extend your session if you need more time.'), '2026-11-03 11:45:00', 1),
    (@r2, 'Time Limit', CONCAT('Your reservation RES-', @r2, ' at Downtown Garage ends in 15 minutes (4:30 PM). Extend your session if you need more time.'), '2026-11-18 16:15:00', 1),
    (@r3, 'Cancellation', CONCAT('Your reservation RES-', @r3, ' at Airport Lot B on Nov 26, 2026 was cancelled. A refund of $24.00 was issued.'), '2026-11-24 20:09:00', 1),
    (@r4, 'Confirmation', CONCAT('Your reservation RES-', @r4, ' at Downtown Garage on Dec 9, 2026 from 9:00 AM to 11:00 AM is confirmed. Estimated cost: $8.00.'), '2026-12-03 18:53:00', 0),
    (@r5, 'Confirmation', CONCAT('Your reservation RES-', @r5, ' at Trolley Square Compact Lot on Dec 12, 2026 from 5:30 PM to 8:00 PM is confirmed. Estimated cost: $6.25.'), '2026-12-03 18:36:00', 0),
    (@r7, 'Time Limit', CONCAT('Your reservation RES-', @r7, ' at Downtown Garage ends in 15 minutes (5:00 PM). Extend your session if you need more time.'), '2026-10-14 16:45:00', 1),
    (@r8, 'Confirmation', CONCAT('Your reservation RES-', @r8, ' at Gateway Garage on Dec 15, 2026 from 6:00 PM to 10:00 PM is confirmed. Estimated cost: $12.00.'), '2026-12-03 20:18:00', 0),
    (@r9, 'Time Limit', CONCAT('Your reservation RES-', @r9, ' at BYU Stadium Lot ends in 15 minutes (4:00 PM). Extend your session if you need more time.'), '2026-10-24 15:45:00', 1),
    (@r10, 'Confirmation', CONCAT('Your reservation RES-', @r10, ' at Provo Center Street Garage on Dec 7, 2026 from 8:30 AM to 12:30 PM is confirmed. Estimated cost: $8.00.'), '2026-11-29 18:11:00', 0),
    (@r11, 'Time Limit', CONCAT('Your reservation RES-', @r11, ' at Lehi Silicon Slopes Garage ends in 15 minutes (5:30 PM). Extend your session if you need more time.'), '2026-11-10 17:15:00', 1),
    (@r12, 'Confirmation', CONCAT('Your reservation RES-', @r12, ' at Lehi Silicon Slopes Garage on Dec 8, 2026 from 8:00 AM to 5:30 PM is confirmed. Estimated cost: $23.75.'), '2026-12-02 18:37:00', 1),
    (@r13, 'Cancellation', CONCAT('Your reservation RES-', @r13, ' at Ogden Union Station Lot on Nov 21, 2026 was cancelled.'), '2026-11-18 11:00:00', 1),
    (@r14, 'Confirmation', CONCAT('Your reservation RES-', @r14, ' at Ogden 25th Street Garage on Dec 19, 2026 from 7:00 PM to 11:00 PM is confirmed. Estimated cost: $6.00.'), '2026-12-03 20:12:00', 0),
    (@r15, 'Time Limit', CONCAT('Your reservation RES-', @r15, ' at Sandy Expo Center Lot ends in 15 minutes (3:00 PM). Extend your session if you need more time.'), '2026-11-29 14:45:00', 1),
    (@r18, 'Cancellation', CONCAT('Your reservation RES-', @r18, ' at Campus Lot 4 on Dec 14, 2026 was cancelled. A refund of $22.00 was issued.'), '2026-12-04 22:27:00', 0),
    (@r19, 'Confirmation', CONCAT('Your reservation RES-', @r19, ' at Trolley Square Compact Lot on Dec 12, 2026 from 6:00 PM to 9:00 PM is confirmed. Estimated cost: $7.50.'), '2026-12-03 20:17:00', 0),
    (@r22, 'Confirmation', CONCAT('Your reservation RES-', @r22, ' at Layton Station Garage on Dec 22, 2026 from 6:30 AM to 6:30 PM is confirmed. Estimated cost: $12.00.'), '2026-12-03 20:44:00', 0),
    (@r24, 'Confirmation', CONCAT('Your reservation RES-', @r24, ' at UVU Visitor Lot on Dec 11, 2026 from 8:00 AM to 12:00 PM is confirmed. Estimated cost: $12.00.'), '2026-12-03 20:22:00', 1),
    (@r27, 'Cancellation', CONCAT('Your reservation RES-', @r27, ' at State Street Lot 2 on Nov 25, 2026 was cancelled.'), '2026-11-22 11:00:00', 1),
    (@r28, 'Confirmation', CONCAT('Your reservation RES-', @r28, ' at Airport Lot B on Dec 18, 2026 from 5:00 AM to 11:30 PM is confirmed. Estimated cost: $37.00.'), '2026-12-03 20:38:00', 0),
    (@r29, 'Confirmation', CONCAT('Your reservation RES-', @r29, ' at Sandy Expo Center Lot on Dec 31, 2026 from 6:00 PM to 11:30 PM is confirmed. Estimated cost: $19.25.'), '2026-12-03 20:27:00', 0),
    (@r30, 'Confirmation', CONCAT('Your reservation RES-', @r30, ' at Downtown Garage on Dec 5, 2026 from 12:00 PM to 3:00 PM is confirmed. Estimated cost: $12.00.'), '2026-12-01 18:31:00', 1);

COMMIT;
