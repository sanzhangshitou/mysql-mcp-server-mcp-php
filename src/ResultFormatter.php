<?php

declare(strict_types=1);

namespace MysqlMcpServer;

use PDOStatement;

final class ResultFormatter
{
    public static function queryResult(PDOStatement $statement): array
    {
        $rows = $statement->fetchAll();

        return [
            'type' => 'rows',
            'count' => \count($rows),
            'columns' => self::columns($statement),
            'rows' => $rows,
        ];
    }

    public static function execResult(PDOStatement $statement): array
    {
        return [
            'type' => 'result',
            'rowCount' => $statement->rowCount(),
        ];
    }

    public static function json(mixed $value): string
    {
        return json_encode(
            $value,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
        ) ?: '{"error":"json encode failed"}';
    }

    private static function columns(PDOStatement $statement): array
    {
        $columns = [];

        for ($i = 0; $i < $statement->columnCount(); $i++) {
            $meta = $statement->getColumnMeta($i);

            $columns[] = [
                'name' => $meta['name'] ?? null,
                'table' => $meta['table'] ?? null,
                'nativeType' => $meta['native_type'] ?? null,
                'pdoType' => $meta['pdo_type'] ?? null,
            ];
        }

        return $columns;
    }
}
