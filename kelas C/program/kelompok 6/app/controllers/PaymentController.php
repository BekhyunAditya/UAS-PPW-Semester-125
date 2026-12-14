<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

/**
 * Handles payment records associated with PetRide orders.
 */
class PaymentController extends BaseController
{
    private PaymentModel $payments;
    private OrderModel $orders;

    public function __construct(PaymentModel $payments, OrderModel $orders)
    {
        $this->payments = $payments;
        $this->orders = $orders;
    }

    /**
     * Create a pending payment for one of the signed-in customer's orders.
     *
     * Expected input: payment_method.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createForOrder(array $actor, int $orderId, array $input): array
    {
        $denied = $this->authorize($actor, ['customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $orderId = $this->positiveInteger($orderId, 'Order ID');
            $order = $this->orders->findById($orderId);

            if ($order === null) {
                return $this->failure('Order not found.', 404);
            }

            if ((int) $order['id_user'] !== (int) $actor['id_user']) {
                return $this->failure('You can only create payments for your own orders.', 403);
            }

            if (($order['status_pesanan'] ?? '') === 'cancelled') {
                return $this->failure('A cancelled booking cannot receive a payment record.', 409);
            }

            $paymentId = $this->payments->createForOrder(
                $orderId,
                trim((string) ($input['payment_method'] ?? ''))
            );

            return $this->success('Payment record created successfully.', [
                'payment_id' => $paymentId,
                'order_id' => $orderId,
            ], 201);
        } catch (Throwable $error) {
            if ($error instanceof PDOException && $error->getCode() === '23000') {
                return $this->failure('A payment record already exists for this order.', 409);
            }
            return $this->handleException($error, 'payment create');
        }
    }

    /**
     * View a payment record for one of the customer's own orders or as admin.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function showForOrder(array $actor, int $orderId): array
    {
        $denied = $this->authorize($actor, ['admin', 'customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $orderId = $this->positiveInteger($orderId, 'Order ID');
            $order = $this->orders->findById($orderId);

            if ($order === null) {
                return $this->failure('Order not found.', 404);
            }

            if (($actor['role'] ?? '') === 'customer'
                && (int) $order['id_user'] !== (int) $actor['id_user']) {
                return $this->failure('You can only view payments for your own orders.', 403);
            }

            $payment = $this->payments->findByOrderId($orderId);

            if ($payment === null) {
                return $this->failure('No payment record exists for this order.', 404);
            }

            return $this->success('Payment retrieved successfully.', [
                'payment' => $payment,
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'payment view');
        }
    }

    /**
     * List payments. Admin access only.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function listAll(array $actor, ?string $status = null): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            return $this->success('Payments retrieved successfully.', [
                'payments' => $this->payments->getAll($status),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'payment list');
        }
    }

    /**
     * Update a payment status. Admin access only.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function updateStatus(array $actor, int $paymentId, string $status): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $paymentId = $this->positiveInteger($paymentId, 'Payment ID');

            if (!$this->payments->updateStatus($paymentId, trim($status))) {
                return $this->failure('Payment not found or status was not changed.', 404);
            }

            return $this->success('Payment status updated successfully.', [
                'payment_id' => $paymentId,
                'status' => trim($status),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'payment status update');
        }
    }
}
