<?php

class PortalFindingAidModule implements PortalModuleInterface {
    private string $modulePath;

    public function __construct(string $modulePath) {
        $this->modulePath = $modulePath;
    }

    public function getId(): string {
        return 'finding_aid';
    }

    public function getName(): string {
        return 'Finding Aid Manager';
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
        $modulePath = $context->modulePath('finding_aid');
        $context->set('modules.finding_aid.path', $modulePath);
        $context->set('modules.finding_aid.enabled', true);

        $context->map('findingAidConfig', function(): array {
            return [
                'base_path' => '/admin/finding-aids',
                'module_id' => 'finding_aid',
            ];
        });
    }

    public function boot(PortalModuleContext $context): void {
        // Route extraction can move here later. Manager routes remain in public/index.php for now.
    }
}
