-- SQL script to create the registration_forms table

CREATE TABLE IF NOT EXISTS registration_forms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subscriber_id VARCHAR(20) NOT NULL,
    series_number INT NOT NULL UNIQUE,
    file_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscriber_id) REFERENCES subscribers(account_id)
);