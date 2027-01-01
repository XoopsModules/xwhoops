<?php

declare(strict_types=1);

/**
 * Rector configuration — XOOPS module DevOps baseline.
 *
 * Generated from the baseline template for profile: XOOPS 2.5.11 / PHP 7.4.0+
 * Overlay version: 1.4.1  (do not edit the marker line below)
 * xoops-overlay:profile=25x
 *
 * @see https://getrector.com/documentation/config-configuration
 *
 * @copyright 2002-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Rector\CodeQuality\Rector\Expression\InlineIfToExplicitIfRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withCache(__DIR__ . '/.build/rector')
    ->withPaths([__DIR__])
    // Pin the language level for this profile so refactors never overshoot the supported runtime.
    ->withPhpVersion(PhpVersion::PHP_74)
    ->withPhpSets(php74: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
    )
    // XOOPS legacy globals & dynamic handler patterns generate noise; skip what we cannot safely change.
    ->withSkip([
        __DIR__ . '/vendor',
        __DIR__ . '/common',
        __DIR__ . '/.build',
        __DIR__ . '/assets',
        __DIR__ . '/node_modules',
        __DIR__ . '/language',
        __DIR__ . '/templates',
        // XOOPS standard one-line file guard: defined('XOOPS_ROOT_PATH') || exit(...);
        InlineIfToExplicitIfRector::class,
        // Test doubles may define intentional no-op stubs matching core/module APIs.
        RemoveEmptyClassMethodRector::class => [__DIR__ . '/tests'],
        // Smarty-compiled or generated files, if any.
        '*/templates_c/*',
    ]);
