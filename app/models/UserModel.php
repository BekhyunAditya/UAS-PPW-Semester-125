<?php
declare(strict_types=1);

/**
 * Handles database operations for PetRide users.
 *
 * The PDO connection is passed in from config/database.php.
 */
class UserModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create a new customer account and return its generated user ID.
     *
     * The database supplies the default role ("customer").
     * Passwords are stored as secure hashes, never as plain text.
     */
    public function create(
        string $name,
        string $email,
        string $plainPassword,
        ?string $phone = null,
        ?string $address = null
    ): int {
        $name = trim($name);
        $email = strtolower(trim($email));
        $phone = $phone !== null ? trim($phone) : null;
        $address = $address !== null ? trim($address) : null;

        if ($name === '') {
            throw new InvalidArgumentException('Name is required.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('A valid email address is required.');
        }

        if (strlen($plainPassword) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters.');
        }

        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            throw new RuntimeException('Could not securely hash the password.');
        }

        $sql = 'INSERT INTO users (nama, email, password, no_telepon, alamat)
                VALUES (:nama, :email, :password, :no_telepon, :alamat)';

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            ':nama' => $name,
            ':email' => $email,
            ':password' => $passwordHash,
            ':no_telepon' => $phone !== '' ? $phone : null,
            ':alamat' => $address !== '' ? $address : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Create a courier account and its courier profile as one transaction.
     *
     * New self-registered couriers start as unavailable. They can sign in
     * and set their availability from the courier dashboard when ready.
     */
    public function createCourierAccount(
        string $name,
        string $email,
        string $plainPassword,
        ?string $phone = null
    ): int {
        $name = trim($name);
        $email = strtolower(trim($email));
        $phone = $phone !== null ? trim($phone) : null;

        if ($name === '') {
            throw new InvalidArgumentException('Name is required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('A valid email address is required.');
        }
        if (strlen($plainPassword) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters.');
        }

        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Could not securely hash the password.');
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $userStatement = $this->pdo->prepare(
                'INSERT INTO users (nama, email, password, no_telepon, role)
                 VALUES (:nama, :email, :password, :no_telepon, :role)'
            );
            $userStatement->execute([
                ':nama' => $name,
                ':email' => $email,
                ':password' => $passwordHash,
                ':no_telepon' => $phone !== '' ? $phone : null,
                ':role' => 'courier',
            ]);
            $userId = (int) $this->pdo->lastInsertId();

            $courierStatement = $this->pdo->prepare(
                'INSERT INTO kurir (id_user, status_ketersediaan)
                 VALUES (:id_user, :status)'
            );
            $courierStatement->execute([
                ':id_user' => $userId,
                ':status' => 'unavailable',
            ]);

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $userId;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Find a user by email.
     *
     * Includes the password hash so the authentication controller can
     * verify the submitted password with password_verify().
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT id_user, nama, email, password, no_telepon, alamat, role
                FROM users
                WHERE email = :email
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            ':email' => strtolower(trim($email)),
        ]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user !== false ? $user : null;
    }

    /**
     * Find a user's profile without returning the password hash.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = 'SELECT id_user, nama, email, no_telepon, alamat, role
                FROM users
                WHERE id_user = :id_user
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            ':id_user' => $id,
        ]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user !== false ? $user : null;
    }

    /**
     * Check whether an email address is already registered.
     */
    public function emailExists(string $email): bool
    {
        $sql = 'SELECT 1
                FROM users
                WHERE email = :email
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            ':email' => strtolower(trim($email)),
        ]);

        return $statement->fetchColumn() !== false;
    }
}
