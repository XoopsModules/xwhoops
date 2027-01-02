<?php declare(strict_types=1);

namespace XoopsModules\Xwhoops;

use Whoops\Exception\Frame;
use Whoops\Handler\PrettyPageHandler;

/**
 * What XOOPS adds to the page of Whoops: the database queries of the request.
 * And what it takes away: the values of passwords, keys and cookies.
 *
 * XoopsLogger passes each query on to log(), also while the debug mode of XOOPS is off and
 * it keeps no list itself.
 *
 * @copyright 2000-2027 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class ErrorPage
{
    /** More queries than this are counted, but only the newest are shown */
    public const SHOWN = 200;

    /** Names of parameters, form fields, session and server entries whose value nobody needs to find a fault */
    private const SECRET = '/(?<!com)pass(?:w|_|$|phrase)|pwd|secret|salt|token|(?:api|private|license|encryption)_?key|credential|remember|autologin|sess(?:ion)?_?(?:id|data)$|^(?:http_|set-)?cookie$|authorization|_pw$/i';

    /** Shown in place of a text that could not be searched for secrets */
    private const UNCHECKED = '(not shown)';

    private int $count = 0;

    /** @var list<array{sql: string, ms: float|null, error: string}> */
    private array $queries = [];

    public static function isSecret(string $name): bool
    {
        return 1 === preg_match(self::SECRET, $name) || $name === session_name();
    }

    /** Hide the values that an INSERT or REPLACE writes to a column such as pass or sess_id. */
    private static function maskInsert(string $sql): string
    {
        if (1 !== preg_match('/^\s*+(?:INSERT|REPLACE)\b[^(]*+\(([^()]*+)\)\s*+VALUES?\s*+/i', $sql, $head)) {
            return $sql;
        }
        $secret = [];
        foreach (explode(',', $head[1]) as $i => $name) {
            if (self::isSecret(trim($name, " \t\r\n`\""))) {
                $secret[$i] = true;
            }
        }
        if ([] === $secret) {
            return $sql;
        }

        $values = substr($sql, strlen($head[0]));
        preg_match_all('/\'(?:[^\'\\\\]++|\\\\.|\'\')*+\'|"(?:[^"\\\\]++|\\\\.|"")*+"|[(),]|[^\'"(),]++/s', $values, $parts);
        if (implode('', $parts[0]) !== $values) {
            return self::UNCHECKED;
        }
        $depth = $column = $read = 0;
        $hidden = false;
        $masked = $head[0];
        foreach ($parts[0] as $part) {
            if (0 === $depth && 1 === preg_match('/\S/', $part) && ! in_array($part, ['(', ','], true)) {
                // What follows the values, such as ON DUPLICATE KEY UPDATE
                return $masked . substr($values, $read);
            }
            $read += strlen($part);
            $depth += ['(' => 1, ')' => -1][$part] ?? 0;
            if (('(' === $part && 1 === $depth) || (')' === $part && 0 === $depth)) {
                $column = 0;
                $hidden = false;
            } elseif (',' === $part && 1 === $depth) {
                ++$column;
                $hidden = false;
            } elseif ($depth > 0 && isset($secret[$column]) && ($hidden || '' !== trim($part))) {
                $part = $hidden ? '' : substr($part, 0, strspn($part, " \t\r\n")) . "'***'";
                $hidden = true;
            }
            $masked .= $part;
        }

        return $masked;
    }

    /** Hide the text that is compared with, or written to, a column such as pass or sess_id. */
    public static function maskQuery(string $sql): string
    {
        return preg_replace_callback(
            '/((?<!\w)(\w++)`?\s*+(?:=|<>|!=|\blike\b)\s*+)(\'(?:[^\'\\\\]++|\\\\.|\'\')*+\'|"(?:[^"\\\\]++|\\\\.|"")*+")/is',
            static fn (array $match): string => self::isSecret($match[2]) ? $match[1] . "'***'" : $match[0],
            self::maskInsert($sql)
        ) ?? self::UNCHECKED;
    }

    /** Hide the password of user:password@host and the value of parameters such as token in an address. */
    public static function maskAddress(string $address): string
    {
        return preg_replace_callback(
            '/((?:^|[?&])([^?&=\s]++)=)[^&#\s]++/',
            static fn (array $match): string => self::isSecret(urldecode($match[2])) ? $match[1] . '***' : $match[0],
            preg_replace('#(://[^\s/:@]*+:)[^\s/@]++(?=@)#', '${1}***', $address) ?? self::UNCHECKED
        ) ?? self::UNCHECKED;
    }

    /** Hide secrets in a value, also in lists within lists. Whoops shows no contents of objects. */
    public static function mask(mixed $value, int $depth = 0): mixed
    {
        if (is_string($value)) {
            return self::maskAddress(self::maskQuery($value));
        }
        if (! is_array($value)) {
            return $value;
        }
        if ($depth > 5) {
            return '(more)';
        }
        $masked = [];
        foreach ($value as $name => $entry) {
            $masked[$name] = self::isSecret((string) $name) ? '***' : self::mask($entry, $depth + 1);
        }

        return $masked;
    }

    /** A message can repeat a query or an address. Whoops copies the messages into the call stack, so this comes first. */
    public static function hideMessages(?\Throwable $error): void
    {
        for (; $error instanceof \Throwable; $error = $error->getPrevious()) {
            $message = self::mask($error->getMessage());
            if ($message !== $error->getMessage()) {
                (new \ReflectionProperty($error instanceof \Exception ? \Exception::class : \Error::class, 'message'))->setValue($error, $message);
            }
        }
    }

    /**
     * Hide secrets just before the page is made, because forms and the session are complete only then.
     *
     * @param iterable<Frame> $frames
     */
    public static function hide(PrettyPageHandler $page, iterable $frames): void
    {
        foreach (['_GET' => $_GET, '_POST' => $_POST, '_COOKIE' => $_COOKIE, '_SESSION' => $_SESSION ?? [], '_SERVER' => $_SERVER, '_ENV' => $_ENV] as $name => $values) {
            foreach ($values as $key => $value) {
                // Whoops can only hide a whole entry, so an address with a secret in it is hidden, too
                if ('_COOKIE' === $name || self::isSecret((string) $key) || self::mask($value) !== $value) {
                    $page->hideSuperglobalKey($name, $key);
                }
            }
        }

        // Whoops can hide no arguments, so the values are replaced in its copy of the call stack
        $replace = \Closure::bind(static function (Frame $frame, array $arguments): void {
            $frame->frame['args'] = $arguments;
        }, null, Frame::class);
        foreach ($frames as $frame) {
            $arguments = self::maskArguments((string) $frame->getClass(), (string) $frame->getFunction(), $frame->getArgs());
            if ($arguments !== $frame->getArgs()) {
                $replace($frame, $arguments);
            }
        }
    }

    /**
     * @param array<array-key, mixed> $arguments
     *
     * @return array<array-key, mixed>
     */
    public static function maskArguments(string $class, string $function, array $arguments): array
    {
        if ([] === $arguments) {
            return [];
        }

        try {
            $names = [];
            foreach ('' === $class ? (new \ReflectionFunction($function))->getParameters() : (new \ReflectionMethod($class, $function))->getParameters() as $i => $parameter) {
                $names[$i] = $parameter->getName();
            }
        } catch (\ReflectionException) {
            // include and closures have no names to look at
            $names = [];
        }
        foreach ($arguments as $i => $value) {
            $arguments[$i] = self::isSecret((string) ($names[$i] ?? $i)) ? '***' : self::mask($value);
        }

        return $arguments;
    }

    /** @param iterable<mixed> $earlier the queries that XoopsLogger has kept so far */
    public function __construct(iterable $earlier = [])
    {
        foreach ($earlier as $query) {
            if (is_array($query)) {
                $this->add($query);
            }
        }
    }

    /**
     * Called by XoopsLogger.
     *
     * @param array<string, mixed> $context
     */
    public function log(mixed $level, mixed $message, array $context = []): void
    {
        if ('Queries' === ($context['channel'] ?? '')) {
            $this->add($context);
        }
    }

    /** @return array<array-key, string> number, time and error => query, as plain text; Whoops escapes it */
    public function table(): array
    {
        $table = [];
        $first = $this->count - count($this->queries);
        if ($first > 0) {
            $table['Shown'] = 'the newest ' . count($this->queries) . ' of ' . $this->count;
        }
        foreach ($this->queries as $i => $query) {
            $name = ($first + $i + 1) . (null === $query['ms'] ? '' : ' - ' . number_format($query['ms'], 2) . ' ms') . ('' === $query['error'] ? '' : ' - Error');
            $table[$name] = $query['sql'] . ('' === $query['error'] ? '' : ' -- ' . $query['error']);
        }

        return $table;
    }

    /** @param array<array-key, mixed> $query */
    private function add(array $query): void
    {
        $text = static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $sql = $text($query['sql'] ?? '');
        $masked = self::maskQuery($sql);
        $error = self::maskQuery(trim($text($query['errno'] ?? '') . ' ' . $text($query['error'] ?? '')));
        if ($masked !== $sql) {
            // The database quotes a part of the query or a value in its message
            $error = preg_replace("/(\\b(?:near|entry|value:?)) '.*?'(?= at line| for |\$)/s", "\$1 '***'", $error) ?? self::UNCHECKED;
        }
        ++$this->count;
        $this->queries[] = [
            'sql' => $masked,
            'ms' => is_numeric($query['query_time'] ?? null) ? 1000 * (float) $query['query_time'] : null,
            'error' => $error,
        ];
        if (count($this->queries) > self::SHOWN) {
            array_shift($this->queries);
        }
    }
}
