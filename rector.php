<?php

use Rector\Config\RectorConfig;

/*
 * Automatic upgrades to the PHP version in composer.json (php ^8.4).
 * Run: composer rector (dry run: composer rector -- --dry-run).
 */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/bootstrap/app.php',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withPhpSets();
