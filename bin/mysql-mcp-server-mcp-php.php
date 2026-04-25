#!/usr/bin/env php
<?php

declare(strict_types=1);

use Mcp\Server;
use Mcp\Server\Transport\StdioTransport;
use MysqlMcpServer\MysqlTools;

require __DIR__ . '/../vendor/autoload.php';

try {
    $tools = new MysqlTools();

    $server = Server::builder()
        ->setServerInfo('mysql-mcp-server-php', '1.0.0')
        ->addTool([$tools, 'mysqlExecute'], 'mysql_execute')
        ->build();

    $transport = new StdioTransport();

    $server->run($transport);
} catch (Throwable $e) {
    fwrite(\STDERR, 'Fatal error: ' . $e->getMessage() . \PHP_EOL);
    exit(1);
}
