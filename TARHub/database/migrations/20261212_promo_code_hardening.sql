-- Author: TARHub Team (Module 4 - Promo Code hardening)
ALTER TABLE registrations ADD COLUMN promo_code VARCHAR(40) DEFAULT NULL;
ALTER TABLE registrations ADD COLUMN promo_reservation_status VARCHAR(20) NOT NULL DEFAULT 'none';
ALTER TABLE promo_codes ADD COLUMN reserved_count INT NOT NULL DEFAULT 0;
