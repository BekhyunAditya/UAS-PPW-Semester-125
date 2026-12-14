<?php
declare(strict_types=1);

/**
 * Handles payment records for PetRide orders.
 *
 * The payments table allows one payment record per order.
 */
class PaymentModel
{
    private PDO $pdo;

    private const ALLOWED_STATUSES = [
        'pending',
        'paid',
        'failed',
        'refunded',
    ];

    private const ALLOWED_METHODS = [
        'Cash on delivery',
        'Bank transfer (demo)',
        'E-wallet (demo)',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create a pending payment for an order.
     *
     * The amount is read from the order record so the browser cannot choose
     * or alter the payment amount.
     */
    public function createForOrder(int $orderId, string $paymentMethod): int
    {
        $paymentMethod = trim($paymentMethod);

        if ($orderId <= 0) {
            throw new InvalidArgumentException('A valid order ID is required.');
        }

        if (!in_array($paymentMethod, self::ALLOWED_METHODS, true)) {
            throw new InvalidArgumentException('Choose one of the available demo payment methods.');
        }

        $orderCheck = $this->pdo->prepare(
            'SELECT total_harga
             FROM pesanan
             WHERE id_pesanan = :id_pesanan
             LIMIT 1'
        );
        $orderCheck->execute([':id_pesanan' => $orderId]);
        $amount = $orderCheck->fetchColumn();

        if ($amount === false) {
            throw new InvalidArgumentException('The selected order could not be found.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO pembayaran (
                id_pesanan,
                metode_pembayaran,
                jumlah_pembayaran,
                status_pembayaran
             ) VALUES (
                :id_pesanan,
                :metode_pembayaran,
                :jumlah_pembayaran,
                :status_pembayaran
             )'
        );
        $statement->execute([
            ':id_pesanan' => $orderId,
            ':metode_pembayaran' => $paymentMethod,
            ':jumlah_pembayaran' => (float) $amount,
            ':status_pembayaran' => 'pending',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find a payment by payment ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $paymentId): ?array
    {
        $statement = $this->pdo->prepare($this->selectWithOrderDetails() . '
            WHERE py.id_pembayaran = :id_pembayaran
            LIMIT 1'
        );
        $statement->execute([':id_pembayaran' => $paymentId]);

        $payment = $statement->fetch(PDO::FETCH_ASSOC);

        return $payment !== false ? $payment : null;
    }

    /**
     * Find the payment record belonging to an order.
     *
     * @return array<string, mixed>|null
     */
    public function findByOrderId(int $orderId): ?array
    {
        $statement = $this->pdo->prepare($this->selectWithOrderDetails() . '
            WHERE py.id_pesanan = :id_pesanan
            LIMIT 1'
        );
        $statement->execute([':id_pesanan' => $orderId]);

        $payment = $statement->fetch(PDO::FETCH_ASSOC);

        return $payment !== false ? $payment : null;
    }

    /**
     * List all payments, optionally filtered by payment status.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $status = null): array
    {
        $sql = $this->selectWithOrderDetails();
        $parameters = [];

        if ($status !== null) {
            $this->validateStatus($status);
            $sql .= ' WHERE py.status_pembayaran = :status';
            $parameters[':status'] = $status;
        }

        $sql .= ' ORDER BY py.id_pembayaran DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update a payment status.
     *
     * When marked as paid, the payment date is set automatically if it has
     * not already been recorded.
     */
    public function updateStatus(int $paymentId, string $status): bool
    {
        $this->validateStatus($status);

        $statement = $this->pdo->prepare(
            'UPDATE pembayaran
             SET status_pembayaran = :status,
                 tanggal_pembayaran = CASE
                     WHEN :paid_status = :paid_value
                     THEN COALESCE(tanggal_pembayaran, CURRENT_TIMESTAMP)
                     ELSE tanggal_pembayaran
                 END
             WHERE id_pembayaran = :id_pembayaran'
        );
        $statement->execute([
            ':status' => $status,
            ':paid_status' => $status,
            ':paid_value' => 'paid',
            ':id_pembayaran' => $paymentId,
        ]);

        return $statement->rowCount() > 0;
    }

    private function selectWithOrderDetails(): string
    {
        return 'SELECT
                    py.id_pembayaran,
                    py.id_pesanan,
                    py.metode_pembayaran,
                    py.tanggal_pembayaran,
                    py.jumlah_pembayaran,
                    py.status_pembayaran,
                    p.id_user,
                    u.nama AS nama_pelanggan,
                    p.total_harga,
                    p.status_pesanan
                FROM pembayaran py
                INNER JOIN pesanan p ON p.id_pesanan = py.id_pesanan
                INNER JOIN users u ON u.id_user = p.id_user';
    }

    private function validateStatus(string $status): void
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid payment status.');
        }
    }
}
