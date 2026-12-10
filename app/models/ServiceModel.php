<?php
declare(strict_types=1);

/**
 * Handles the transportation services offered by PetRide.
 */
class ServiceModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create a service and return its generated ID.
     */
    public function create(string $name, ?string $description, float $price): int
    {
        $name = trim($name);
        $description = $this->cleanOptionalText($description);
        $this->validateServiceData($name, $price);

        $statement = $this->pdo->prepare(
            'INSERT INTO layanan (nama_layanan, deskripsi, harga)
             VALUES (:nama_layanan, :deskripsi, :harga)'
        );
        $statement->execute([
            ':nama_layanan' => $name,
            ':deskripsi' => $description,
            ':harga' => $price,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find a service by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $serviceId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id_layanan, nama_layanan, deskripsi, harga
             FROM layanan
             WHERE id_layanan = :id_layanan
             LIMIT 1'
        );
        $statement->execute([':id_layanan' => $serviceId]);

        $service = $statement->fetch(PDO::FETCH_ASSOC);

        return $service !== false ? $service : null;
    }

    /**
     * List all services from lowest to highest price.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->pdo->query(
            'SELECT id_layanan, nama_layanan, deskripsi, harga
             FROM layanan
             ORDER BY harga ASC, nama_layanan ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update a service's name, description, and price.
     */
    public function update(
        int $serviceId,
        string $name,
        ?string $description,
        float $price
    ): bool {
        $name = trim($name);
        $description = $this->cleanOptionalText($description);
        $this->validateServiceData($name, $price);

        $statement = $this->pdo->prepare(
            'UPDATE layanan
             SET nama_layanan = :nama_layanan,
                 deskripsi = :deskripsi,
                 harga = :harga
             WHERE id_layanan = :id_layanan'
        );
        $statement->execute([
            ':nama_layanan' => $name,
            ':deskripsi' => $description,
            ':harga' => $price,
            ':id_layanan' => $serviceId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Delete a service.
     *
     * SQLite will reject deletion when an order still references this service.
     */
    public function delete(int $serviceId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM layanan WHERE id_layanan = :id_layanan'
        );
        $statement->execute([':id_layanan' => $serviceId]);

        return $statement->rowCount() > 0;
    }

    private function validateServiceData(string $name, float $price): void
    {
        if ($name === '') {
            throw new InvalidArgumentException('Service name is required.');
        }

        if (!is_finite($price) || $price < 0) {
            throw new InvalidArgumentException('Service price must be a valid non-negative number.');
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
