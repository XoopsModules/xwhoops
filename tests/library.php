<?php

declare(strict_types=1);

// Shows an error page with the installed Whoops library. Runs on PHP 7.4 without the development tools.

use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;

if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';

$handler = new PrettyPageHandler();
$handler->handleUnconditionally(true);
$handler->addDataTableCallback('Queries', static function (): array {
    return ['1 - 0.000100' => 'SELECT 1'];
});

$whoops = new Run();
$whoops->allowQuit(false);
$whoops->writeToOutput(false);
$whoops->pushHandler($handler);

$page = (string) $whoops->handleException(new RuntimeException('xWhoops library check'));

foreach (['xWhoops library check', 'SELECT 1'] as $text) {
    if (strpos($page, $text) === false) {
        fwrite(STDERR, "The error page does not contain: $text" . PHP_EOL);
        exit(1);
    }
}

echo 'PHP ' . PHP_VERSION . ': the error page works' . PHP_EOL;
