<?php

declare(strict_types=1);

namespace MysqlMcpServer;

use PDO;

final class MysqlConnection
{
    public static function create(Config $config): PDO
    {
        $dsn = \sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config->mysqlHost,
            $config->mysqlPort,
            $config->mysqlDatabase,
        );

        return new PDO(
            $dsn,
            $config->mysqlUser,
            $config->mysqlPassword,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_STRINGIFY_FETCHES => false,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => $config->multipleStatements,
                PDO::ATTR_TIMEOUT => $config->queryTimeoutSeconds,
            ],
        );
    }
}
