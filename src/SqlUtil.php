<?php

declare(strict_types=1);

namespace MysqlMcpServer;

final class SqlUtil
{
    public static function normalize(string $sql): string
    {
        $value = trim($sql);

        while (str_starts_with($value, '/*')) {
            $end = strpos($value, '*/');

            if ($end === false) {
                break;
            }

            $value = trim(substr($value, $end + 2));
        }

        while (str_starts_with($value, '--')) {
            $end = strpos($value, "\n");

            if ($end === false) {
                return '';
            }

            $value = trim(substr($value, $end + 1));
        }

        return $value;
    }

    public static function command(string $sql): string
    {
        $normalized = strtolower(self::normalize($sql));

        if (preg_match('/^([a-z]+)/', $normalized, $matches) !== 1) {
            return '';
        }

        return $matches[1];
    }

    public static function isQueryCommand(string $sql): bool
    {
        return \in_array(
            self::command($sql),
            ['select', 'show', 'describe', 'desc', 'explain', 'with'],
            true,
        );
    }

    public static function isWriteOrDangerousCommand(string $sql): bool
    {
        return \in_array(
            self::command($sql),
            [
                'insert',
                'update',
                'delete',
                'replace',
                'create',
                'alter',
                'drop',
                'truncate',
                'grant',
                'revoke',
                'call',
                'set',
                'load',
                'rename',
                'lock',
                'unlock',
                'start',
                'begin',
                'commit',
                'rollback',
            ],
            true,
        );
    }
}
