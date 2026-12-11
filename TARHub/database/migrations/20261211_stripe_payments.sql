-- Author: TARHub Team (Module 4)
ALTER TABLE societies
    ADD COLUMN stripe_connected_account_id VARCHAR(255) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT NOT NULL,
    registration_id INT NOT NULL,
    stripe_checkout_session_id VARCHAR(255) NOT NULL,
    stripe_payment_intent_id VARCHAR(255) DEFAULT NULL,
    amount_expected DECIMAL(10,2) NOT NULL,
    amount_received DECIMAL(10,2) DEFAULT NULL,
    currency VARCHAR(3) NOT NULL,
    promo_code VARCHAR(40) DEFAULT NULL,
    status VARCHAR(30) NOT NULL,
    environment VARCHAR(10) NOT NULL,
    created_at DATETIME NOT NULL,
    paid_at DATETIME DEFAULT NULL,
    PRIMARY KEY(id),
    UNIQUE KEY uniq_payment_registration (registration_id),
    UNIQUE KEY uniq_payment_session (stripe_checkout_session_id),
    UNIQUE KEY uniq_payment_intent (stripe_payment_intent_id),
    CONSTRAINT fk_payment_registration FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stripe_webhook_events (
    id INT AUTO_INCREMENT NOT NULL,
    stripe_event_id VARCHAR(255) NOT NULL,
    event_type VARCHAR(120) NOT NULL,
    processed_at DATETIME NOT NULL,
    PRIMARY KEY(id),
    UNIQUE KEY uniq_stripe_event (stripe_event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
