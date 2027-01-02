<?php

declare(strict_types=1);

namespace XoopsModules\Xwhoops\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;
use XoopsModules\Xwhoops\ErrorPage;

final class ErrorPageTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 2) . '/class/ErrorPage.php';
    }

    public function testTheRealPageShowsQueriesAndHidesSecrets(): void
    {
        // The page shows lines of this file, so no line may contain a whole value
        $secret = strrev('TERCES');
        $ignored = ini_set('zend.exception_ignore_args', '0');
        $_COOKIE = ['my_site' => 'cookie' . $secret];
        $_POST = ['pass' => 'form' . $secret, 'uname' => 'formNORMAL'];
        $_SERVER['HTTP_AUTHORIZATION'] = 'server' . $secret;
        $_SERVER['REQUEST_URI'] = '/user.php?op=x&token=address' . $secret;
        $_GET = ['user' => ['pass' => 'nested' . $secret]];
        $queries = new ErrorPage();
        $queries->log('debug', '', ['channel' => 'Queries', 'sql' => "UPDATE u SET pass='query{$secret}' WHERE uname='<b>queryNORMAL'", 'query_time' => 0.00123]);

        $page = new PrettyPageHandler();
        $page->handleUnconditionally(true);
        $page->addDataTableCallback('Database queries', $queries->table(...));
        $whoops = new Run();
        $whoops->allowQuit(false);
        $whoops->writeToOutput(false);
        $whoops->pushHandler($page);
        $whoops->pushHandler(static function (\Throwable $error, \Whoops\Inspector\InspectorInterface $inspector) use ($page): void {
            ErrorPage::hide($page, $inspector->getFrames());
        });

        $html = $whoops->handleException($this->failingLogin('argument' . $secret, 'argument' . 'NORMAL'));
        $_COOKIE = $_POST = $_GET = [];
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REQUEST_URI']);
        ini_set('zend.exception_ignore_args', (string) $ignored);

        self::assertStringContainsString('Database queries', $html);
        self::assertStringContainsString('1.23 ms', $html);
        foreach (['formNORMAL', 'queryNORMAL', 'argumentNORMAL'] as $value) {
            self::assertStringContainsString($value, $html);
        }
        self::assertStringNotContainsString($secret, $html);
        self::assertStringNotContainsString('<b>queryNORMAL', $html);
    }

    public function testArgumentsWithoutNamesStayAsTheyAre(): void
    {
        self::assertSame(['a'], ErrorPage::maskArguments('', 'no_such_function', ['a']));
        self::assertSame(['***', 4], ErrorPage::maskArguments('', 'password_hash', ['a', 4]));
        self::assertSame([], ErrorPage::maskArguments('', '', []));
    }

    public function testSecretsInListsAndAddressesAreHidden(): void
    {
        self::assertSame(
            [['db' => ['pass' => '***', 'host' => 'localhost'], 'list' => [1, null]], '/a.php?id=3&XOOPS_TOKEN_REQUEST=***#x', 'a = b'],
            ErrorPage::maskArguments('', 'no_such_function', [['db' => ['pass' => 'x', 'host' => 'localhost'], 'list' => [1, null]], '/a.php?id=3&XOOPS_TOKEN_REQUEST=abc#x', 'a = b'])
        );
        $endless = [];
        $endless['again'] = &$endless;
        self::assertIsArray(ErrorPage::mask($endless));
    }

    public function testLongTextsAreShownComplete(): void
    {
        foreach ([str_repeat('a', 300000), str_repeat("it\\'s ", 50000), str_repeat('<a href="x.php?a=1&b=2">t</a>', 10000)] as $body) {
            $query = "UPDATE t SET body='" . $body . "', pass='%s' WHERE id=1";
            self::assertTrue(str_replace('%s', '***', $query) === ErrorPage::maskQuery(str_replace('%s', 'secret', $query)));
            self::assertTrue($body === ErrorPage::maskQuery($body));
            self::assertTrue($body === ErrorPage::maskAddress($body));
        }
    }

    public function testSecretsInInsertsAreHidden(): void
    {
        self::assertSame(
            "INSERT INTO `u` (uname, `pass`, email) VALUES ('a,(b', '***', 'x@y.z'), ('it''s', '***', NOW()) ON DUPLICATE KEY UPDATE pass=VALUES(pass), uname='c'",
            ErrorPage::maskQuery("INSERT INTO `u` (uname, `pass`, email) VALUES ('a,(b', 'x\\'),(y', 'x@y.z'), ('it''s', CONCAT('p', 'q'), NOW()) ON DUPLICATE KEY UPDATE pass=VALUES(pass), uname='c'")
        );
        self::assertSame("INSERT INTO s (sess_id, sess_data) VALUES ('***', '***')", ErrorPage::maskQuery("INSERT INTO s (sess_id, sess_data) VALUES ('abc', 'token|s:3')"));
        foreach (["INSERT INTO t (a, b) VALUES ('pass', 1)", 'INSERT INTO t SELECT a FROM b', "REPLACE INTO t VALUES ('a')"] as $query) {
            self::assertSame($query, ErrorPage::maskQuery($query));
        }
        self::assertStringNotContainsString('open', ErrorPage::maskQuery("INSERT INTO u (pass) VALUES ('open"));
        $long = str_repeat('x', 300000);
        self::assertTrue("INSERT INTO t (body, pass) VALUES ('" . $long . "', '***')" === ErrorPage::maskQuery("INSERT INTO t (body, pass) VALUES ('" . $long . "', 'a')"));
    }

    public function testThePasswordInAnAddressIsHidden(): void
    {
        self::assertStringNotContainsString('geheim', ErrorPage::maskAddress('mysql://root:geheim@localhost:3306/db'));
        self::assertSame('http://localhost:80/a@b', ErrorPage::maskAddress('http://localhost:80/a@b'));
    }

    public function testErrorsDoNotRepeatASecret(): void
    {
        $page = new ErrorPage();
        $page->log('error', '', ['channel' => 'Queries', 'sql' => "SELECT * FROM u WHRE pass='geheim'", 'errno' => 1064, 'error' => "You have an error near 'pass='geheim'' at line 1"]);
        $page->log('error', '', ['channel' => 'Queries', 'sql' => "SELECT 1 FRM 'sichtbar'", 'errno' => 1064, 'error' => "You have an error near 'sichtbar' at line 1"]);
        $text = implode("\n", $page->table());
        self::assertStringNotContainsString('geheim', $text);
        self::assertStringContainsString("near '***' at line 1", $text);
        self::assertStringContainsString("near 'sichtbar' at line 1", $text);
    }

    public function testManyQueriesDoNotFillTheMemory(): void
    {
        $queries = new ErrorPage([['sql' => 'SELECT 0', 'query_time' => null], 'broken']);
        for ($i = 1; $i < ErrorPage::SHOWN + 50; ++$i) {
            $queries->log('debug', '', ['channel' => 'Queries', 'sql' => 'SELECT ' . $i]);
        }
        $queries->log('error', '', ['channel' => 'Queries', 'sql' => 'SELCT', 'errno' => 1064, 'error' => 'You have an error']);
        $queries->log('debug', '', ['channel' => 'Blocks', 'name' => 'x']);
        $table = $queries->table();
        self::assertSame('the newest 200 of 251', $table['Shown']);
        self::assertCount(ErrorPage::SHOWN + 1, $table);
        self::assertSame('SELCT -- 1064 You have an error', $table['251 - Error']);
        self::assertSame('SELECT 51', $table['52']);
    }

    #[DataProvider('names')]
    public function testSecretsAreKnownByTheirName(string $name, bool $secret): void
    {
        self::assertSame($secret, ErrorPage::isSecret($name));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function names(): iterable
    {
        foreach (['pass', 'vpass', 'XOOPS_DB_PASS', 'passwd', 'user_passwd', 'XOOPS_TOKEN_REQUEST', 'api_key', 'remember_me', 'PHPSESSID', 'HTTP_COOKIE', 'PHP_AUTH_PW', 'HTTP_AUTHORIZATION'] as $name) {
            yield $name => [$name, true];
        }
        foreach (['uname', 'passenger', 'compass_direction', 'keywords', 'session', 'op'] as $name) {
            yield $name => [$name, false];
        }
    }

    public function testEachStepHasItsTexts(): void
    {
        $root = dirname(__DIR__, 2);
        $language = (string) file_get_contents($root . '/language/english/admin.php');
        preg_match_all('/_MA_XWHOOPS_[A-Z_]+[A-Z]/', (string) file_get_contents($root . '/admin/index.php'), $used);
        $names = array_diff(array_unique($used[0]), ['_MA_XWHOOPS_STEP']);
        foreach (['LIBRARY', 'OWNER', 'PERMISSION', 'CONFIG'] as $step) {
            array_push($names, '_MA_XWHOOPS_STEP_' . $step, '_MA_XWHOOPS_STEP_' . $step . '_FIX');
        }
        self::assertGreaterThan(12, count($names));
        foreach ($names as $name) {
            self::assertStringContainsString("'" . $name . "'", $language);
        }
    }

    private function failingLogin(string $password, string $user): \RuntimeException
    {
        return new \RuntimeException('' === $password ? 'No password' : 'The login failed for ' . $user);
    }
}
