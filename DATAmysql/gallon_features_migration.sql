USE triple_a_water_iot;

CREATE TABLE IF NOT EXISTS customer_gallon_requests (
    request_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    request_type ENUM('Refill','Repair','Buy New') NOT NULL,
    gallon_type VARCHAR(100) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    notes VARCHAR(255) DEFAULT NULL,
    request_status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gallon_request_customer FOREIGN KEY (customer_id)
        REFERENCES customers(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE customer_gallon_requests
    ADD COLUMN IF NOT EXISTS stock_applied TINYINT(1) NOT NULL DEFAULT 0;
