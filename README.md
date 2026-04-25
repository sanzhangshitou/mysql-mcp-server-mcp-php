# MySQL MCP Server (PHP)

一个基于 PHP 实现的 MySQL Model Context Protocol (MCP) 服务器，使用官方 `mcp/sdk` 包构建。

## 功能特性

- 执行 MySQL SQL 命令
- 支持参数化查询（防 SQL 注入）
- 读写分离控制（默认只读模式）
- 自动识别查询/执行命令
- 支持多语句模式
- 查询超时设置
- JSON 格式化输出

## 环境要求

- PHP >= 8.1
- PDO 扩展
- PDO_MySQL 扩展
- Composer

## 安装

```bash
composer install
```

## 配置

复制 `.env.example` 为 `.env` 并配置数据库连接：

```bash
cp .env.example .env
```

### 环境变量说明

| 变量名 | 必填 | 默认值 | 说明 |
|--------|------|--------|------|
| `MYSQL_HOST` | 否 | `127.0.0.1` | MySQL 服务器地址 |
| `MYSQL_PORT` | 否 | `3306` | MySQL 服务器端口 |
| `MYSQL_USER` | 是 | - | 数据库用户名 |
| `MYSQL_PASSWORD` | 是 | - | 数据库密码 |
| `MYSQL_DATABASE` | 是 | - | 数据库名称 |
| `ALLOW_WRITE` | 否 | `false` | 是否允许写操作 |
| `MYSQL_MULTIPLE_STATEMENTS` | 否 | `false` | 是否允许多语句 |
| `MYSQL_QUERY_TIMEOUT_SECONDS` | 否 | `30` | 查询超时时间（秒） |

## 使用方法

### 命令行启动

```bash
php bin/mysql-mcp-server-mcp-php.php
```

### MCP 客户端配置

在 MCP 客户端（如 Claude Desktop、Cursor 等）的配置文件中添加：

```json
{
  "mcpServers": {
    "mysql": {
      "command": "php",
      "args": ["/path/to/mysql-mcp-server-mcp-php/bin/mysql-mcp-server-mcp-php.php"],
      "env": {
        "MYSQL_HOST": "127.0.0.1",
        "MYSQL_PORT": "3306",
        "MYSQL_USER": "your_user",
        "MYSQL_PASSWORD": "your_password",
        "MYSQL_DATABASE": "your_database",
        "ALLOW_WRITE": "true"
      }
    }
  }
}
```

## 工具说明

### mysql_execute

执行 MySQL SQL 命令。

**参数：**

| 参数名 | 类型 | 必填 | 默认值 | 说明 |
|--------|------|------|--------|------|
| `sql` | string | 是 | - | SQL 命令，支持 `?` 占位符 |
| `params` | array | 否 | `[]` | 位置参数数组，如 `[1, "name"]` |
| `mode` | string | 否 | `auto` | 执行模式：`auto`、`query`、`exec` |

**执行模式：**

- `auto`（默认）：自动判断 SQL 类型，SELECT/SHOW/DESCRIBE/EXPLAIN/WITH 使用查询模式，其他使用执行模式
- `query`：强制使用查询模式，返回结果集
- `exec`：强制使用执行模式，返回影响行数

**示例：**

```json
// 查询数据
{
  "sql": "SELECT * FROM users WHERE id = ?",
  "params": [1]
}

// 插入数据（需要 ALLOW_WRITE=true）
{
  "sql": "INSERT INTO users (name, email) VALUES (?, ?)",
  "params": ["张三", "zhangsan@example.com"]
}

// 更新数据（需要 ALLOW_WRITE=true）
{
  "sql": "UPDATE users SET name = ? WHERE id = ?",
  "params": ["李四", 1]
}
```

**返回格式：**

查询成功：
```json
{
  "command": "select",
  "sql": "SELECT * FROM users WHERE id = ?",
  "params": [1],
  "result": {
    "type": "rows",
    "count": 1,
    "columns": [
      {"name": "id", "table": "users", "nativeType": "LONG", "pdoType": 1},
      {"name": "name", "table": "users", "nativeType": "VAR_STRING", "pdoType": 2}
    ],
    "rows": [{"id": 1, "name": "张三"}]
  }
}
```

执行成功：
```json
{
  "command": "update",
  "sql": "UPDATE users SET name = ? WHERE id = ?",
  "params": ["李四", 1],
  "result": {
    "type": "result",
    "rowCount": 1
  }
}
```

写操作被拒绝（未开启 ALLOW_WRITE）：
```json
{
  "rejected": true,
  "reason": "Write or dangerous SQL command rejected. Set ALLOW_WRITE=true to allow it.",
  "command": "insert",
  "sql": "INSERT INTO users (name) VALUES ('test')"
}
```

错误：
```json
{
  "error": "SQLSTATE[42S02]: Base table or view not found: 1146 Table 'test.users' doesn't exist",
  "sql": "SELECT * FROM users",
  "params": []
}
```

## 安全说明

### 写操作保护

默认情况下，服务器运行在**只读模式**，以下 SQL 命令会被拒绝：

- 数据操作：`INSERT`、`UPDATE`、`DELETE`、`REPLACE`
- 数据定义：`CREATE`、`ALTER`、`DROP`、`TRUNCATE`、`RENAME`
- 权限管理：`GRANT`、`REVOKE`
- 其他：`CALL`、`SET`、`LOAD`、`LOCK`、`UNLOCK`、`START`、`BEGIN`、`COMMIT`、`ROLLBACK`

如需启用写操作，请设置 `ALLOW_WRITE=true`。

### 参数化查询

强烈建议使用参数化查询防止 SQL 注入：

```json
// 推荐 ✓
{"sql": "SELECT * FROM users WHERE name = ?", "params": ["张三"]}

// 不推荐 ✗
{"sql": "SELECT * FROM users WHERE name = '张三'"}
```

### 多语句模式

`MYSQL_MULTIPLE_STATEMENTS=true` 允许一次执行多条 SQL 语句，但会增加 SQL 注入风险，请谨慎使用。

## 开发

### 代码风格检查

```bash
composer cs-check
```

### 代码风格修复

```bash
composer cs-fix
```

## 许可证

MIT License