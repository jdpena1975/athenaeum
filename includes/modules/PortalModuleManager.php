<?php

class PortalModuleManager {
    private PortalModuleRegistry $registry;
    private PortalModuleContext $context;
    private array $orderedModules = [];

    public function __construct(PortalModuleRegistry $registry, PortalModuleContext $context) {
        $this->registry = $registry;
        $this->context = $context;
        $this->orderedModules = $registry->resolveLoadOrder();
    }

    public function registerAll(): void {
        foreach ($this->orderedModules as $module) {
            $module->register($this->context);
        }
    }

    public function runMigrations(PDO $db): void {
        $db->exec("CREATE TABLE IF NOT EXISTS module_migrations (
            module_id TEXT NOT NULL,
            migration_file TEXT NOT NULL,
            applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (module_id, migration_file)
        )");

        foreach ($this->orderedModules as $module) {
            $migrationPath = $module->getMigrationPath();
            if ($migrationPath === null || !is_dir($migrationPath)) {
                continue;
            }

            $files = glob($migrationPath . DIRECTORY_SEPARATOR . '*.sql') ?: [];
            sort($files, SORT_STRING);

            foreach ($files as $filePath) {
                $migrationFile = basename($filePath);
                $alreadyApplied = $db->prepare('SELECT 1 FROM module_migrations WHERE module_id = ? AND migration_file = ?');
                $alreadyApplied->execute([$module->getId(), $migrationFile]);
                if ($alreadyApplied->fetchColumn()) {
                    continue;
                }

                $sql = file_get_contents($filePath);
                if ($sql === false) {
                    throw new RuntimeException('Unable to read migration file: ' . $filePath);
                }

                $db->beginTransaction();
                try {
                    $db->exec($sql);
                    $markApplied = $db->prepare('INSERT INTO module_migrations (module_id, migration_file) VALUES (?, ?)');
                    $markApplied->execute([$module->getId(), $migrationFile]);
                    $db->commit();
                } catch (Throwable $e) {
                    $db->rollBack();
                    throw $e;
                }
            }
        }
    }

    public function bootAll(): void {
        foreach ($this->orderedModules as $module) {
            $module->boot($this->context);
        }
    }

    public function metadata(): array {
        $rows = [];
        foreach ($this->orderedModules as $module) {
            $rows[] = [
                'id' => $module->getId(),
                'name' => $module->getName(),
                'version' => $module->getVersion(),
                'dependencies' => $module->getDependencies(),
            ];
        }

        return $rows;
    }
}
