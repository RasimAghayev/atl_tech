<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\CodeQuality\Rector\Class_\InlineConstructorDefaultToPropertyRector;
use Rector\CodeQuality\Rector\If_\SimplifyIfReturnBoolRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\Set\ValueObject\LevelSetList;

return static function (RectorConfig $rectorConfig): void {
    // Paths to refactor
    $rectorConfig->paths([
        __DIR__.'/app',
        __DIR__.'/tests',
        __DIR__.'/database',
    ]);

    // Register rules
    $rectorConfig->rule(InlineConstructorDefaultToPropertyRector::class);
    $rectorConfig->rule(ReadOnlyPropertyRector::class);
    $rectorConfig->rule(SimplifyIfReturnBoolRector::class);
    $rectorConfig->rule(RemoveUnusedPrivateMethodRector::class);
    $rectorConfig->rule(RemoveUnusedPrivatePropertyRector::class);

    // Sets - define rule sets
    $rectorConfig->sets([
        LevelSetList::UP_TO_PHP_83,
    ]);

    // Skip certain rules
    $rectorConfig->skip([
        ReadOnlyClassRector::class,
    ]);

    // Skip certain files/directories
    $rectorConfig->skip([
        __DIR__.'/vendor',
        __DIR__.'/storage',
        __DIR__.'/bootstrap/cache',
        __DIR__.'/app/Modules/CallEvent/Http/Controllers/CallEventQueryController.php',
        __DIR__.'/app/Modules/CallEvent/Http/Controllers/CallEventController.php',
        __DIR__.'/app/Http/Controllers/SwaggerController.php',
    ]);

    // Parallel processing
    $rectorConfig->parallel();
};
