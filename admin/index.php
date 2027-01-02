<?php declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

use Xmf\Module\Admin;
use Xmf\Request;

/**
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @author    Richard Griffith <richard@geekwright.com>
 */
require __DIR__ . '/admin_header.php';
require_once __DIR__ . '/../include/whoops.php';

$moduleAdmin = Admin::getInstance();

$active = defined('XOOPS_ERROR_SCREEN_STATUS') && 'active' === constant('XOOPS_ERROR_SCREEN_STATUS')
    && defined('XOOPS_ERROR_SCREEN_OWNER') && in_array(constant('XOOPS_ERROR_SCREEN_OWNER'), ['xwhoops', 'whoops'], true);

// example - bounces around and into an error, so that the page of Whoops appears
$op = Request::getString('do');
if ('example' === $op) {
    if (! $active) {
        redirect_header('index.php', 3, _MA_XWHOOPS_EXAMPLE_INACTIVE);
        exit;
    }
    require_once __DIR__ . '/ExampleClass.php';
    number1();
}

function number1(): void
{
    number3('test message');
}

function number2(ExampleClass $ec): void
{
    // Not assigned: flawedMethod() returns void and never returns at all -- it throws,
    // which is the entire point of this call chain.
    $ec->flawedMethod();
}

function number3(string $msg): void
{
    number2(new ExampleClass($msg));
}

$moduleWorkspace->navigation($moduleAdmin, 'index.php');

$esc = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$owner = defined('XOOPS_ERROR_SCREEN_OWNER') ? (string) constant('XOOPS_ERROR_SCREEN_OWNER') : 'core';
$pinned = defined('XOOPS_ERROR_SCREEN_SOURCE') && 'config' === constant('XOOPS_ERROR_SCREEN_SOURCE');
if ('core' === $owner && ! $pinned && function_exists('xoops_getRecordedErrorScreenOwner')) {
    // Without debug.php, XOOPS says "core", although a module is recorded
    $recorded = xoops_getRecordedErrorScreenOwner();
    $owner = '' === $recorded ? $owner : $recorded;
}

$steps = [
    'library' => xwhoops_load_library(),
    'owner' => in_array($owner, ['xwhoops', 'whoops'], true),
    'permission' => xwhoops_user_can_use(),
    'config' => function_exists('xoops_getDebugConfig') && [] !== xoops_getDebugConfig(),
];

echo '<style>
.xwhoops-setup{padding:.8em 1em;margin:1em 0;border:1px solid var(--border-color,#ccc);border-inline-start:4px solid #d68910;border-radius:4px}
.xwhoops-setup.xwhoops-active{border-inline-start-color:#2e8b57}
.xwhoops-setup p{margin:.3em 0}
.xwhoops-setup li{margin:.6em 0}
</style><div class="xwhoops-setup' . ($active ? ' xwhoops-active' : '') . '">';
if ($active) {
    echo '<p><strong>' . $esc(_MA_XWHOOPS_ACTIVE) . '</strong></p><p><a href="index.php?do=example">' . $esc(_MA_XWHOOPS_EXAMPLE_SHOW) . '</a></p>';
} else {
    $message = defined('XOOPS_ERROR_SCREEN_MESSAGE') ? (string) constant('XOOPS_ERROR_SCREEN_MESSAGE') : '';
    echo in_array(false, $steps, true)
        ? '<p><strong>' . $esc(_MA_XWHOOPS_TODO) . '</strong></p>'
        : '<p><strong>' . $esc(_MA_XWHOOPS_INACTIVE) . '</strong> ' . $esc($message) . '</p>';
    echo '<ol>';
    foreach ($steps as $step => $done) {
        $name = '_MA_XWHOOPS_STEP_' . strtoupper($step);
        echo '<li><strong>' . $esc($done ? _MA_XWHOOPS_DONE : _MA_XWHOOPS_OPEN) . ':</strong> ' . $esc((string) constant($name));
        if (! $done) {
            $fix = (string) constant($name . '_FIX');
            $value = ['owner' => $owner, 'config' => constant('XOOPS_VAR_PATH') . '/data'][$step] ?? null;
            echo '<p>' . $esc(null === $value ? $fix : sprintf($fix, $value)) . '</p>';
        }
        echo '</li>';
    }
    echo '</ol>';
}
echo '</div>';

$moduleAdmin->displayIndex();

require __DIR__ . '/admin_footer.php';
