<?php

require_once APP_ROOT . '/includes/modules/PortalModuleInterface.php';
require_once APP_ROOT . '/includes/modules/PortalModuleContext.php';
require_once APP_ROOT . '/includes/modules/PortalModuleRegistry.php';
require_once APP_ROOT . '/includes/modules/PortalModuleManager.php';

function loadPortalModuleManager(string $appRoot): PortalModuleManager {
    $definitions = require $appRoot . '/includes/modules/modules.php';

    $registry = new PortalModuleRegistry();

    foreach ($definitions as $definition) {
        $modulePath = $definition['path'];
        $entryFile = $modulePath . '/Module.php';
        if (!file_exists($entryFile)) {
            throw new RuntimeException('Module entry file not found: ' . $entryFile);
        }

        require_once $entryFile;

        $className = $definition['class'];
        if (!class_exists($className)) {
            throw new RuntimeException('Module class not found: ' . $className);
        }

        $instance = new $className($modulePath);
        if (!$instance instanceof PortalModuleInterface) {
            throw new RuntimeException('Invalid module instance for class: ' . $className);
        }

        $registry->add($instance, $modulePath);
    }

    $context = new PortalModuleContext($appRoot, $registry->modulePaths());

    return new PortalModuleManager($registry, $context);
}
