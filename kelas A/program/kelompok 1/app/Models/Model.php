<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

abstract class Model
{
    public function __construct(protected readonly PDO $db)
    {
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    protected function rows(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function execute(string $sql, array $params = []): void
    {
        $this->db->prepare($sql)->execute($params);
    }

    protected function insertedId(): int
    {
        return (int) $this->db->lastInsertId();
    }
}
