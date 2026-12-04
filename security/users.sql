CREATE TABLE IF NOT EXISTS users (
    `UserID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `Username` VARCHAR(100) NOT NULL,
    `Name` VARCHAR(150) NOT NULL,
    `Email` VARCHAR(254) NOT NULL,
    `Phone` VARCHAR(30) NULL,
    `PasswordHash` VARCHAR(255) NOT NULL,
    `Role` ENUM('manager', 'driver') NOT NULL,
    `CreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`UserID`),
    UNIQUE KEY uq_users_username (`Username`),
    UNIQUE KEY uq_users_email (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (`Username`, `Name`, `Email`, `Phone`, `PasswordHash`, `Role`)
VALUES
    ('bsmith', 'Bob Smith', 'bsmith@smartpark.test', NULL,
     '$2y$10$8IxQ2ocPNvatAGu0ajveke9QJnqRMRETIsp.IdakOm9IRSu1rLW1q', 'manager'),
    ('pjones', 'Pat Jones', 'pjones@smartpark.test', NULL,
     '$2y$10$o.7rG9nwgj97Ckqw9THoOOLmwfLRP4CTHwGVqo4kCuaFkdv3wj9I6', 'driver');
