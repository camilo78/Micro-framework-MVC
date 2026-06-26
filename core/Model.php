<?php

declare(strict_types=1);

namespace Core;

/**
 * Base Active Record ligera.
 *
 * Sin relaciones automáticas, sin eager loading, sin eventos. Las relaciones,
 * si se necesitan, se escriben como métodos explícitos que devuelven un QueryBuilder.
 */
abstract class Model
{
    protected static string $table;

    protected static string $primaryKey = 'id';

    /** @var string[] */
    protected array $fillable = [];

    /** @var string[] Columnas excluidas de toArray() (ej.: password). */
    protected array $hidden = [];

    /** @var array<string, mixed> */
    protected array $attributes = [];

    final public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    // ---- API estática ---------------------------------------------------

    public static function find(int|string $id): ?static
    {
        $row = (new QueryBuilder())
            ->table(static::$table)
            ->where(static::$primaryKey, '=', $id)
            ->first();

        return $row === null ? null : new static($row);
    }

    /** @return static[] Todos los registros de la tabla. */
    public static function all(): array
    {
        $rows = (new QueryBuilder())
            ->table(static::$table)
            ->get();

        return array_map(static fn (array $row): static => new static($row), $rows);
    }

    /**
     * Devuelve un QueryBuilder ya vinculado a la tabla del modelo.
     * Las filas se retornan como arrays.
     */
    public static function query(): QueryBuilder
    {
        return (new QueryBuilder())->table(static::$table);
    }

    public static function where(string $col, mixed $op = null, mixed $val = null): QueryBuilder
    {
        $builder = static::query();

        if (func_num_args() === 2) {
            return $builder->where($col, $op);
        }

        return $builder->where($col, (string) $op, $val);
    }

    public static function create(array $data): static
    {
        $model = new static();
        $model->fill($data);
        $model->save();

        return $model;
    }

    // ---- API de instancia -----------------------------------------------

    public function fill(array $data): static
    {
        foreach ($data as $key => $value) {
            if (in_array($key, $this->fillable, true)) {
                $this->attributes[$key] = $value;
            }
        }

        return $this;
    }

    public function save(): bool
    {
        $pk = static::$primaryKey;

        if (isset($this->attributes[$pk]) && $this->attributes[$pk] !== null) {
            // Actualizar fila existente.
            $data = $this->attributes;
            unset($data[$pk]);

            (new QueryBuilder())
                ->table(static::$table)
                ->where($pk, '=', $this->attributes[$pk])
                ->update($data);

            return true;
        }

        // Insertar nueva fila.
        $id = (new QueryBuilder())
            ->table(static::$table)
            ->insert($this->attributes);

        $this->attributes[$pk] = $id;

        return true;
    }

    public function delete(): bool
    {
        $pk = static::$primaryKey;

        if (!isset($this->attributes[$pk])) {
            return false;
        }

        $affected = (new QueryBuilder())
            ->table(static::$table)
            ->where($pk, '=', $this->attributes[$pk])
            ->delete();

        return $affected > 0;
    }

    public function toArray(): array
    {
        $data = $this->attributes;

        foreach ($this->hidden as $hidden) {
            unset($data[$hidden]);
        }

        return $data;
    }
}
