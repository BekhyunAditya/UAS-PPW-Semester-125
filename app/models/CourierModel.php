<?php
declare(strict_types=1);

/**
 * Handles courier records and their availability.
 *
 * A courier is linked to an existing row in the users table.
 */
class CourierModel
{
    private PDO $pdo;

    private const ALLOWED_STATUSES = [
        'available',
        'unavailable',
        'busy',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Register an existing user as a courier and return the courier ID.
     * The database default sets the initial status to "available".
     */
    public function createForUser(int $userId): int
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('A valid user ID is required.');
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO kurir (id_user) VALUES (:id_user)'
            );
            $statement->execute([':id_user' => $userId]);
            $courierId = (int) $this->pdo->lastInsertId();

            // Keep the linked account's role consistent with its courier profile.
            $roleStatement = $this->pdo->prepare(
                'UPDATE users SET role = :role WHERE id_user = :id_user'
            );
            $roleStatement->execute([
                ':role' => 'courier',
                ':id_user' => $userId,
            ]);

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $courierId;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Find a courier by courier ID, including basic user details.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $courierId): ?array
    {
        $statement = $this->pdo->prepare($this->selectWithUserDetails() . '
            WHERE k.id_kurir = :id_kurir
            LIMIT 1'
        );
        $statement->execute([':id_kurir' => $courierId]);

        $courier = $statement->fetch(PDO::FETCH_ASSOC);

        return $courier !== false ? $courier : null;
    }

    /**
     * Find a courier profile using the linked user ID.
     *
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $statement = $this->pdo->prepare($this->selectWithUserDetails() . '
            WHERE k.id_user = :id_user
            LIMIT 1'
        );
        $statement->execute([':id_user' => $userId]);

        $courier = $statement->fetch(PDO::FETCH_ASSOC);

        return $courier !== false ? $courier : null;
    }

    /**
     * List all couriers, optionally filtered by availability.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $status = null): array
    {
        $sql = $this->selectWithUserDetails();
        $parameters = [];

        if ($status !== null) {
            $this->validateStatus($status);
            $sql .= ' WHERE k.status_ketersediaan = :status';
            $parameters[':status'] = $status;
        }

        $sql .= ' ORDER BY k.id_kurir DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check whether a courier currently has an unfinished assigned order.
     */
    public function hasActiveAssignments(int $courierId): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1
             FROM pesanan
             WHERE id_kurir = :id_kurir
               AND status_pesanan IN ('confirmed', 'picked_up', 'in_transit')
             LIMIT 1"
        );
        $statement->execute([':id_kurir' => $courierId]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Change a courier's availability.
     */
    public function updateAvailability(int $courierId, string $status): bool
    {
        $this->validateStatus($status);

        $statement = $this->pdo->prepare(
            'UPDATE kurir
             SET status_ketersediaan = :status
             WHERE id_kurir = :id_kurir'
        );
        $statement->execute([
            ':status' => $status,
            ':id_kurir' => $courierId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Remove a courier profile without deleting the linked user account.
     *
     * Existing orders keep their history; the database sets their courier
     * reference to NULL when this profile is removed.
     */
    public function delete(int $courierId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM kurir WHERE id_kurir = :id_kurir'
        );
        $statement->execute([':id_kurir' => $courierId]);

        return $statement->rowCount() > 0;
    }

    private function selectWithUserDetails(): string
    {
        return 'SELECT
                    k.id_kurir,
                    k.id_user,
                    k.status_ketersediaan,
                    u.nama,
                    u.email,
                    u.no_telepon,
                    u.role
                FROM kurir k
                INNER JOIN users u ON u.id_user = k.id_user';
    }

    private function validateStatus(string $status): void
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid courier availability status.');
        }
    }
}
