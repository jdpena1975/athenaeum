<?php

interface PortalModuleInterface {
    public function getId(): string;

    public function getName(): string;

    public function getVersion(): string;

    public function getDependencies(): array;

    public function getMigrationPath(): ?string;

    public function register(PortalModuleContext $context): void;

    public function boot(PortalModuleContext $context): void;
}
