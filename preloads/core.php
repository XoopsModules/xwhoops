<?php declare(strict_types=1);

//namespace XoopsModules\Xwhoops;

use Xmf\Module\Helper\Permission;
use Whoops\Run;
use Whoops\Handler\PrettyPageHandler;

/**
 * @copyright 2019-2021 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @author    Richard Griffith <richard@geekwright.com>
 */
class XwhoopsCorePreload extends \XoopsPreloadItem
{
    private const AUTOLOADER_PATH = '/vendor/autoload.php';
    private const PERMISSION_NAME = 'use_xwhoops';
    private const PERMISSION_ITEM_ID = 0;

    /**
     * eventCoreIncludeCommonAuthSuccess
     */
    public static function eventCoreIncludeCommonAuthSuccess(): void
    {
        if (self::initializeAutoloader()) {
            self::initializeWhoops();
        }
    }

    /**
     * Without the library the site works as usual, the admin page of the module shows a warning
     *
     * @return bool false if the library is missing or not complete
     */
    private static function initializeAutoloader(): bool
    {
        $autoloader = \dirname(__DIR__) . self::AUTOLOADER_PATH;

        if (!\file_exists($autoloader)) {
            return false;
        }

        require_once $autoloader;

        // the folder can exist without the library, if an installation was not completed
        return \class_exists(Run::class);
    }

    /**
     * @return void
     */
    private static function initializeWhoops(): void
    {
        $permissionHelper = new Permission('xwhoops');
        if ($permissionHelper->checkPermission(self::PERMISSION_NAME, self::PERMISSION_ITEM_ID, false)) {
            self::registerWhoops();
        }
    }

    /**
     * @return void
     */
    private static function registerWhoops(): void
    {
        $whoops = new Run();
        $handler = new PrettyPageHandler();

        $whoops->pushHandler($handler);
        $whoops->register();

        $handler->addDataTableCallback(
            \_LOGGER_QUERIES,
            static function () {
                return self::getLoggerQueries();
            }
        );
    }

    /**
     * @return array|string[]
     */
    private static function getLoggerQueries(): array
    {
        $logger = \XoopsLogger::getInstance();

        if (false === $logger->renderingEnabled) {
            return ['XoopsLogger' => 'off'];
        }

        $queries = [];
        $count = 1;

        foreach ($logger->queries as $key => $query) {
            $queries[$count] = self::formatQuery($query, $count);
            $count++;
        }

        return $queries;
    }

    /**
     * @param array $query
     * @param int   $count
     *
     * @return string
     */
    private static function formatQuery(array $query, int $count): string
    {
        $error = (null === $query['errno'] ? '' : $query['errno'] . ' ') . ($query['error'] ?? '');
        $queryTime = isset($query['query_time']) ? \sprintf('%0.6f', $query['query_time']) : '';
        $queryKey = $count . ' - ' . ($queryTime ?: 'No Time');

        if (null !== $query['errno']) {
            $queryKey .= ' - Error';
        }

        return $queryKey . ': ' . \htmlentities($query['sql'], \ENT_QUOTES | \ENT_HTML5) . ' ' . $error;
    }
}
