<?php

class PortalModuleContext {
    private string $appRoot;
    private array $modulePaths;

    public function __construct(string $appRoot, array $modulePaths) {
        $this->appRoot = $appRoot;
        $this->modulePaths = $modulePaths;
    }

    public function appRoot(): string {
        return $this->appRoot;
    }

    public function modulePath(string $moduleId): ?string {
        return $this->modulePaths[$moduleId] ?? null;
    }

    public function map(string $key, callable $resolver): void {
        Flight::map($key, $resolver);
    }

    public function set(string $key, $value): void {
        Flight::set($key, $value);
    }

    public function get(string $key, $default = null) {
        return Flight::has($key) ? Flight::get($key) : $default;
    }
}
