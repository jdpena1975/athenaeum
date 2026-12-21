CREATE INDEX IF NOT EXISTS idx_module_migrations_applied_at
ON module_migrations(applied_at);
