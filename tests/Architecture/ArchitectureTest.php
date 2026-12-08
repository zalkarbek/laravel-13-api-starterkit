<?php

arch('application code excludes debugging functions')
    ->expect('App')
    ->not->toUse(['dd', 'dump', 'die']);

foreach (glob(dirname(__DIR__, 2).'/app/Modules/*', GLOB_ONLYDIR) ?: [] as $moduleDirectory) {
    $module = basename($moduleDirectory);
    $namespace = "App\\Modules\\{$module}";

    if (is_dir($moduleDirectory.'/Application')) {
        arch("{$module} application stays independent of HTTP and concrete adapters")
            ->expect("{$namespace}\\Application")
            ->not->toUse([
                "{$namespace}\\Presentation",
                "{$namespace}\\Infrastructure",
                'Illuminate\\Http',
            ]);
    }

    if (is_dir($moduleDirectory.'/Domain')) {
        arch("{$module} domain stays independent of outer layers")
            ->expect("{$namespace}\\Domain")
            ->not->toUse([
                "{$namespace}\\Application",
                "{$namespace}\\Presentation",
                "{$namespace}\\Infrastructure",
                'Illuminate\\Http',
            ]);
    }
}
