<?php

declare(strict_types=1);

/** Minimal stand-in for the logger of XOOPS: it passes each query on to the registered loggers. */
if (! class_exists('\XoopsLogger', false)) {
    class XoopsLogger
    {
        /** @var list<array<string, mixed>> */
        public array $queries = [];

        /** @var list<object> */
        private array $loggers = [];

        public static function getInstance(): self
        {
            static $instance = null;

            return $instance ??= new self();
        }

        public function addLogger(object $logger): void
        {
            $this->loggers[] = $logger;
        }

        public function tell(string $sql): void
        {
            foreach ($this->loggers as $logger) {
                $logger->log('debug', $sql, ['channel' => 'Queries', 'sql' => $sql, 'query_time' => 0.001]);
            }
        }
    }
}
