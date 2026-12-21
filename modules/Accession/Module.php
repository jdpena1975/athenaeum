<?php

class PortalAccessionModule implements PortalModuleInterface {
    private string $modulePath;

    public function __construct(string $modulePath) {
        $this->modulePath = $modulePath;
    }

    public function getId(): string {
        return 'accession';
    }

    public function getName(): string {
        return 'Accession Manager';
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
        $context->set('modules.accession.enabled', true);
        $context->map('accessionConfig', function(): array {
            return [
                'base_path' => '/admin/accessions',
                'module_id' => 'accession',
            ];
        });
    }

    public function boot(PortalModuleContext $context): void {}
}
