<?php
namespace App\Core;

abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';

    public function find(int|string $id): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id LIMIT 1";
        return Database::queryOne($sql, ['id' => $id]);
    }

    public function findBy(string $column, mixed $value): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$column}` = :val LIMIT 1";
        return Database::queryOne($sql, ['val' => $value]);
    }

    public function all(int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY `{$this->primaryKey}` DESC LIMIT :limit OFFSET :offset";
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function where(array $conditions, string $orderBy = '', ?int $limit = null, ?int $offset = null): array
    {
        $whereClauses = [];
        $params = [];

        foreach ($conditions as $col => $val) {
            if ($val === null) {
                $whereClauses[] = "`{$col}` IS NULL";
            } else {
                $paramName = "p_" . preg_replace('/[^a-zA-Z0-9_]/', '', $col);
                $whereClauses[] = "`{$col}` = :{$paramName}";
                $params[$paramName] = $val;
            }
        }

        $sql = "SELECT * FROM `{$this->table}`";
        if (!empty($whereClauses)) {
            $sql .= " WHERE " . implode(' AND ', $whereClauses);
        }

        if (!empty($orderBy)) {
            $sql .= " ORDER BY {$orderBy}";
        } else {
            $sql .= " ORDER BY `{$this->primaryKey}` DESC";
        }

        if ($limit !== null) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset !== null) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }

        return Database::query($sql, $params);
    }

    public function count(array $conditions = []): int
    {
        $whereClauses = [];
        $params = [];

        foreach ($conditions as $col => $val) {
            if ($val === null) {
                $whereClauses[] = "`{$col}` IS NULL";
            } else {
                $paramName = "p_" . preg_replace('/[^a-zA-Z0-9_]/', '', $col);
                $whereClauses[] = "`{$col}` = :{$paramName}";
                $params[$paramName] = $val;
            }
        }

        $sql = "SELECT COUNT(*) as cnt FROM `{$this->table}`";
        if (!empty($whereClauses)) {
            $sql .= " WHERE " . implode(' AND ', $whereClauses);
        }

        $res = Database::queryOne($sql, $params);
        return (int)($res['cnt'] ?? 0);
    }

    public function create(array $data): int|string
    {
        $columns = array_keys($data);
        $fields = array_map(fn($col) => "`{$col}`", $columns);
        $placeholders = array_map(fn($col) => ":{$col}", $columns);

        $sql = sprintf(
            "INSERT INTO `%s` (%s) VALUES (%s)",
            $this->table,
            implode(', ', $fields),
            implode(', ', $placeholders)
        );

        Database::execute($sql, $data);
        return Database::lastInsertId();
    }

    public function update(int|string $id, array $data): int
    {
        $setClauses = [];
        $params = ['pk_id' => $id];

        foreach ($data as $col => $val) {
            $setClauses[] = "`{$col}` = :{$col}";
            $params[$col] = $val;
        }

        $sql = sprintf(
            "UPDATE `%s` SET %s WHERE `%s` = :pk_id",
            $this->table,
            implode(', ', $setClauses),
            $this->primaryKey
        );

        return Database::execute($sql, $params);
    }

    public function delete(int|string $id): int
    {
        $sql = "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id";
        return Database::execute($sql, ['id' => $id]);
    }
}
