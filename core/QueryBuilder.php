<?php

declare(strict_types=1);

namespace Core;

/**
 * Query builder fluente. Genera SQL usando exclusivamente placeholders nombrados;
 * los valores nunca se interpolan en la cadena SQL.
 *
 * El estado se reinicia tras cada operación terminal para poder reutilizar
 * una misma instancia.
 */
final class QueryBuilder
{
    private string $table = '';

    /** @var string[] */
    private array $columns = ['*'];

    /** @var array<int, array{type: string, sql: string}> */
    private array $wheres = [];

    /** @var string[] */
    private array $joins = [];

    /** @var string[] */
    private array $orders = [];

    private ?int $limit = null;

    private ?int $offset = null;

    /** @var array<string, mixed> */
    private array $bindings = [];

    private int $placeholderCount = 0;

    public function table(string $table): self
    {
        $this->table = $table;

        return $this;
    }

    public function select(array|string $cols = '*'): self
    {
        $this->columns = is_array($cols) ? $cols : [$cols];

        return $this;
    }

    /**
     * where($col, $val) usa '=' como operador por defecto.
     * where($col, $op, $val) usa el operador explícito indicado.
     */
    public function where(string $col, mixed $op = null, mixed $val = null): self
    {
        if (func_num_args() === 2) {
            return $this->addWhere('AND', $col, '=', $op);
        }

        return $this->addWhere('AND', $col, (string) $op, $val);
    }

    public function orWhere(string $col, mixed $op = null, mixed $val = null): self
    {
        if (func_num_args() === 2) {
            return $this->addWhere('OR', $col, '=', $op);
        }

        return $this->addWhere('OR', $col, (string) $op, $val);
    }

    public function whereIn(string $col, array $vals): self
    {
        if ($vals === []) {
            // IN () es SQL inválido; forzar un predicado siempre falso.
            $this->wheres[] = ['type' => 'AND', 'sql' => '1 = 0'];

            return $this;
        }

        $placeholders = [];
        foreach ($vals as $value) {
            $param = $this->bind($value);
            $placeholders[] = $param;
        }

        $this->wheres[] = [
            'type' => 'AND',
            'sql'  => sprintf('%s IN (%s)', $this->wrap($col), implode(', ', $placeholders)),
        ];

        return $this;
    }

    public function whereNull(string $col): self
    {
        $this->wheres[] = [
            'type' => 'AND',
            'sql'  => sprintf('%s IS NULL', $this->wrap($col)),
        ];

        return $this;
    }

    public function orderBy(string $col, string $dir = 'ASC'): self
    {
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = sprintf('%s %s', $this->wrap($col), $dir);

        return $this;
    }

    public function limit(int $n): self
    {
        $this->limit = $n;

        return $this;
    }

    public function offset(int $n): self
    {
        $this->offset = $n;

        return $this;
    }

    public function join(string $table, string $first, string $op, string $second): self
    {
        $this->joins[] = sprintf(
            'INNER JOIN %s ON %s %s %s',
            $this->wrap($table),
            $this->wrap($first),
            $op,
            $this->wrap($second)
        );

        return $this;
    }

    // ---- Terminales de lectura ------------------------------------------

    public function get(): array
    {
        $sql = $this->compileSelect();
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($this->bindings);
        $rows = $stmt->fetchAll();

        $this->reset();

        return $rows;
    }

    public function first(): ?array
    {
        $this->limit(1);
        $rows = $this->get();

        return $rows[0] ?? null;
    }

    public function count(): int
    {
        $this->columns = ['COUNT(*) AS aggregate'];
        $sql = $this->compileSelect();
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($this->bindings);
        $row = $stmt->fetch();

        $this->reset();

        return (int) ($row['aggregate'] ?? 0);
    }

    // ---- Terminales de escritura ----------------------------------------

    public function insert(array $data): int
    {
        $columns = [];
        $placeholders = [];

        foreach ($data as $col => $value) {
            $columns[] = $this->wrap($col);
            $placeholders[] = $this->bind($value);
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->wrap($this->table),
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $pdo = Database::connection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($this->bindings);
        $id = (int) $pdo->lastInsertId();

        $this->reset();

        return $id;
    }

    public function update(array $data): int
    {
        $assignments = [];

        foreach ($data as $col => $value) {
            $param = $this->bind($value);
            $assignments[] = sprintf('%s = %s', $this->wrap($col), $param);
        }

        $sql = sprintf(
            'UPDATE %s SET %s%s',
            $this->wrap($this->table),
            implode(', ', $assignments),
            $this->compileWheres()
        );

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($this->bindings);
        $affected = $stmt->rowCount();

        $this->reset();

        return $affected;
    }

    public function delete(): int
    {
        $sql = sprintf(
            'DELETE FROM %s%s',
            $this->wrap($this->table),
            $this->compileWheres()
        );

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($this->bindings);
        $affected = $stmt->rowCount();

        $this->reset();

        return $affected;
    }

    // ---- Internos -------------------------------------------------------

    /** Operadores permitidos en where()/orWhere(). El operador se concatena
        en el SQL (no se puede ligar), así que se valida contra esta lista
        blanca para cerrar cualquier vector de inyección por operador. */
    private const OPERATORS = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];

    private function addWhere(string $type, string $col, string $op, mixed $val): self
    {
        $op = strtoupper(trim($op)) === 'NOT LIKE' ? 'NOT LIKE'
            : (strtoupper(trim($op)) === 'LIKE' ? 'LIKE' : trim($op));

        if (!in_array($op, self::OPERATORS, true)) {
            throw new \InvalidArgumentException("Operador SQL no permitido: {$op}");
        }

        $param = $this->bind($val);
        $this->wheres[] = [
            'type' => $type,
            'sql'  => sprintf('%s %s %s', $this->wrap($col), $op, $param),
        ];

        return $this;
    }

    private function bind(mixed $value): string
    {
        $name = ':p' . $this->placeholderCount++;
        $this->bindings[$name] = $value;

        return $name;
    }

    private function compileSelect(): string
    {
        $columns = implode(', ', array_map(
            fn (string $c): string => $c === '*' || str_contains($c, '(') ? $c : $this->wrap($c),
            $this->columns
        ));

        $sql = sprintf('SELECT %s FROM %s', $columns, $this->wrap($this->table));

        if ($this->joins !== []) {
            $sql .= ' ' . implode(' ', $this->joins);
        }

        $sql .= $this->compileWheres();

        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        return $sql;
    }

    private function compileWheres(): string
    {
        if ($this->wheres === []) {
            return '';
        }

        $sql = ' WHERE ';
        foreach ($this->wheres as $i => $where) {
            if ($i > 0) {
                $sql .= ' ' . $where['type'] . ' ';
            }
            $sql .= $where['sql'];
        }

        return $sql;
    }

    /**
     * Envuelve un identificador con backticks. Admite notación tabla.columna.
     *
     * Cada parte se valida contra un patrón seguro de identificador
     * (`[A-Za-z_][A-Za-z0-9_]*` o `*`) y se lanza una excepción si no encaja.
     * Como los identificadores se concatenan en el SQL (no se pueden ligar),
     * esto cierra cualquier vector de inyección por nombre de tabla/columna.
     */
    private function wrap(string $identifier): string
    {
        $parts = array_map(static function (string $part): string {
            $part = str_replace('`', '', $part);

            if ($part === '*') {
                return '*';
            }

            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $part) !== 1) {
                throw new \InvalidArgumentException("Identificador SQL inválido: {$part}");
            }

            return '`' . $part . '`';
        }, explode('.', $identifier));

        return implode('.', $parts);
    }

    private function reset(): void
    {
        $this->table = '';
        $this->columns = ['*'];
        $this->wheres = [];
        $this->joins = [];
        $this->orders = [];
        $this->limit = null;
        $this->offset = null;
        $this->bindings = [];
        $this->placeholderCount = 0;
    }
}
