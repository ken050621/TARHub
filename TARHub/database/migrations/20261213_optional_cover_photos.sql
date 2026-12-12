-- Existing installations. Docker applies the same nullable columns via Doctrine schema sync.
ALTER TABLE societies ADD COLUMN cover_url VARCHAR(120) DEFAULT NULL;
ALTER TABLE events ADD COLUMN cover_url VARCHAR(120) DEFAULT NULL;
