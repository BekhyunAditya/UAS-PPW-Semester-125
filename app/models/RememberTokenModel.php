<?php
declare(strict_types=1);

class RememberTokenModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function createForUser(int $userId, int $days = 30): array
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ($days * 86400));
        $statement = $this->pdo->prepare(
            'INSERT INTO remember_tokens (id_user, selector, token_hash, expires_at)
             VALUES (:id_user, :selector, :token_hash, :expires_at)'
        );
        $statement->execute([
            ':id_user' => $userId,
            ':selector' => $selector,
            ':token_hash' => hash('sha256', $validator),
            ':expires_at' => $expiresAt,
        ]);
        return [
            'id_token' => (int) $this->pdo->lastInsertId(),
            'selector' => $selector,
            'validator' => $validator,
            'expires_at' => $expiresAt,
        ];
    }

    public function findBySelector(string $selector): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id_token, id_user, selector, token_hash, expires_at
             FROM remember_tokens WHERE selector = :selector LIMIT 1'
        );
        $statement->execute([':selector' => $selector]);
        $record = $statement->fetch(PDO::FETCH_ASSOC);
        return $record !== false ? $record : null;
    }

    public function rotate(int $tokenId, string $validator, string $expiresAt): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE remember_tokens SET token_hash = :token_hash, expires_at = :expires_at
             WHERE id_token = :id_token'
        );
        $statement->execute([
            ':token_hash' => hash('sha256', $validator),
            ':expires_at' => $expiresAt,
            ':id_token' => $tokenId,
        ]);
    }

    public function deleteById(int $tokenId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM remember_tokens WHERE id_token = :id_token');
        $statement->execute([':id_token' => $tokenId]);
    }

    public function deleteExpired(): void
    {
        $statement = $this->pdo->prepare('DELETE FROM remember_tokens WHERE expires_at <= :now');
        $statement->execute([':now' => gmdate('Y-m-d H:i:s')]);
    }
}
