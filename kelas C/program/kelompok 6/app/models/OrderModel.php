<?php
declare(strict_types=1);

/**
 * Handles PetRide transportation orders.
 *
 * The order total is copied from the selected service price at booking time,
 * so later service price changes do not change existing orders.
 */
class OrderModel
{
    private PDO $pdo;

    private const ALLOWED_STATUSES = [
        'pending',
        'confirmed',
        'picked_up',
        'in_transit',
        'completed',
        'cancelled',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create an order for one of the customer's pets.
     *
     * The pet must belong to the customer. The total is taken from the
     * selected service record rather than trusting a price sent by a browser.
     */
    public function create(
        int $userId,
        int $petId,
        int $serviceId,
        string $pickupLocation,
        string $destination,
        string $pickupDate,
        ?string $pickupTime = null,
        ?string $notes = null
    ): int {
        $pickupLocation = trim($pickupLocation);
        $destination = trim($destination);
        $pickupDate = trim($pickupDate);
        $pickupTime = $pickupTime !== null ? trim($pickupTime) : null;
        $notes = $notes !== null ? trim($notes) : null;

        if ($userId <= 0 || $petId <= 0 || $serviceId <= 0) {
            throw new InvalidArgumentException('Valid customer, pet, and service IDs are required.');
        }

        if ($pickupLocation === '' || $destination === '' || $pickupDate === '') {
            throw new InvalidArgumentException('Pickup location, destination, and pickup date are required.');
        }

        $date = DateTime::createFromFormat('!Y-m-d', $pickupDate);
        if (!$date || $date->format('Y-m-d') !== $pickupDate) {
            throw new InvalidArgumentException('Pickup date must be a valid date.');
        }
        if ($date < new DateTime('today')) {
            throw new InvalidArgumentException('Pickup date cannot be in the past.');
        }
        if ($pickupTime !== null && $pickupTime !== '' && !preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $pickupTime)) {
            throw new InvalidArgumentException('Pickup time must be a valid 24-hour time.');
        }
        if ($notes !== null && strlen($notes) > 1000) {
            throw new InvalidArgumentException('Booking notes cannot exceed 1000 characters.');
        }

        $petCheck = $this->pdo->prepare(
            'SELECT 1
             FROM hewan
             WHERE id_hewan = :id_hewan AND id_user = :id_user
             LIMIT 1'
        );
        $petCheck->execute([
            ':id_hewan' => $petId,
            ':id_user' => $userId,
        ]);

        if ($petCheck->fetchColumn() === false) {
            throw new InvalidArgumentException('The selected pet does not belong to this customer.');
        }

        $serviceCheck = $this->pdo->prepare(
            'SELECT harga FROM layanan WHERE id_layanan = :id_layanan LIMIT 1'
        );
        $serviceCheck->execute([':id_layanan' => $serviceId]);
        $servicePrice = $serviceCheck->fetchColumn();

        if ($servicePrice === false) {
            throw new InvalidArgumentException('The selected service could not be found.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO pesanan (
                id_user,
                id_hewan,
                id_layanan,
                lokasi_penjemputan,
                lokasi_tujuan,
                tanggal_penjemputan,
                waktu_penjemputan,
                catatan_pesanan,
                total_harga
             ) VALUES (
                :id_user,
                :id_hewan,
                :id_layanan,
                :lokasi_penjemputan,
                :lokasi_tujuan,
                :tanggal_penjemputan,
                :waktu_penjemputan,
                :catatan_pesanan,
                :total_harga
             )'
        );
        $statement->execute([
            ':id_user' => $userId,
            ':id_hewan' => $petId,
            ':id_layanan' => $serviceId,
            ':lokasi_penjemputan' => $pickupLocation,
            ':lokasi_tujuan' => $destination,
            ':tanggal_penjemputan' => $pickupDate,
            ':waktu_penjemputan' => ($pickupTime !== null && $pickupTime !== '') ? $pickupTime : null,
            ':catatan_pesanan' => ($notes !== null && $notes !== '') ? $notes : null,
            ':total_harga' => (float) $servicePrice,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find an order with customer, pet, service, and courier display details.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $orderId): ?array
    {
        $statement = $this->pdo->prepare($this->selectWithDetails() . '
            WHERE p.id_pesanan = :id_pesanan
            LIMIT 1'
        );
        $statement->execute([':id_pesanan' => $orderId]);

        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return $order !== false ? $order : null;
    }

    /**
     * List a customer's orders, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByUserId(int $userId): array
    {
        $statement = $this->pdo->prepare($this->selectWithDetails() . '
            WHERE p.id_user = :id_user
            ORDER BY p.id_pesanan DESC'
        );
        $statement->bindValue(':id_user', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * List orders assigned to one courier, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByCourierId(int $courierId): array
    {
        $statement = $this->pdo->prepare($this->selectWithDetails() . '
            WHERE p.id_kurir = :id_kurir
            ORDER BY p.id_pesanan DESC'
        );
        $statement->execute([':id_kurir' => $courierId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * List all orders, optionally filtered by order status.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $status = null): array
    {
        $sql = $this->selectWithDetails();
        $parameters = [];

        if ($status !== null) {
            $this->validateStatus($status);
            $sql .= ' WHERE p.status_pesanan = :status';
            $parameters[':status'] = $status;
        }

        $sql .= ' ORDER BY p.id_pesanan DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Assign an available courier to an order that has not started.
     *
     * The controller can also update the courier's availability to "busy"
     * as part of the same application-level operation.
     */
    public function assignCourier(int $orderId, int $courierId): bool
    {
        $courierCheck = $this->pdo->prepare(
            "SELECT 1
             FROM kurir k
             WHERE k.id_kurir = :id_kurir
               AND k.status_ketersediaan = :status
               AND NOT EXISTS (
                   SELECT 1
                   FROM pesanan active_order
                   WHERE active_order.id_kurir = k.id_kurir
                     AND active_order.status_pesanan IN ('confirmed', 'picked_up', 'in_transit')
               )
             LIMIT 1"
        );
        $courierCheck->execute([
            ':id_kurir' => $courierId,
            ':status' => 'available',
        ]);

        if ($courierCheck->fetchColumn() === false) {
            throw new InvalidArgumentException('The selected courier is not available.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE pesanan
             SET id_kurir = :id_kurir,
                 status_pesanan = :confirmed
             WHERE id_pesanan = :id_pesanan
               AND status_pesanan = :pending'
        );
        $statement->execute([
            ':id_kurir' => $courierId,
            ':confirmed' => 'confirmed',
            ':id_pesanan' => $orderId,
            ':pending' => 'pending',
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Change an order's workflow status.
     */
    public function updateStatus(int $orderId, string $status): bool
    {
        $this->validateStatus($status);

        $statement = $this->pdo->prepare(
            'UPDATE pesanan
             SET status_pesanan = :status
             WHERE id_pesanan = :id_pesanan'
        );
        $statement->execute([
            ':status' => $status,
            ':id_pesanan' => $orderId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Cancel an order only while it is in one of the explicitly allowed states.
     * The status check is part of the UPDATE so a concurrent status change
     * cannot be overwritten by a stale controller read.
     *
     * @param array<int, string> $allowedCurrentStatuses
     */
    public function cancel(int $orderId, array $allowedCurrentStatuses): bool
    {
        $allowedCurrentStatuses = array_values(array_intersect(
            $allowedCurrentStatuses,
            self::ALLOWED_STATUSES
        ));

        if ($orderId <= 0 || $allowedCurrentStatuses === []) {
            return false;
        }

        $placeholders = [];
        $parameters = [
            ':new_status' => 'cancelled',
            ':id_pesanan' => $orderId,
        ];

        foreach ($allowedCurrentStatuses as $index => $allowedStatus) {
            $placeholder = ':allowed_status_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $allowedStatus;
        }

        $statement = $this->pdo->prepare(
            'UPDATE pesanan
             SET status_pesanan = :new_status
             WHERE id_pesanan = :id_pesanan
               AND status_pesanan IN (' . implode(', ', $placeholders) . ')'
        );
        $statement->execute($parameters);

        return $statement->rowCount() > 0;
    }

    private function selectWithDetails(): string
    {
        return 'SELECT
                    p.id_pesanan,
                    p.id_user,
                    p.id_hewan,
                    p.id_kurir,
                    p.id_layanan,
                    p.lokasi_penjemputan,
                    p.lokasi_tujuan,
                    p.tanggal_penjemputan,
                    p.waktu_penjemputan,
                    p.catatan_pesanan,
                    p.status_pesanan,
                    p.total_harga,
                    py.id_pembayaran,
                    py.metode_pembayaran,
                    py.tanggal_pembayaran,
                    py.jumlah_pembayaran,
                    py.status_pembayaran,
                    u.nama AS nama_pelanggan,
                    u.no_telepon AS telepon_pelanggan,
                    h.nama_hewan,
                    h.jenis_hewan,
                    h.catatan_khusus AS catatan_hewan,
                    k_user.nama AS nama_kurir,
                    l.nama_layanan,
                    l.deskripsi AS deskripsi_layanan
                FROM pesanan p
                LEFT JOIN users u ON u.id_user = p.id_user
                LEFT JOIN hewan h ON h.id_hewan = p.id_hewan
                LEFT JOIN kurir k ON k.id_kurir = p.id_kurir
                LEFT JOIN users k_user ON k_user.id_user = k.id_user
                LEFT JOIN layanan l ON l.id_layanan = p.id_layanan
                LEFT JOIN pembayaran py ON py.id_pesanan = p.id_pesanan';
    }

    private function validateStatus(string $status): void
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid order status.');
        }
    }
}
