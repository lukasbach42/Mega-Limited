-- Synthetic staging schema only. Never deploy to live or store real leads.
-- MySQL 8.4 / InnoDB. No seed data or credentials.
CREATE TABLE mega_demo_lead (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 test_number SMALLINT UNSIGNED NOT NULL UNIQUE,
 created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 utm_source VARCHAR(64) NOT NULL,
 utm_medium ENUM('test','organic','direct','referral') NOT NULL,
 utm_campaign VARCHAR(64) NOT NULL,
 CHECK (test_number BETWEEN 1 AND 9999)
) ENGINE=InnoDB;
CREATE TABLE mega_demo_consent (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 lead_id BIGINT UNSIGNED NOT NULL,
 event_type ENUM('granted','withdrawn') NOT NULL,
 text_version VARCHAR(64) NOT NULL,
 occurred_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 FOREIGN KEY (lead_id) REFERENCES mega_demo_lead(id)
) ENGINE=InnoDB;
CREATE TABLE mega_demo_booking (
 lead_id BIGINT UNSIGNED PRIMARY KEY,
 slot_id ENUM('demo-slot-1','demo-slot-2') NOT NULL UNIQUE,
 created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 FOREIGN KEY (lead_id) REFERENCES mega_demo_lead(id)
) ENGINE=InnoDB;
-- Application must insert lead and grant in one transaction, lock lead before
-- booking/withdrawal, and remove booking on withdrawal in the same transaction.
-- Unique constraints arbitrate concurrent duplicates; never acknowledge before commit.
-- No public endpoint, real calendar, production consent or production CRM.
