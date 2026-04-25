<?php

declare(strict_types=1);

$entry = __DIR__ . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysql-mcp-server-mcp-php.php';

if (!is_file($entry)) {
    fwrite(STDERR, "Entry file not found: {$entry}" . PHP_EOL);
    exit(1);
}

$cmd = 'php ' . escapeshellarg($entry);

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$process = proc_open($cmd, $descriptors, $pipes, __DIR__);

if (!is_resource($process)) {
    fwrite(STDERR, "Failed to start process: {$cmd}" . PHP_EOL);
    exit(1);
}

stream_set_blocking($pipes[1], true);
stream_set_blocking($pipes[2], false);

function send(array $payload, array $pipes): void
{
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($json === false) {
        throw new RuntimeException('Failed to encode JSON');
    }

    $written = fwrite($pipes[0], $json . "\n");

    if ($written === false) {
        $stderr = stream_get_contents($pipes[2]);
        fwrite(STDERR, "Failed to write to MCP server." . PHP_EOL);
        fwrite(STDERR, "stderr: " . $stderr . PHP_EOL);
        exit(1);
    }

    fflush($pipes[0]);

    $response = fgets($pipes[1]);

    if ($response === false) {
        $stderr = stream_get_contents($pipes[2]);
        fwrite(STDERR, "No response from MCP server." . PHP_EOL);
        fwrite(STDERR, "stderr: " . $stderr . PHP_EOL);
        exit(1);
    }

    echo $response;
}

send([
    'jsonrpc' => '2.0',
    'id' => 1,
    'method' => 'initialize',
    'params' => [
        'protocolVersion' => '2025-06-18',
        'capabilities' => ['tools' => []],
        'clientInfo' => ['name' => 'manual-test', 'version' => '1.0.0'],
    ],
], $pipes);

fwrite($pipes[0], json_encode([
    'jsonrpc' => '2.0',
    'method' => 'notifications/initialized',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
fflush($pipes[0]);

send([
    'jsonrpc' => '2.0',
    'id' => 2,
    'method' => 'tools/list',
], $pipes);

send([
    'jsonrpc' => '2.0',
    'id' => 3,
    'method' => 'tools/call',
    'params' => [
        'name' => 'mysql_execute',
        'arguments' => [
            'sql' => 'SELECT 1 AS ok',
            'params' => [],
        ],
    ],
], $pipes);

fclose($pipes[0]);

$stderr = stream_get_contents($pipes[2]);

if ($stderr !== false && trim($stderr) !== '') {
    fwrite(STDERR, $stderr . PHP_EOL);
}

fclose($pipes[1]);
fclose($pipes[2]);

proc_terminate($process);
