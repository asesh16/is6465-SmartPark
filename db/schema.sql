-- =====================================================================
-- SmartPark Solutions - database schema
-- IS 6465 Group Project
--
-- Creates the five application tables from the ERD. The users table is
-- created separately by security/users.sql, which must be loaded FIRST
-- because every table below links back to users.UserID.
--
-- Load order:
--   1. security/users.sql
--   2. db/schema.sql   (this file)
--   3. db/seed.sql
--
-- Safe to rerun: every table uses CREATE TABLE IF NOT EXISTS, so running
-- this file again leaves existing tables and data unchanged.
--
-- Delete rules:
--   - A user, parking lot, or vehicle that still has reservations cannot
--     be deleted (ON DELETE RESTRICT).
--   - A manager who still manages a parking lot cannot be deleted.
--   - Deleting a user removes that user's vehicles (ON DELETE CASCADE),
--     but only when none of them are used by a reservation.
--   - Deleting a reservation also deletes its payments and notifications
--     (ON DELETE CASCADE).
-- =====================================================================

-- ---------------------------------------------------------------------
-- parking_lots: one row per parking facility. Managed by a Lot Manager.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS parking_lots (
    `LotID`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `ManagerID`      INT UNSIGNED  NOT NULL,
    `Name`           VARCHAR(100)  NOT NULL,
    `Address`        VARCHAR(255)  NOT NULL,
    `Latitude`       DECIMAL(9,6)  NULL,
    `Longitude`      DECIMAL(9,6)  NULL,
    `TotalSpots`     INT UNSIGNED  NOT NULL,
    `AvailableSpots` INT UNSIGNED  NOT NULL,
    `HourlyRate`     DECIMAL(6,2)  NOT NULL,
    `LastUpdated`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`LotID`),
    UNIQUE KEY uq_parking_lots_name (`Name`),
    KEY idx_parking_lots_manager (`ManagerID`),
    CONSTRAINT fk_parking_lots_manager
        FOREIGN KEY (`ManagerID`) REFERENCES users (`UserID`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_parking_lots_total CHECK (`TotalSpots` > 0),
    CONSTRAINT chk_parking_lots_available CHECK (`AvailableSpots` <= `TotalSpots`),
    CONSTRAINT chk_parking_lots_rate CHECK (`HourlyRate` >= 0),
    CONSTRAINT chk_parking_lots_latitude CHECK (`Latitude` IS NULL OR `Latitude` BETWEEN -90 AND 90),
    CONSTRAINT chk_parking_lots_longitude CHECK (`Longitude` IS NULL OR `Longitude` BETWEEN -180 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- vehicles: cars registered to a driver's account.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vehicles (
    `VehicleID`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `UserID`       INT UNSIGNED NOT NULL,
    `LicensePlate` VARCHAR(15)  NOT NULL,
    `VehicleType`  VARCHAR(30)  NOT NULL,
    `Color`        VARCHAR(30)  NULL,
    PRIMARY KEY (`VehicleID`),
    UNIQUE KEY uq_vehicles_plate (`LicensePlate`),
    KEY idx_vehicles_user (`UserID`),
    CONSTRAINT fk_vehicles_user
        FOREIGN KEY (`UserID`) REFERENCES users (`UserID`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- reservations: a driver's booking of a spot at a lot for one vehicle.
-- IDs start at 1001 so they can be shown as RES-1001, RES-1002, ...
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    `ReservationID`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `UserID`          INT UNSIGNED NOT NULL,
    `LotID`           INT UNSIGNED NOT NULL,
    `VehicleID`       INT UNSIGNED NOT NULL,
    `ReservationDate` DATE         NOT NULL,
    `StartTime`       TIME         NOT NULL,
    `EndTime`         TIME         NOT NULL,
    `Status`          ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled')
                                   NOT NULL DEFAULT 'Pending',
    `TotalCost`       DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (`ReservationID`),
    KEY idx_reservations_user (`UserID`),
    KEY idx_reservations_lot_date (`LotID`, `ReservationDate`),
    KEY idx_reservations_vehicle (`VehicleID`),
    CONSTRAINT fk_reservations_user
        FOREIGN KEY (`UserID`) REFERENCES users (`UserID`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reservations_lot
        FOREIGN KEY (`LotID`) REFERENCES parking_lots (`LotID`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reservations_vehicle
        FOREIGN KEY (`VehicleID`) REFERENCES vehicles (`VehicleID`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_reservations_times CHECK (`EndTime` > `StartTime`),
    CONSTRAINT chk_reservations_cost CHECK (`TotalCost` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=1001 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- payments: charges and refunds for a reservation.
-- Card numbers are never stored; only the gateway's TransactionRef.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    `PaymentID`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ReservationID`  INT UNSIGNED NOT NULL,
    `Amount`         DECIMAL(8,2) NOT NULL,
    `PaymentMethod`  ENUM('Credit Card', 'Debit Card', 'Mobile Wallet') NOT NULL,
    `PaymentStatus`  ENUM('Pending', 'Completed', 'Failed', 'Refunded')
                                  NOT NULL DEFAULT 'Pending',
    `TransactionRef` VARCHAR(100) NULL,
    `PaidAt`         DATETIME     NULL,
    PRIMARY KEY (`PaymentID`),
    UNIQUE KEY uq_payments_transaction (`TransactionRef`),
    KEY idx_payments_reservation (`ReservationID`),
    CONSTRAINT fk_payments_reservation
        FOREIGN KEY (`ReservationID`) REFERENCES reservations (`ReservationID`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_payments_amount CHECK (`Amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- notifications: confirmation, time-limit, and cancellation alerts.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    `NotificationID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ReservationID`  INT UNSIGNED NOT NULL,
    `Type`           ENUM('Confirmation', 'Time Limit', 'Cancellation') NOT NULL,
    `Message`        VARCHAR(255) NOT NULL,
    `SentAt`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `IsRead`         BOOLEAN      NOT NULL DEFAULT 0,  -- BOOLEAN is stored as TINYINT(1)
    PRIMARY KEY (`NotificationID`),
    KEY idx_notifications_reservation (`ReservationID`),
    CONSTRAINT fk_notifications_reservation
        FOREIGN KEY (`ReservationID`) REFERENCES reservations (`ReservationID`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_notifications_is_read CHECK (`IsRead` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
