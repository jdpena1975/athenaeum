<?php

class PortalArchiveMapModule implements PortalModuleInterface {
    private string $modulePath;

    public function __construct(string $modulePath) {
        $this->modulePath = $modulePath;
    }

    public function getId(): string {
        return 'archive_map';
    }

    public function getName(): string {
        return 'Archive Map';
    }

    public function getVersion(): string {
        return '1.0.0';
    }

    public function getDependencies(): array {
        return ['core'];
    }

    public function getMigrationPath(): ?string {
        return $this->modulePath . '/migrations';
    }

    public function register(PortalModuleContext $context): void {
        $modulePath = $context->modulePath('archive_map');
        $context->set('modules.archive_map.path', $modulePath);
        $context->set('modules.archive_map.enabled', true);

        $context->map('archiveMapConfig', function(): array {
            return [
                'base_path' => '/archive-map',
                'module_id' => 'archive_map',
            ];
        });
    }

    public function boot(PortalModuleContext $context): void {
        // Intentionally empty for now. Route extraction happens in a later phase.
    }
}
