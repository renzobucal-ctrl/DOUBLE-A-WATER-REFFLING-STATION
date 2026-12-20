ALTER TABLE customers
    ADD COLUMN location_updated_at DATETIME DEFAULT NULL AFTER longitude;
