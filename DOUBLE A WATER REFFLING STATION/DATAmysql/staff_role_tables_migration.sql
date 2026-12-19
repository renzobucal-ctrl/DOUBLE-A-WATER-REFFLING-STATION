USE triple_a_water_iot;

SET @staff_column_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'drivers' AND COLUMN_NAME = 'staff_id'
);
SET @add_staff_column = IF(
    @staff_column_exists = 0,
    'ALTER TABLE drivers ADD COLUMN staff_id INT UNSIGNED NULL UNIQUE',
    'SELECT 1'
);
PREPARE add_staff_column_stmt FROM @add_staff_column;
EXECUTE add_staff_column_stmt;
DEALLOCATE PREPARE add_staff_column_stmt;

CREATE TABLE IF NOT EXISTS delivery_riders (
    staff_id INT UNSIGNED PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_delivery_riders_staff FOREIGN KEY (staff_id) REFERENCES staff_members(staff_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS partner_riders (
    staff_id INT UNSIGNED PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_partner_riders_staff FOREIGN KEY (staff_id) REFERENCES staff_members(staff_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refilling_staff (
    staff_id INT UNSIGNED PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_refilling_staff_member FOREIGN KEY (staff_id) REFERENCES staff_members(staff_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO delivery_riders (staff_id)
SELECT staff_id FROM staff_members WHERE assigned_to = 'Delivery Rider';

INSERT IGNORE INTO partner_riders (staff_id)
SELECT staff_id FROM staff_members WHERE assigned_to = 'Partner Rider';

INSERT IGNORE INTO refilling_staff (staff_id)
SELECT staff_id FROM staff_members WHERE assigned_to = 'Refilling';
