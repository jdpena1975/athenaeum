<?php

class PortalCoreModule implements PortalModuleInterface {
    private string $modulePath;

    public function __construct(string $modulePath) {
        $this->modulePath = $modulePath;
    }

    public function getId(): string {
        return 'core';
    }

    public function getName(): string {
        return 'Core';
    }

    public function getVersion(): string {
        return '1.0.0';
    }

    public function getDependencies(): array {
        return [];
    }

    public function getMigrationPath(): ?string {
        return $this->modulePath . '/migrations';
    }

    public function register(PortalModuleContext $context): void {
        $context->set('modules.core.enabled', true);
    }

    public function boot(PortalModuleContext $context): void {
        $context->map('moduleEnabled', function(string $moduleId): bool {
            $all = Flight::get('modules.meta') ?: [];
            foreach ($all as $module) {
                if (($module['id'] ?? null) === $moduleId) {
                    return true;
                }
            }
            return false;
        });
    }
}
