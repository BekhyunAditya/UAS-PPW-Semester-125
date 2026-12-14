<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';

/**
 * Provides allowlisted database viewing and guarded record deletion for admins.
 * Password hashes are excluded, and operational order/payment history is protected.
 */
class DatabaseController extends BaseController
{
    private PDO $pdo;

    private const TABLES = [
        'users' => [
            'label' => 'Users',
            'primary_key' => 'id_user',
            'columns' => ['id_user', 'nama', 'email', 'no_telepon', 'alamat', 'role'],
        ],
        'hewan' => [
            'label' => 'Pets',
            'primary_key' => 'id_hewan',
            'columns' => ['id_hewan', 'id_user', 'nama_hewan', 'jenis_hewan', 'ras', 'umur', 'catatan_khusus'],
        ],
        'kurir' => [
            'label' => 'Couriers',
            'primary_key' => 'id_kurir',
            'columns' => ['id_kurir', 'id_user', 'status_ketersediaan'],
        ],
        'layanan' => [
            'label' => 'Services',
            'primary_key' => 'id_layanan',
            'columns' => ['id_layanan', 'nama_layanan', 'deskripsi', 'harga'],
        ],
        'pesanan' => [
            'label' => 'Orders',
            'primary_key' => 'id_pesanan',
            'columns' => [
                'id_pesanan',
                'id_user',
                'id_hewan',
                'id_kurir',
                'id_layanan',
                'lokasi_penjemputan',
                'lokasi_tujuan',
                'tanggal_penjemputan',
                'status_pesanan',
                'total_harga',
            ],
        ],
        'pembayaran' => [
            'label' => 'Payments',
            'primary_key' => 'id_pembayaran',
            'columns' => [
                'id_pembayaran',
                'id_pesanan',
                'metode_pembayaran',
                'tanggal_pembayaran',
                'jumlah_pembayaran',
                'status_pembayaran',
            ],
        ],
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Return table names, display labels, and row counts.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function getOverview(array $actor): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $tables = [];

            foreach (self::TABLES as $tableName => $definition) {
                // Table names come only from the fixed allowlist above.
                $count = (int) $this->pdo
                    ->query('SELECT COUNT(*) FROM "' . $tableName . '"')
                    ->fetchColumn();

                $tables[] = [
                    'name' => $tableName,
                    'label' => $definition['label'],
                    'count' => $count,
                ];
            }

            return $this->success('Database overview retrieved successfully.', [
                'tables' => $tables,
                'table_count' => count($tables),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'database overview');
        }
    }

    /**
     * Return registered customer accounts with their booking counts.
     *
     * Password hashes, addresses, admins, and courier accounts are not included.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function getCustomerDirectory(array $actor): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $statement = $this->pdo->query(
                "SELECT
                    u.id_user,
                    u.nama,
                    u.email,
                    u.no_telepon,
                    COUNT(DISTINCT p.id_pesanan) AS booking_count
                 FROM users u
                 LEFT JOIN pesanan p ON p.id_user = u.id_user
                 WHERE u.role = 'customer'
                 GROUP BY u.id_user, u.nama, u.email, u.no_telepon
                 ORDER BY u.id_user DESC"
            );
            $customers = $statement->fetchAll(PDO::FETCH_ASSOC);

            return $this->success('Customer directory retrieved successfully.', [
                'customers' => $customers,
                'customer_count' => count($customers),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'customer directory');
        }
    }

    /**
     * Return one page of rows from an allowlisted table.
     *
     * The users table deliberately omits its password hash.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function getTableData(
        array $actor,
        string $tableName,
        int $page = 1,
        int $perPage = 25
    ): array {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        if (!isset(self::TABLES[$tableName])) {
            return $this->failure('The requested database table is not available.', 404);
        }

        try {
            $page = max(1, $page);
            $perPage = max(1, min(50, $perPage));

            $definition = self::TABLES[$tableName];
            $columns = $definition['columns'];
            $columnSql = implode(', ', array_map(
                static fn (string $column): string => '"' . $column . '"',
                $columns
            ));

            $total = (int) $this->pdo
                ->query('SELECT COUNT(*) FROM "' . $tableName . '"')
                ->fetchColumn();

            $totalPages = max(1, (int) ceil($total / $perPage));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * $perPage;

            $sql = 'SELECT ' . $columnSql
                . ' FROM "' . $tableName . '"'
                . ' ORDER BY "' . $definition['primary_key'] . '" DESC'
                . ' LIMIT :limit OFFSET :offset';

            $statement = $this->pdo->prepare($sql);
            $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();

            return $this->success('Database table retrieved successfully.', [
                'table' => $tableName,
                'label' => $definition['label'],
                'columns' => $columns,
                'rows' => $statement->fetchAll(PDO::FETCH_ASSOC),
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'database table view');
        }
    }

    /**
     * Delete an explicitly supported record type. Order and payment records
     * are intentionally excluded to preserve booking and financial history.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function deleteRecord(array $actor, string $tableName, int $recordId): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $deleteDefinitions = [
            'users' => ['primary_key' => 'id_user', 'message' => 'Account deleted successfully.'],
            'hewan' => ['primary_key' => 'id_hewan', 'message' => 'Pet deleted successfully.'],
            'kurir' => ['primary_key' => 'id_kurir', 'message' => 'Courier profile removed. The user account remains.'],
            'layanan' => ['primary_key' => 'id_layanan', 'message' => 'Service deleted successfully.'],
        ];

        if (!isset($deleteDefinitions[$tableName])) {
            return $this->failure('This table does not allow deletion from the database viewer.', 403);
        }

        try {
            $recordId = $this->positiveInteger($recordId, 'Record ID');
            $definition = $deleteDefinitions[$tableName];

            if ($tableName === 'users') {
                $roleStatement = $this->pdo->prepare(
                    'SELECT role FROM users WHERE id_user = :id_user LIMIT 1'
                );
                $roleStatement->execute([':id_user' => $recordId]);
                $role = $roleStatement->fetchColumn();

                if ($role === false) {
                    return $this->failure('Account not found.', 404);
                }

                if ($role === 'admin') {
                    return $this->failure('Administrator accounts cannot be deleted from this screen.', 403);
                }
            }

            $statement = $this->pdo->prepare(
                'DELETE FROM "' . $tableName . '" WHERE "' . $definition['primary_key'] . '" = :record_id'
            );
            $statement->execute([':record_id' => $recordId]);

            if ($statement->rowCount() === 0) {
                return $this->failure('The selected record was not found.', 404);
            }

            return $this->success($definition['message']);
        } catch (PDOException $error) {
            if (stripos($error->getMessage(), 'FOREIGN KEY constraint failed') !== false) {
                $message = match ($tableName) {
                    'users' => 'This account is linked to booking history and cannot be deleted. Keep the account so the records remain intact.',
                    'hewan' => 'This pet is used in an existing booking and cannot be deleted.',
                    'layanan' => 'This service is used in an existing booking and cannot be deleted.',
                    default => 'This record is still used by another record and cannot be deleted.',
                };

                return $this->failure($message, 409);
            }

            return $this->handleException($error, 'database record delete');
        } catch (Throwable $error) {
            return $this->handleException($error, 'database record delete');
        }
    }

}
