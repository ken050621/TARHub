ALTER TABLE societies
    ADD COLUMN max_members INT NULL,
    ADD COLUMN role_quotas JSON NULL;

UPDATE societies SET role_quotas = JSON_OBJECT() WHERE role_quotas IS NULL;

ALTER TABLE societies
    MODIFY COLUMN role_quotas JSON NOT NULL;

ALTER TABLE society_memberships
    MODIFY COLUMN member_role VARCHAR(80) NOT NULL;
