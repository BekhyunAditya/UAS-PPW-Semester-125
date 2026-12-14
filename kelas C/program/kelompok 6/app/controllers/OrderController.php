<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/CourierModel.php';

/**
 * Coordinates PetRide booking and delivery workflow actions.
 */
class OrderController extends BaseController
{
    private OrderModel $orders;
    private CourierModel $couriers;
    private PDO $pdo;

    private const COURIER_STATUSES = [
        'picked_up',
        'in_transit',
        'completed',
    ];

    private const CUSTOMER_STATUSES = [
        'cancelled',
    ];

    public function __construct(OrderModel $orders, CourierModel $couriers, PDO $pdo)
    {
        $this->orders = $orders;
        $this->couriers = $couriers;
        $this->pdo = $pdo;
    }

    /**
     * Create a booking for a customer's own pet.
     *
     * Expected input: pet_id, service_id, pickup_location, destination,
     * pickup_date, with optional pickup_time and notes.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function create(array $actor, array $input): array
    {
        $denied = $this->authorize($actor, ['customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $orderId = $this->orders->create(
                (int) $actor['id_user'],
                $this->positiveInteger($input['pet_id'] ?? null, 'Pet ID'),
                $this->positiveInteger($input['service_id'] ?? null, 'Service ID'),
                trim((string) ($input['pickup_location'] ?? '')),
                trim((string) ($input['destination'] ?? '')),
                trim((string) ($input['pickup_date'] ?? '')),
                isset($input['pickup_time']) ? (string) $input['pickup_time'] : null,
                isset($input['notes']) ? (string) $input['notes'] : null
            );

            return $this->success('Your transportation order has been created.', [
                'order_id' => $orderId,
                'customer_id' => (int) $actor['id_user'],
            ], 201);
        } catch (Throwable $error) {
            return $this->handleException($error, 'order create');
        }
    }

    /**
     * List the signed-in customer's orders.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function myOrders(array $actor): array
    {
        $denied = $this->authorize($actor, ['customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $customerId = (int) $actor['id_user'];
            $orders = $this->orders->findByUserId($customerId);

            return $this->success('Your orders were retrieved successfully.', [
                'customer_id' => $customerId,
                'orders_count' => count($orders),
                'orders' => $orders,
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'customer order list');
        }
    }

    /**
     * List orders assigned to the signed-in courier.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function assignedToMe(array $actor): array
    {
        $denied = $this->authorize($actor, ['courier']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $courier = $this->couriers->findByUserId((int) $actor['id_user']);

            if ($courier === null) {
                return $this->failure('Courier profile not found.', 404);
            }

            return $this->success('Assigned orders retrieved successfully.', [
                'orders' => $this->orders->findByCourierId((int) $courier['id_kurir']),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'courier order list');
        }
    }

    /**
     * List every order. Admin access only.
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
            return $this->success('Orders retrieved successfully.', [
                'orders' => $this->orders->getAll($status),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'admin order list');
        }
    }

    /**
     * Assign an available courier to an order. Admin access only.
     *
     * The order assignment and courier availability change happen in one
     * transaction so the two records cannot be left half-updated.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function assignCourier(array $actor, int $orderId, int $courierId): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        try {
            $orderId = $this->positiveInteger($orderId, 'Order ID');
            $courierId = $this->positiveInteger($courierId, 'Courier ID');

            if ($ownsTransaction) {
                $this->pdo->beginTransaction();
            }

            if (!$this->orders->assignCourier($orderId, $courierId)) {
                if ($ownsTransaction && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                return $this->failure('Order not found or it can no longer be assigned.', 409);
            }

            if (!$this->couriers->updateAvailability($courierId, 'busy')) {
                throw new RuntimeException('Courier availability could not be updated.');
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $this->success('Courier assigned successfully.', [
                'order_id' => $orderId,
                'courier_id' => $courierId,
                'order_status' => 'confirmed',
                'courier_status' => 'busy',
            ]);
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return $this->handleException($error, 'courier assignment');
        }
    }

    /**
     * Update an order status according to the actor's role.
     *
     * Admins can set any status supported by the model. Couriers can update
     * only their own assigned orders. Customers can cancel only their own
     * orders while they are still pending.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function updateStatus(array $actor, int $orderId, string $status): array
    {
        $denied = $this->authorize($actor, ['admin', 'courier', 'customer']);
        if ($denied !== null) {
            return $denied;
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        try {
            $orderId = $this->positiveInteger($orderId, 'Order ID');
            $status = trim($status);
            $order = $this->orders->findById($orderId);

            if ($order === null) {
                return $this->failure('Order not found.', 404);
            }

            $role = (string) $actor['role'];

            if ($role === 'courier') {
                $courier = $this->couriers->findByUserId((int) $actor['id_user']);

                if ($courier === null || (int) $order['id_kurir'] !== (int) $courier['id_kurir']) {
                    return $this->failure('You can only update orders assigned to you.', 403);
                }

                if (!in_array($status, self::COURIER_STATUSES, true)) {
                    return $this->failure('Couriers cannot set that order status.', 403);
                }

                $nextCourierStatus = [
                    'confirmed' => 'picked_up',
                    'picked_up' => 'in_transit',
                    'in_transit' => 'completed',
                ][$order['status_pesanan']] ?? null;

                if ($status !== $nextCourierStatus) {
                    return $this->failure('Update the delivery in order: confirm pickup, start delivery, then mark it completed.', 409);
                }
            }

            $allowedCancellationStates = [];

            if ($role === 'customer') {
                if ((int) $order['id_user'] !== (int) $actor['id_user']) {
                    return $this->failure('You can only update your own orders.', 403);
                }

                if (!in_array($status, self::CUSTOMER_STATUSES, true)
                    || $order['status_pesanan'] !== 'pending') {
                    return $this->failure('Customers can only cancel their own pending orders.', 403);
                }

                $allowedCancellationStates = ['pending'];
            }

            if ($role === 'admin' && $status === 'cancelled') {
                // Admin override: cancel any order that has not been completed.
                $allowedCancellationStates = ['pending', 'confirmed', 'picked_up', 'in_transit'];
            }

            if ($ownsTransaction) {
                $this->pdo->beginTransaction();
            }

            $updated = $status === 'cancelled'
                ? $this->orders->cancel($orderId, $allowedCancellationStates)
                : $this->orders->updateStatus($orderId, $status);

            if (!$updated) {
                if ($ownsTransaction && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                return $this->failure(
                    'This order has already been completed or cancelled, or its status changed. Refresh the order list and try again.',
                    409
                );
            }

            // Release a courier after an order is completed or cancelled.
            if (in_array($status, ['completed', 'cancelled'], true)
                && $order['id_kurir'] !== null) {
                $this->couriers->updateAvailability((int) $order['id_kurir'], 'available');
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $this->success('Order status updated successfully.', [
                'order_id' => $orderId,
                'status' => $status,
            ]);
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return $this->handleException($error, 'order status update');
        }
    }
}
