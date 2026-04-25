<?php

declare(strict_types=1);

namespace MysqlMcpServer;

use Mcp\Capability\Attribute\McpTool;
use PDO;
use Throwable;

final class MysqlTools
{
    private Config $config;
    private PDO $pdo;

    public function __construct()
    {
        $this->config = Config::load();
        $this->pdo = MysqlConnection::create($this->config);
    }

    /**
     * Execute a MySQL SQL command.
     *
     * @param string $sql SQL command to execute. Use ? placeholders for parameters.
     * @param array<int, mixed> $params Optional positional parameters, for example [1, "name"].
     * @param string $mode Execution mode: auto, query, or exec. Default is auto.
     *
     * @return string JSON encoded execution result.
     */
    #[McpTool(name: 'mysql_execute')]
    public function mysqlExecute(
        string $sql,
        array $params = [],
        string $mode = 'auto',
    ): string {
        $sql = trim($sql);

        if ($sql === '') {
            return ResultFormatter::json([
                'error' => 'sql is required',
            ]);
        }

        if (!\in_array($mode, ['auto', 'query', 'exec'], true)) {
            return ResultFormatter::json([
                'error' => 'mode must be one of: auto, query, exec',
            ]);
        }

        $command = SqlUtil::command($sql);
        $isWrite = SqlUtil::isWriteOrDangerousCommand($sql);

        if (!$this->config->allowWrite && $isWrite) {
            return ResultFormatter::json([
                'rejected' => true,
                'reason' => 'Write or dangerous SQL command rejected. Set ALLOW_WRITE=true to allow it.',
                'command' => $command,
                'sql' => $sql,
            ]);
        }

        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute(array_values($params));

            $shouldQuery = match ($mode) {
                'query' => true,
                'exec' => false,
                default => SqlUtil::isQueryCommand($sql),
            };

            $result = $shouldQuery
                ? ResultFormatter::queryResult($statement)
                : ResultFormatter::execResult($statement);

            return ResultFormatter::json([
                'command' => $command,
                'sql' => $sql,
                'params' => array_values($params),
                'result' => $result,
            ]);
        } catch (Throwable $e) {
            return ResultFormatter::json([
                'error' => $e->getMessage(),
                'sql' => $sql,
                'params' => array_values($params),
            ]);
        }
    }
}
