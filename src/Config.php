<?php

declare(strict_types=1);

namespace MysqlMcpServer;

use Dotenv\Dotenv;
use RuntimeException;

final readonly class Config
{
    public function __construct(
        public string $mysqlHost,
        public int $mysqlPort,
        public string $mysqlUser,
        public string $mysqlPassword,
        public string $mysqlDatabase,
        public bool $allowWrite,
        public bool $multipleStatements,
        public int $queryTimeoutSeconds,
    ) {
    }

    public static function load(): self
    {
        $projectRoot = \dirname(__DIR__);

        if (is_file($projectRoot . '/.env')) {
            Dotenv::createImmutable($projectRoot)->safeLoad();
        }

        $user = self::env('MYSQL_USER');
        $password = self::env('MYSQL_PASSWORD');
        $database = self::env('MYSQL_DATABASE');

        if ($user === '' || $password === '' || $database === '') {
            throw new RuntimeException(
                'Missing required env: MYSQL_USER, MYSQL_PASSWORD, MYSQL_DATABASE',
            );
        }

        return new self(
            mysqlHost: self::env('MYSQL_HOST', '127.0.0.1'),
            mysqlPort: self::envInt('MYSQL_PORT', 3306),
            mysqlUser: $user,
            mysqlPassword: $password,
            mysqlDatabase: $database,
            allowWrite: self::envBool('ALLOW_WRITE', false),
            multipleStatements: self::envBool('MYSQL_MULTIPLE_STATEMENTS', false),
            queryTimeoutSeconds: self::envInt('MYSQL_QUERY_TIMEOUT_SECONDS', 30),
        );
    }

    private static function env(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return (string) $value;
    }

    private static function envInt(string $key, int $default): int
    {
        $value = self::env($key);

        if ($value === '') {
            return $default;
        }

        if (!is_numeric($value)) {
            throw new RuntimeException($key . ' must be an integer.');
        }

        return (int) $value;
    }

    private static function envBool(string $key, bool $default): bool
    {
        $value = strtolower(self::env($key));

        if ($value === '') {
            return $default;
        }

        return \in_array($value, ['1', 'true', 'yes', 'y', 'on'], true);
    }
}
