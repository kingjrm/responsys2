<?php

final class PostgresConnection
{
    private ?PDO $pdo;

    public $connect_error = '';
    public $error = '';
    public $insert_id = 0;

    public function __construct(string $databaseUrl)
    {
        $parts = parse_url($databaseUrl);
        if ($parts === false || !isset($parts['scheme'], $parts['host'], $parts['path'])) {
            throw new InvalidArgumentException('DATABASE_URL must be a PostgreSQL connection URL.');
        }

        if (!in_array($parts['scheme'], ['postgres', 'postgresql'], true)) {
            throw new InvalidArgumentException('DATABASE_URL must use the postgres or postgresql scheme.');
        }

        $database = ltrim($parts['path'], '/');
        if ($database === '') {
            throw new InvalidArgumentException('DATABASE_URL must include a database name.');
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=require',
            $parts['host'],
            $parts['port'] ?? 5432,
            $database
        );

        try {
            $this->pdo = new PDO(
                $dsn,
                rawurldecode($parts['user'] ?? ''),
                rawurldecode($parts['pass'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            $this->pdo->exec("SET TIME ZONE 'Asia/Manila'");
        } catch (PDOException $exception) {
            $this->error = $exception->getMessage();
            $this->connect_error = $this->error;
            throw $exception;
        }
    }

    public function prepare(string $sql): PostgresStatement
    {
        $sql = PostgresSql::normalize($sql);
        $returningColumn = PostgresSql::appendReturningId($sql);

        try {
            return new PostgresStatement($this, $this->getPdo()->prepare($sql), $returningColumn);
        } catch (PDOException $exception) {
            $this->recordError($exception->getMessage());
            throw $exception;
        }
    }

    public function query(string $sql)
    {
        $statement = $this->prepare($sql);
        $statement->execute();

        return $statement->hasResult()
            ? $statement->get_result()
            : true;
    }

    public function begin_transaction(): bool
    {
        return $this->getPdo()->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->getPdo()->inTransaction() ? $this->getPdo()->commit() : false;
    }

    public function rollback(): bool
    {
        return $this->getPdo()->inTransaction() ? $this->getPdo()->rollBack() : false;
    }

    public function close(): void
    {
        $this->pdo = null;
    }

    public function executeRaw(string $sql): void
    {
        $this->getPdo()->exec($sql);
    }

    public function setInsertId($insertId): void
    {
        $this->insert_id = $insertId;
    }

    public function recordError(string $error): void
    {
        $this->error = $error;
    }

    private function getPdo(): PDO
    {
        if ($this->pdo === null) {
            throw new RuntimeException('The PostgreSQL connection is closed.');
        }

        return $this->pdo;
    }
}

final class PostgresStatement
{
    private PDOStatement $statement;
    private PostgresConnection $connection;
    private ?string $returningColumn;
    private ?array $rows = null;
    private array $boundParameters = [];
    private array $boundResults = [];
    private string $boundTypes = '';

    public $error = '';
    public $insert_id = 0;
    public int $num_rows = 0;

    public function __construct(
        PostgresConnection $connection,
        PDOStatement $statement,
        ?string $returningColumn
    ) {
        $this->connection = $connection;
        $this->statement = $statement;
        $this->returningColumn = $returningColumn;
    }

    public function bind_param(string $types, &...$values): bool
    {
        if (strlen($types) !== count($values)) {
            throw new InvalidArgumentException('The number of bind types must match the number of parameters.');
        }

        $this->boundParameters = [];
        $this->boundTypes = $types;
        foreach ($values as &$value) {
            $this->boundParameters[] =& $value;
        }

        return true;
    }

    public function bind_result(&...$values): bool
    {
        $this->boundResults = [];
        foreach ($values as &$value) {
            $this->boundResults[] =& $value;
        }

        return true;
    }

    public function execute(?array $parameters = null): bool
    {
        $this->rows = null;
        $this->fetchIndex = 0;
        $this->insert_id = 0;
        $this->num_rows = 0;
        $this->connection->setInsertId(0);

        if ($parameters === null) {
            $parameters = [];
            foreach ($this->boundParameters as $value) {
                $parameters[] = $value;
            }
        }

        try {
            foreach ($parameters as $index => $value) {
                $parameterType = PDO::PARAM_STR;
                if ($value === null) {
                    $parameterType = PDO::PARAM_NULL;
                } elseif (($this->boundTypes[$index] ?? 's') === 'i') {
                    $parameterType = PDO::PARAM_INT;
                } elseif (($this->boundTypes[$index] ?? 's') === 'b') {
                    $parameterType = PDO::PARAM_LOB;
                }
                $this->statement->bindValue($index + 1, $value, $parameterType);
            }

            $executed = $this->statement->execute();
            if ($this->returningColumn !== null) {
                $this->rows = $this->statement->fetchAll(PDO::FETCH_ASSOC);
                $this->num_rows = count($this->rows);
                if (isset($this->rows[0][$this->returningColumn])) {
                    $this->insert_id = $this->rows[0][$this->returningColumn];
                    $this->connection->setInsertId($this->insert_id);
                }
            }

            $this->error = '';
            return $executed;
        } catch (PDOException $exception) {
            $this->error = $exception->getMessage();
            $this->connection->recordError($this->error);
            throw $exception;
        }
    }

    public function get_result()
    {
        if (!$this->hasResult()) {
            return false;
        }

        $rows = $this->resultRows();
        $this->num_rows = count($rows);
        return new PostgresResult($rows);
    }

    public function fetch(): bool
    {
        $row = $this->resultRows()[$this->fetchIndex ?? 0] ?? false;
        $this->fetchIndex = ($this->fetchIndex ?? 0) + 1;
        if ($row === false) {
            return false;
        }

        $values = array_values($row);
        foreach ($this->boundResults as $index => &$value) {
            $value = $values[$index] ?? null;
        }

        return true;
    }

    public function store_result(): bool
    {
        $this->num_rows = count($this->resultRows());
        return true;
    }

    public function close(): bool
    {
        return $this->statement->closeCursor();
    }

    public function hasResult(): bool
    {
        return $this->statement->columnCount() > 0;
    }

    public function __get(string $name): int
    {
        if ($name === 'affected_rows') {
            return $this->statement->rowCount();
        }

        return 0;
    }

    private ?int $fetchIndex = null;

    private function resultRows(): array
    {
        if ($this->rows === null) {
            $this->rows = $this->statement->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->rows;
    }
}

final class PostgresResult
{
    private array $rows;
    private int $position = 0;
    public int $num_rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
        $this->num_rows = count($rows);
    }

    public function fetch_assoc()
    {
        return $this->rows[$this->position++] ?? false;
    }

    public function fetch_row()
    {
        $row = $this->fetch_assoc();
        return $row === false ? false : array_values($row);
    }

    public function fetch_array(int $mode = 3)
    {
        $row = $this->fetch_assoc();
        if ($row === false) {
            return false;
        }

        if ($mode === 2) {
            return array_values($row);
        }
        if ($mode === 3) {
            $numeric = array_values($row);
            foreach ($row as $key => $value) {
                $numeric[$key] = $value;
            }
            return $numeric;
        }

        return $row;
    }

    public function fetch_all(int $mode = 2): array
    {
        $rows = array_slice($this->rows, $this->position);
        if ($mode === 2) {
            return array_map('array_values', $rows);
        }
        if ($mode === 3) {
            return array_map(
                static function (array $row): array {
                    $numeric = array_values($row);
                    foreach ($row as $key => $value) {
                        $numeric[$key] = $value;
                    }
                    return $numeric;
                },
                $rows
            );
        }

        return $rows;
    }

    public function free(): void
    {
        $this->rows = [];
        $this->position = 0;
        $this->num_rows = 0;
    }
}

final class PostgresSql
{
    private const IDENTITY_COLUMNS = [
        'activity_logs' => 'log_id',
        'barangays' => 'barangay_id',
        'hazard_barangay' => 'id',
        'hazards' => 'hazard_id',
        'incidents' => 'incident_id',
        'notifications' => 'notif_id',
        'otp_requests' => 'id',
        'reports' => 'report_id',
        'users' => 'user_id',
    ];

    public static function normalize(string $sql): string
    {
        $sql = preg_replace('/\bCURDATE\s*\(\s*\)/i', 'CURRENT_DATE', $sql) ?? $sql;
        $sql = preg_replace('/\bCURTIME\s*\(\s*\)/i', 'LOCALTIME', $sql) ?? $sql;
        $sql = preg_replace(
            '/\bDATE_SUB\s*\(\s*CURRENT_DATE\s*,\s*INTERVAL\s+6\s+MONTH\s*\)/i',
            "CURRENT_DATE - INTERVAL '6 months'",
            $sql
        ) ?? $sql;
        $sql = preg_replace(
            '/\bDATE_FORMAT\s*\(\s*date\s*,\s*\'%Y-%m-%d\'\s*\)/i',
            "TO_CHAR(date, 'YYYY-MM-DD')",
            $sql
        ) ?? $sql;
        $sql = preg_replace(
            '/\bTIME_FORMAT\s*\(\s*time\s*,\s*\'%H:%i:%s\'\s*\)/i',
            "TO_CHAR(time, 'HH24:MI:SS')",
            $sql
        ) ?? $sql;
        $sql = str_ireplace(
            "GROUP_CONCAT(b.barangay_name ORDER BY b.barangay_name ASC SEPARATOR ', ')",
            "STRING_AGG(b.barangay_name, ', ' ORDER BY b.barangay_name ASC)",
            $sql
        );
        $sql = preg_replace(
            '/\bMONTH\s*\(\s*([a-z_][a-z0-9_.]*)\s*\)/i',
            'EXTRACT(MONTH FROM $1)',
            $sql
        ) ?? $sql;

        $sql = preg_replace(
            '/\bYEAR\s*\(\s*([a-z_][a-z0-9_.]*)\s*\)/i',
            'EXTRACT(YEAR FROM $1)',
            $sql
        ) ?? $sql;

        return $sql;
    }

    public static function appendReturningId(string &$sql): ?string
    {
        if (!preg_match('/^\s*INSERT\s+INTO\s+([a-z_][a-z0-9_]*)\s*\(([^)]*)\)/i', $sql, $matches)) {
            return null;
        }

        $table = strtolower($matches[1]);
        $primaryKey = self::IDENTITY_COLUMNS[$table] ?? null;
        if ($primaryKey === null || preg_match('/\bRETURNING\b/i', $sql)) {
            return null;
        }

        $columns = array_map('trim', explode(',', $matches[2]));
        if (in_array($primaryKey, $columns, true)) {
            return null;
        }

        $sql = rtrim($sql, " \t\n\r;") . ' RETURNING ' . $primaryKey;
        return $primaryKey;
    }
}
