UPDATE societies
SET role_quotas = JSON_OBJECT()
WHERE role_quotas IS NULL OR JSON_TYPE(role_quotas) = 'NULL';
