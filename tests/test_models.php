<?php
declare(strict_types=1);

// Run from the project root:
// C:\php\php.exe tests/test_models.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/PetModel.php';
require_once __DIR__ . '/../app/models/CourierModel.php';
require_once __DIR__ . '/../app/models/ServiceModel.php';
require_once __DIR__ . '/../app/models/OrderModel.php';
require_once __DIR__ . '/../app/models/PaymentModel.php';

function modelTest(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }

    echo "[PASS] {$message}\n";
}

$userModel = new UserModel($pdo);
$petModel = new PetModel($pdo);
$courierModel = new CourierModel($pdo);
$serviceModel = new ServiceModel($pdo);
$orderModel = new OrderModel($pdo);
$paymentModel = new PaymentModel($pdo);

// Every test insert/update is rolled back at the end. No test data remains.
$pdo->beginTransaction();

try {
    $unique = bin2hex(random_bytes(5));

    // Users are needed to test the pet and courier relationships.
    $customerId = $userModel->create(
        'PetRide Test Customer',
        'customer-' . $unique . '@example.test',
        'PetRideTest123!',
        '081234567890'
    );

    $courierUserId = $userModel->create(
        'PetRide Test Courier',
        'courier-' . $unique . '@example.test',
        'PetRideTest123!',
        '081234567891'
    );
    modelTest($customerId > 0 && $courierUserId > 0, 'Test customer and courier users can be created.');

    // PetModel: create, read, list, update, and delete.
    $petId = $petModel->create(
        $customerId,
        'Mochi',
        'Cat',
        'Domestic Shorthair',
        3,
        'Friendly'
    );

    $pet = $petModel->findById($petId);
    modelTest($pet !== null && $pet['nama_hewan'] === 'Mochi', 'PetModel creates and finds a pet.');

    $customerPets = $petModel->findByUserId($customerId);
    modelTest(count($customerPets) === 1, 'PetModel lists pets belonging to a customer.');

    $petUpdated = $petModel->update(
        $petId,
        $customerId,
        'Mochi Updated',
        'Cat',
        'Domestic Shorthair',
        4,
        'Updated notes'
    );
    $updatedPet = $petModel->findById($petId);
    modelTest(
        $petUpdated && $updatedPet !== null && $updatedPet['nama_hewan'] === 'Mochi Updated',
        'PetModel updates a pet owned by the customer.'
    );

    $temporaryPetId = $petModel->create($customerId, 'Temporary', 'Dog');
    modelTest(
        $petModel->delete($temporaryPetId, $customerId),
        'PetModel deletes a pet when it belongs to the supplied customer.'
    );

    // CourierModel: create, read, filter, and change availability.
    $courierId = $courierModel->createForUser($courierUserId);
    $courier = $courierModel->findById($courierId);
    $courierUser = $userModel->findById($courierUserId);
    modelTest(
        $courier !== null
            && $courier['status_ketersediaan'] === 'available'
            && $courierUser !== null
            && $courierUser['role'] === 'courier',
        'CourierModel creates an available courier and sets the linked user role.'
    );

    $courierByUser = $courierModel->findByUserId($courierUserId);
    modelTest($courierByUser !== null, 'CourierModel finds a courier through its linked user.');

    $availableCouriers = $courierModel->getAll('available');
    modelTest(count($availableCouriers) >= 1, 'CourierModel filters couriers by availability.');

    modelTest(
        $courierModel->updateAvailability($courierId, 'busy'),
        'CourierModel updates courier availability.'
    );
    $courierModel->updateAvailability($courierId, 'available');

    // ServiceModel: create, read, list, and update.
    $serviceId = $serviceModel->create(
        'Test Pet Transport',
        'Temporary service for model testing',
        75000
    );

    $service = $serviceModel->findById($serviceId);
    modelTest(
        $service !== null && (float) $service['harga'] === 75000.0,
        'ServiceModel creates and finds a service.'
    );

    $services = $serviceModel->getAll();
    modelTest(count($services) >= 1, 'ServiceModel lists available service records.');

    modelTest(
        $serviceModel->update(
            $serviceId,
            'Updated Test Pet Transport',
            'Updated test description',
            80000
        ),
        'ServiceModel updates a service.'
    );

    // OrderModel: create, read, list, assign a courier, and update status.
    $orderId = $orderModel->create(
        $customerId,
        $petId,
        $serviceId,
        'Test pickup address',
        'Test destination',
        '2026-12-20',
        '10:00'
    );

    $order = $orderModel->findById($orderId);
    modelTest(
        $order !== null
            && $order['status_pesanan'] === 'pending'
            && (float) $order['total_harga'] === 80000.0,
        'OrderModel creates an order using the service price.'
    );

    modelTest(
        count($orderModel->findByUserId($customerId)) === 1,
        'OrderModel lists orders belonging to a customer.'
    );

    modelTest(
        $orderModel->assignCourier($orderId, $courierId),
        'OrderModel assigns an available courier to a pending order.'
    );
    modelTest(
        $courierModel->hasActiveAssignments($courierId),
        'CourierModel detects an unfinished assigned delivery.'
    );

    modelTest(
        count($orderModel->findByCourierId($courierId)) === 1,
        'OrderModel lists orders assigned to a courier.'
    );

    modelTest(
        $orderModel->updateStatus($orderId, 'in_transit'),
        'OrderModel updates an order status.'
    );

    $inTransitOrders = $orderModel->getAll('in_transit');
    $inTransitIds = array_map(
        'strval',
        array_column($inTransitOrders, 'id_pesanan')
    );
    modelTest(
        in_array((string) $orderId, $inTransitIds, true),
        'OrderModel filters orders by status.'
    );

    modelTest(
        $orderModel->cancel($orderId, ['in_transit'])
            && $orderModel->findById($orderId)['status_pesanan'] === 'cancelled',
        'OrderModel atomically cancels an order only from an allowed current status.'
    );
    modelTest(
        !$orderModel->cancel($orderId, ['pending', 'confirmed'])
            && $orderModel->findById($orderId)['status_pesanan'] === 'cancelled',
        'OrderModel does not overwrite a terminal status during a later cancellation attempt.'
    );
    modelTest(
        !$courierModel->hasActiveAssignments($courierId),
        'CourierModel no longer counts a completed or cancelled order as active.'
    );

    // PaymentModel: create, read, list, and update status.
    $paymentId = $paymentModel->createForOrder($orderId, 'Bank transfer (demo)');
    $payment = $paymentModel->findById($paymentId);

    modelTest(
        $payment !== null
            && $payment['status_pembayaran'] === 'pending'
            && (float) $payment['jumlah_pembayaran'] === 80000.0,
        'PaymentModel creates a pending payment using the order total.'
    );

    modelTest(
        $paymentModel->findByOrderId($orderId) !== null,
        'PaymentModel finds the payment associated with an order.'
    );

    modelTest(
        $paymentModel->updateStatus($paymentId, 'paid'),
        'PaymentModel updates payment status.'
    );

    $paidPayments = $paymentModel->getAll('paid');
    $paidPaymentIds = array_map(
        'strval',
        array_column($paidPayments, 'id_pembayaran')
    );
    modelTest(
        in_array((string) $paymentId, $paidPaymentIds, true),
        'PaymentModel filters payments by status.'
    );

    $paidPayment = $paymentModel->findById($paymentId);
    modelTest(
        $paidPayment !== null && $paidPayment['tanggal_pembayaran'] !== null,
        'PaymentModel records a payment date when a payment becomes paid.'
    );

    $pdo->rollBack();

    echo "\nAll PetRide model tests passed. Test data was rolled back.\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "Model test failed: " . $error->getMessage() . PHP_EOL);
    exit(1);
}
