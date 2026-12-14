<?php
declare(strict_types=1);

// Run from the project root:
// C:\php\php.exe tests/test_controllers.php

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/PetModel.php';
require_once __DIR__ . '/../app/models/CourierModel.php';
require_once __DIR__ . '/../app/models/ServiceModel.php';
require_once __DIR__ . '/../app/models/OrderModel.php';
require_once __DIR__ . '/../app/models/PaymentModel.php';

require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/PetController.php';
require_once __DIR__ . '/../app/controllers/CourierController.php';
require_once __DIR__ . '/../app/controllers/ServiceController.php';
require_once __DIR__ . '/../app/controllers/OrderController.php';
require_once __DIR__ . '/../app/controllers/PaymentController.php';
require_once __DIR__ . '/../app/controllers/DatabaseController.php';

function controllerTest(bool $condition, string $message): void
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

$petController = new PetController($petModel);
$courierController = new CourierController($courierModel, $userModel);
$serviceController = new ServiceController($serviceModel);
$orderController = new OrderController($orderModel, $courierModel, $pdo);
$paymentController = new PaymentController($paymentModel, $orderModel);
$databaseController = new DatabaseController($pdo);

$pdo->beginTransaction();

try {
    $unique = bin2hex(random_bytes(5));

    // Set up test accounts. UserModel creates each account as a customer.
    $adminId = $userModel->create(
        'PetRide Test Admin',
        'admin-' . $unique . '@example.test',
        'PetRideTest123!'
    );

    $customerId = $userModel->create(
        'PetRide Test Customer',
        'customer-' . $unique . '@example.test',
        'PetRideTest123!'
    );

    $courierUserId = $userModel->create(
        'PetRide Test Courier',
        'courier-' . $unique . '@example.test',
        'PetRideTest123!'
    );

    $roleUpdate = $pdo->prepare(
        "UPDATE users SET role = 'admin' WHERE id_user = :id_user"
    );
    $roleUpdate->execute([':id_user' => $adminId]);

    $admin = ['id_user' => $adminId, 'role' => 'admin'];
    $customer = ['id_user' => $customerId, 'role' => 'customer'];

    controllerTest(
        $serviceController->create($customer, [
            'name' => 'Not Allowed Service',
            'description' => 'Should be rejected',
            'price' => 10000,
        ])['http_status'] === 403,
        'Non-admin users cannot create services.'
    );

    // ServiceController.
    $serviceResult = $serviceController->create($admin, [
        'name' => 'Controller Test Transport',
        'description' => 'Temporary service used by automated tests',
        'price' => 85000,
    ]);
    controllerTest($serviceResult['http_status'] === 201, 'Admin can create a service.');

    $serviceId = (int) $serviceResult['data']['service_id'];
    controllerTest(
        count($serviceController->getAll()['data']['services']) >= 1,
        'Service catalogue can be read.'
    );

    // PetController.
    $petResult = $petController->create($customer, [
        'pet_name' => 'Controller Test Pet',
        'pet_type' => 'Cat',
        'breed' => 'Domestic Shorthair',
        'age' => 2,
        'notes' => 'Temporary test pet',
    ]);
    controllerTest($petResult['http_status'] === 201, 'Customer can create a pet.');

    $petId = (int) $petResult['data']['pet_id'];
    $savedPet = $petModel->findById($petId);
    controllerTest(
        $savedPet !== null && (int) $savedPet['umur'] === 2,
        'Pet age is saved and returned from the database.'
    );
    controllerTest(
        count($petController->listMine($customer)['data']['pets']) === 1,
        'Customer can list their own pets.'
    );

    $otherCustomer = ['id_user' => $courierUserId, 'role' => 'customer'];
    controllerTest(
        $petController->update($otherCustomer, $petId, [
            'pet_name' => 'Attempted Update',
            'pet_type' => 'Cat',
        ])['http_status'] === 404,
        'A customer cannot update another customer’s pet.'
    );

    // CourierController.
    $courierResult = $courierController->create($admin, [
        'user_id' => $courierUserId,
    ]);
    controllerTest($courierResult['http_status'] === 201, 'Admin can register an existing user as a courier.');

    $courierId = (int) $courierResult['data']['courier_id'];
    $courier = ['id_user' => $courierUserId, 'role' => 'courier'];

    controllerTest(
        $courierController->myProfile($courier)['success'],
        'Courier can view their own courier profile.'
    );

    controllerTest(
        $courierController->updateAvailability($courier, $courierId, [
            'status' => 'busy',
        ])['http_status'] === 422,
        'Couriers cannot manually set their status to busy.'
    );
    controllerTest(
        $courierController->updateAvailability($courier, $courierId, [
            'status' => 'unavailable',
        ])['success']
        && $courierController->updateAvailability($courier, $courierId, [
            'status' => 'available',
        ])['success'],
        'Couriers can set their own availability while they have no active deliveries.'
    );

    controllerTest(
        $courierController->updateAvailability($courier, $courierId + 9999, [
            'status' => 'available',
        ])['http_status'] === 403,
        'Courier cannot update another courier profile.'
    );

    $courierController->updateAvailability($admin, $courierId, [
        'status' => 'available',
    ]);

    // OrderController.
    $orderResult = $orderController->create($customer, [
        'pet_id' => $petId,
        'service_id' => $serviceId,
        'pickup_location' => 'Test pickup address',
        'destination' => 'Test destination',
        'pickup_date' => '2026-12-20',
        'pickup_time' => '10:00',
        'notes' => 'Please handle gently.',
    ]);
    controllerTest($orderResult['http_status'] === 201, 'Customer can create an order for their own pet.');

    $orderId = (int) $orderResult['data']['order_id'];
    $createdOrder = $orderModel->findById($orderId);
    controllerTest(
        $createdOrder !== null
            && $createdOrder['waktu_penjemputan'] === '10:00'
            && $createdOrder['catatan_pesanan'] === 'Please handle gently.',
        'Booking saves pickup time and additional notes.'
    );
    $customerOrderList = $orderController->myOrders($customer);
    controllerTest(
        count($customerOrderList['data']['orders']) === 1
            && (int) $customerOrderList['data']['orders'][0]['id_pesanan'] === $orderId
            && (float) $customerOrderList['data']['orders'][0]['total_harga'] === 85000.0
            && (int) $customerOrderList['data']['customer_id'] === $customerId
            && (int) $customerOrderList['data']['orders_count'] === 1,
        'Customer order list returns the correct account ID, count, booking, and saved price.'
    );

    $secondCustomerId = $userModel->create(
        'Second Test Customer',
        'second-customer-' . $unique . '@example.test',
        'PetRideTest123!'
    );
    $secondPetId = $petModel->create($secondCustomerId, 'Second Customer Pet', 'Dog');
    $secondCustomerOrderId = $orderModel->create(
        $secondCustomerId,
        $secondPetId,
        $serviceId,
        'Second customer pickup',
        'Second customer destination',
        '2026-12-21',
        '11:30'
    );
    $secondCustomer = ['id_user' => $secondCustomerId, 'role' => 'customer'];
    controllerTest(
        count($orderController->myOrders($customer)['data']['orders']) === 1
            && count($orderController->myOrders($secondCustomer)['data']['orders']) === 1,
        'Each customer dashboard receives only orders belonging to its own account.'
    );

    controllerTest(
        $orderController->assignCourier($admin, $orderId, $courierId)['success'],
        'Admin can assign an available courier to an order.'
    );
    controllerTest(
        $orderController->assignCourier($admin, $secondCustomerOrderId, $courierId)['http_status'] === 422
            && $orderModel->findById($secondCustomerOrderId)['status_pesanan'] === 'pending',
        'A courier with an unfinished delivery cannot be assigned another active order.'
    );
    controllerTest(
        $courierModel->findById($courierId)['status_ketersediaan'] === 'busy',
        'An assigned courier is automatically marked busy.'
    );

    $courierOrders = $orderController->assignedToMe($courier);
    controllerTest(
        $courierOrders['success'] && count($courierOrders['data']['orders']) === 1,
        'Courier can view orders assigned to them.'
    );

    controllerTest(
        $courierController->updateAvailability($courier, $courierId, [
            'status' => 'available',
        ])['http_status'] === 409,
        'A courier cannot change availability while an order is active.'
    );

    controllerTest(
        $orderController->updateStatus($courier, $orderId, 'in_transit')['http_status'] === 409,
        'Couriers cannot skip pickup and delivery progression steps.'
    );
    controllerTest(
        $orderController->updateStatus($courier, $orderId, 'picked_up')['success'],
        'Assigned courier can confirm pet pickup.'
    );
    controllerTest(
        $orderController->updateStatus($courier, $orderId, 'in_transit')['success'],
        'Assigned courier can start delivery after pickup.'
    );
    controllerTest(
        $orderController->updateStatus($courier, $orderId, 'completed')['success'],
        'Assigned courier can complete an order after delivery starts.'
    );

    $courierAfterCompletion = $courierModel->findById($courierId);
    controllerTest(
        $courierAfterCompletion !== null
            && $courierAfterCompletion['status_ketersediaan'] === 'available',
        'Courier becomes available again after completing an order.'
    );

    controllerTest(
        $orderController->updateStatus($admin, $orderId, 'cancelled')['http_status'] === 409
            && $orderModel->findById($orderId)['status_pesanan'] === 'completed',
        'Admins cannot cancel an order after it has been completed.'
    );

    controllerTest(
        $orderController->updateStatus($customer, $secondCustomerOrderId, 'cancelled')['http_status'] === 403
            && $orderModel->findById($secondCustomerOrderId)['status_pesanan'] === 'pending',
        'Customers cannot cancel another customer’s booking.'
    );

    $customerCancelOrderId = $orderModel->create(
        $customerId,
        $petId,
        $serviceId,
        'Customer cancel pickup',
        'Customer cancel destination',
        '2026-12-22',
        '12:00'
    );
    controllerTest(
        $orderController->updateStatus($customer, $customerCancelOrderId, 'cancelled')['success']
            && $orderModel->findById($customerCancelOrderId)['status_pesanan'] === 'cancelled',
        'Customers can cancel their own pending bookings.'
    );

    $adminOverrideOrderId = $orderModel->create(
        $customerId,
        $petId,
        $serviceId,
        'Admin override pickup',
        'Admin override destination',
        '2026-12-23',
        '13:00'
    );
    controllerTest(
        $orderController->assignCourier($admin, $adminOverrideOrderId, $courierId)['success'],
        'Admin can assign a courier before testing an override cancellation.'
    );
    controllerTest(
        $orderController->updateStatus($customer, $adminOverrideOrderId, 'cancelled')['http_status'] === 403,
        'Customers cannot cancel a booking after a courier has been assigned.'
    );
    controllerTest(
        $orderController->updateStatus($courier, $adminOverrideOrderId, 'picked_up')['success']
        && $orderController->updateStatus($courier, $adminOverrideOrderId, 'in_transit')['success'],
        'Assigned courier can progress the admin-override test trip.'
    );
    controllerTest(
        $orderController->updateStatus($admin, $adminOverrideOrderId, 'cancelled')['success']
            && $orderModel->findById($adminOverrideOrderId)['status_pesanan'] === 'cancelled',
        'Admin can override-cancel an unfinished trip after it has started.'
    );
    $courierAfterAdminCancellation = $courierModel->findById($courierId);
    controllerTest(
        $courierAfterAdminCancellation !== null
            && $courierAfterAdminCancellation['status_ketersediaan'] === 'available',
        'Assigned courier is released after an admin cancellation.'
    );

    controllerTest(
        $orderController->updateStatus($admin, $adminOverrideOrderId, 'cancelled')['http_status'] === 409,
        'An already-cancelled order cannot be cancelled a second time.'
    );

    // PaymentController.
    controllerTest(
        $paymentController->createForOrder($customer, $orderId, [
            'payment_method' => 'Card payment',
        ])['http_status'] === 422,
        'Payment creation rejects unsupported demo payment methods.'
    );
    controllerTest(
        $paymentController->createForOrder($customer, $secondCustomerOrderId, [
            'payment_method' => 'Bank transfer (demo)',
        ])['http_status'] === 403,
        'Customers cannot create payments for another customer’s booking.'
    );
    controllerTest(
        $paymentController->createForOrder($customer, $customerCancelOrderId, [
            'payment_method' => 'Bank transfer (demo)',
        ])['http_status'] === 409,
        'Cancelled bookings cannot receive payment records.'
    );

    $paymentResult = $paymentController->createForOrder($customer, $orderId, [
        'payment_method' => 'Bank transfer (demo)',
    ]);
    controllerTest($paymentResult['http_status'] === 201, 'Customer can create a payment for their own order.');

    $paymentId = (int) $paymentResult['data']['payment_id'];
    controllerTest(
        $paymentController->createForOrder($customer, $orderId, [
            'payment_method' => 'Cash on delivery',
        ])['http_status'] === 409,
        'Each booking can have only one payment record.'
    );
    controllerTest(
        $paymentController->showForOrder($customer, $orderId)['success'],
        'Customer can view the payment for their own order.'
    );

    controllerTest(
        $paymentController->updateStatus($customer, $paymentId, 'paid')['http_status'] === 403,
        'Customers cannot change payment status.'
    );

    controllerTest(
        $paymentController->updateStatus($admin, $paymentId, 'paid')['success'],
        'Admin can update payment status.'
    );

    $customerOrderAfterPayment = $orderController->myOrders($customer)['data']['orders'][0];
    controllerTest(
        (int) $customerOrderAfterPayment['id_pembayaran'] === $paymentId
            && $customerOrderAfterPayment['metode_pembayaran'] === 'Bank transfer (demo)'
            && $customerOrderAfterPayment['status_pembayaran'] === 'paid'
            && (float) $customerOrderAfterPayment['jumlah_pembayaran'] === 85000.0,
        'Customer booking list includes payment method, status, and amount.'
    );

    $paidPayments = $paymentController->listAll($admin, 'paid')['data']['payments'];
    $paidPaymentIds = array_map(
        'strval',
        array_column($paidPayments, 'id_pembayaran')
    );
    $listedPayment = null;
    foreach ($paidPayments as $listedRow) {
        if ((int) $listedRow['id_pembayaran'] === $paymentId) {
            $listedPayment = $listedRow;
            break;
        }
    }
    controllerTest(
        in_array((string) $paymentId, $paidPaymentIds, true)
            && $listedPayment !== null
            && $listedPayment['nama_pelanggan'] === 'PetRide Test Customer',
        'Admin can list payments filtered by status with the associated customer name.'
    );

    // DatabaseController.
    $customerDirectory = $databaseController->getCustomerDirectory($admin);
    controllerTest(
        $customerDirectory['success']
            && $customerDirectory['data']['customer_count'] >= 2,
        'Admin can view the live customer directory.'
    );

    $directoryRows = $customerDirectory['data']['customers'];
    $directoryCustomer = null;
    foreach ($directoryRows as $directoryRow) {
        if ((int) $directoryRow['id_user'] === $customerId) {
            $directoryCustomer = $directoryRow;
            break;
        }
    }
    controllerTest(
        $directoryCustomer !== null
            && $directoryCustomer['nama'] === 'PetRide Test Customer'
            && $directoryCustomer['email'] === 'customer-' . $unique . '@example.test'
            && (int) $directoryCustomer['booking_count'] === 3
            && !array_key_exists('password', $directoryCustomer)
            && !array_key_exists('alamat', $directoryCustomer),
        'Customer directory shows contact details and booking count without private account fields.'
    );

    $courierInDirectory = array_filter(
        $directoryRows,
        static fn (array $row): bool => (int) $row['id_user'] === $courierUserId
    );
    controllerTest(
        count($courierInDirectory) === 0,
        'Admin customer directory excludes courier accounts.'
    );
    controllerTest(
        $databaseController->getCustomerDirectory($customer)['http_status'] === 403,
        'Non-admin users cannot view the customer directory.'
    );

    $overview = $databaseController->getOverview($admin);
    controllerTest(
        $overview['success'] && $overview['data']['table_count'] === 6,
        'Admin can view the six-table database overview.'
    );

    $usersTable = $databaseController->getTableData($admin, 'users');
    controllerTest(
        $usersTable['success']
            && count($usersTable['data']['rows']) >= 3
            && !in_array('password', $usersTable['data']['columns'], true),
        'Database viewer returns user rows without password hashes.'
    );

    controllerTest(
        $databaseController->getOverview($customer)['http_status'] === 403,
        'Non-admin users cannot access the database viewer.'
    );

    controllerTest(
        $databaseController->getTableData($admin, 'sqlite_master')['http_status'] === 404,
        'Database viewer rejects tables outside its allowlist.'
    );

    controllerTest(
        $databaseController->deleteRecord($customer, 'hewan', $petId)['http_status'] === 403,
        'Non-admin users cannot delete records through the database viewer.'
    );
    controllerTest(
        $databaseController->deleteRecord($admin, 'users', $adminId)['http_status'] === 403,
        'Administrator accounts are protected from deletion.'
    );
    controllerTest(
        $databaseController->deleteRecord($admin, 'hewan', $petId)['http_status'] === 409,
        'A pet used by an order cannot be deleted.'
    );
    controllerTest(
        $databaseController->deleteRecord($admin, 'layanan', $serviceId)['http_status'] === 409,
        'A service used by an order cannot be deleted.'
    );
    controllerTest(
        $databaseController->deleteRecord($admin, 'users', $customerId)['http_status'] === 409,
        'An account with booking history cannot be deleted.'
    );

    $unusedPetId = $petModel->create($customerId, 'Unused Test Pet', 'Cat');
    controllerTest(
        $databaseController->deleteRecord($admin, 'hewan', $unusedPetId)['success']
            && $petModel->findById($unusedPetId) === null,
        'Admin can delete an unused pet.'
    );

    $unusedServiceId = $serviceModel->create('Unused Test Service', 'Safe to remove', 25000);
    controllerTest(
        $databaseController->deleteRecord($admin, 'layanan', $unusedServiceId)['success']
            && $serviceModel->findById($unusedServiceId) === null,
        'Admin can delete a service that no order uses.'
    );

    $temporaryUserId = $userModel->create(
        'Temporary Delete Test',
        'delete-' . $unique . '@example.test',
        'PetRideTest123!'
    );
    $temporaryPetId = $petModel->create($temporaryUserId, 'Temporary Pet', 'Dog');
    controllerTest(
        $databaseController->deleteRecord($admin, 'users', $temporaryUserId)['success']
            && $userModel->findById($temporaryUserId) === null
            && $petModel->findById($temporaryPetId) === null,
        'Admin can delete an unused account and its linked pets.'
    );

    controllerTest(
        $databaseController->deleteRecord($admin, 'payments', 1)['http_status'] === 403,
        'Payment records cannot be deleted through the database viewer.'
    );

    $temporaryCourierUserId = $userModel->create(
        'Temporary Courier Profile Test',
        'courier-delete-' . $unique . '@example.test',
        'PetRideTest123!'
    );
    $temporaryCourierId = $courierModel->createForUser($temporaryCourierUserId);
    controllerTest(
        $databaseController->deleteRecord($admin, 'kurir', $temporaryCourierId)['success']
            && $courierModel->findById($temporaryCourierId) === null
            && $userModel->findById($temporaryCourierUserId) !== null,
        'Admin can remove a courier profile without deleting the user account.'
    );

    $pdo->rollBack();

    echo "\nAll controller tests passed. Test data was rolled back.\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'Controller test failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
