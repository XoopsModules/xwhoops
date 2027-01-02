<?php declare(strict_types=1);
/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @author    Richard Griffith <richard@geekwright.com>
 */
define('_MA_XWHOOPS_PERMISSION_FORM', 'xWhoops Usage Permissions');
define('_MA_XWHOOPS_PERMISSION_GROUPS', 'Select groups that may use xWhoops');
define('_MA_XWHOOPS_FORM_SUBMIT', 'Save');
define('_MA_XWHOOPS_FORM_PROCESSED', 'Permissions updated.');

// Check list on the start page
define('_MA_XWHOOPS_ACTIVE', 'Whoops is active. Errors are shown on its page, for you only.');
define('_MA_XWHOOPS_EXAMPLE_SHOW', 'Show an example');
define('_MA_XWHOOPS_EXAMPLE_INACTIVE', 'Whoops is not active yet. The start page shows what is still to do.');
define('_MA_XWHOOPS_TODO', 'Whoops is not active yet. What is still to do:');
define('_MA_XWHOOPS_INACTIVE', 'Everything is set up, but Whoops is not active. XOOPS says:');
define('_MA_XWHOOPS_DONE', 'Done');
define('_MA_XWHOOPS_OPEN', 'To do');
define('_MA_XWHOOPS_STEP_LIBRARY', 'The Whoops library is there');
define('_MA_XWHOOPS_STEP_LIBRARY_FIX', 'Copy the release package of xWhoops to your site again, it contains the library. For a git checkout, run "composer install --no-dev" in modules/xwhoops.');
define('_MA_XWHOOPS_STEP_OWNER', 'This module is responsible for the error page');
define('_MA_XWHOOPS_STEP_OWNER_FIX', 'At the moment it is "%s". Deactivate that module and update this one, or name xwhoops in debug.php under error_screen.');
define('_MA_XWHOOPS_STEP_PERMISSION', 'You have the permission to see it');
define('_MA_XWHOOPS_STEP_PERMISSION_FIX', 'Select your group under Permissions.');
define('_MA_XWHOOPS_STEP_CONFIG', 'Debugging is switched on in debug.php');
define('_MA_XWHOOPS_STEP_CONFIG_FIX', 'In the folder %s, copy debug.dist.php to debug.php. It must contain the line \'enabled\' => true. This works only on the server, because the error page shows code and settings. Delete debug.php before the site goes live.');
