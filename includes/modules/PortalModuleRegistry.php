<?php

class PortalModuleRegistry {
    private array $modules = [];
    private array $paths = [];

    public function add(PortalModuleInterface $module, string $modulePath): void {
        $moduleId = $module->getId();
        if (isset($this->modules[$moduleId])) {
            throw new RuntimeException('Duplicate module ID: ' . $moduleId);
        }

        $this->modules[$moduleId] = $module;
        $this->paths[$moduleId] = $modulePath;
    }

    public function modulePaths(): array {
        return $this->paths;
    }

    public function all(): array {
        return $this->modules;
    }

    public function resolveLoadOrder(): array {
        $visited = [];
        $visiting = [];
        $ordered = [];

        foreach (array_keys($this->modules) as $moduleId) {
            $this->visit($moduleId, $visited, $visiting, $ordered);
        }

        return $ordered;
    }

    private function visit(string $moduleId, array &$visited, array &$visiting, array &$ordered): void {
        if (!isset($this->modules[$moduleId])) {
            throw new RuntimeException('Unknown module dependency: ' . $moduleId);
        }

        if (isset($visited[$moduleId])) {
            return;
        }

        if (isset($visiting[$moduleId])) {
            throw new RuntimeException('Circular module dependency detected at: ' . $moduleId);
        }

        $visiting[$moduleId] = true;

        foreach ($this->modules[$moduleId]->getDependencies() as $dependencyId) {
            $this->visit($dependencyId, $visited, $visiting, $ordered);
        }

        unset($visiting[$moduleId]);
        $visited[$moduleId] = true;
        $ordered[] = $this->modules[$moduleId];
    }
}
