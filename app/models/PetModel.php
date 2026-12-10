<?php
declare(strict_types=1);

/**
 * Handles database operations for pets registered by customers.
 */
class PetModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Add a pet to a customer's account and return the new pet ID.
     */
    public function create(
        int $userId,
        string $name,
        string $type,
        ?string $breed = null,
        ?int $age = null,
        ?string $notes = null
    ): int {
        $name = trim($name);
        $type = trim($type);
        $breed = $this->cleanOptionalText($breed);
        $notes = $this->cleanOptionalText($notes);

        $this->validatePetData($userId, $name, $type, $age);

        $sql = 'INSERT INTO hewan
                    (id_user, nama_hewan, jenis_hewan, ras, umur, catatan_khusus)
                VALUES
                    (:id_user, :nama_hewan, :jenis_hewan, :ras, :umur, :catatan_khusus)';

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            ':id_user' => $userId,
            ':nama_hewan' => $name,
            ':jenis_hewan' => $type,
            ':ras' => $breed,
            ':umur' => $age,
            ':catatan_khusus' => $notes,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find one pet by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $petId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id_hewan, id_user, nama_hewan, jenis_hewan, ras, umur, catatan_khusus
             FROM hewan
             WHERE id_hewan = :id_hewan
             LIMIT 1'
        );
        $statement->execute([':id_hewan' => $petId]);

        $pet = $statement->fetch(PDO::FETCH_ASSOC);

        return $pet !== false ? $pet : null;
    }

    /**
     * List all pets belonging to one customer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByUserId(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id_hewan, id_user, nama_hewan, jenis_hewan, ras, umur, catatan_khusus
             FROM hewan
             WHERE id_user = :id_user
             ORDER BY id_hewan DESC'
        );
        $statement->execute([':id_user' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update a pet only when it belongs to the supplied customer.
     */
    public function update(
        int $petId,
        int $userId,
        string $name,
        string $type,
        ?string $breed = null,
        ?int $age = null,
        ?string $notes = null
    ): bool {
        $name = trim($name);
        $type = trim($type);
        $breed = $this->cleanOptionalText($breed);
        $notes = $this->cleanOptionalText($notes);

        $this->validatePetData($userId, $name, $type, $age);

        $statement = $this->pdo->prepare(
            'UPDATE hewan
             SET nama_hewan = :nama_hewan,
                 jenis_hewan = :jenis_hewan,
                 ras = :ras,
                 umur = :umur,
                 catatan_khusus = :catatan_khusus
             WHERE id_hewan = :id_hewan AND id_user = :id_user'
        );

        $statement->execute([
            ':nama_hewan' => $name,
            ':jenis_hewan' => $type,
            ':ras' => $breed,
            ':umur' => $age,
            ':catatan_khusus' => $notes,
            ':id_hewan' => $petId,
            ':id_user' => $userId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Delete a pet only when it belongs to the supplied customer.
     *
     * A pet used in an order cannot be deleted because the database protects
     * order history with a foreign-key restriction.
     */
    public function delete(int $petId, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM hewan
             WHERE id_hewan = :id_hewan AND id_user = :id_user'
        );
        $statement->execute([
            ':id_hewan' => $petId,
            ':id_user' => $userId,
        ]);

        return $statement->rowCount() > 0;
    }

    private function validatePetData(int $userId, string $name, string $type, ?int $age): void
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('A valid customer ID is required.');
        }

        if ($name === '') {
            throw new InvalidArgumentException('Pet name is required.');
        }

        if ($type === '') {
            throw new InvalidArgumentException('Pet type is required.');
        }

        if ($age !== null && $age < 0) {
            throw new InvalidArgumentException('Pet age cannot be negative.');
        }
    }

    private function cleanOptionalText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
