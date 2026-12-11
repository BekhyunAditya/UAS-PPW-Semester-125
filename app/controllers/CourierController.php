<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/CourierModel.php';
require_once __DIR__ . '/../models/UserModel.php';

/**
 * Handles courier profiles and courier availability.
 */
class CourierController extends BaseController
{
    private CourierModel $couriers;
    private UserModel $users;

    public function __construct(CourierModel $couriers, UserModel $users)
    {
        $this->couriers = $couriers;
        $this->users = $users;
    }

    /**
     * List all couriers. Admin access only.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function listAll(array $actor): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            return $this->success('Couriers retrieved successfully.', [
                'couriers' => $this->couriers->getAll(),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'courier list');
        }
    }

    /**
     * Register an existing customer account as a courier. Admin access only.
     *
     * Expected input: user_id.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function create(array $actor, array $input): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $userId = $this->positiveInteger($input['user_id'] ?? null, 'User ID');
            $user = $this->users->findById($userId);

            if ($user === null) {
                return $this->failure('The selected user does not exist.', 404);
            }

            if ($user['role'] === 'admin') {
                return $this->failure('An administrator cannot be registered as a courier.', 422);
            }

            $courierId = $this->couriers->createForUser($userId);

            return $this->success('Courier profile created successfully.', [
                'courier_id' => $courierId,
                'user_id' => $userId,
            ], 201);
        } catch (Throwable $error) {
            if ($error instanceof PDOException && $error->getCode() === '23000') {
                return $this->failure('This user already has a courier profile.', 409);
            }
            return $this->handleException($error, 'courier create');
        }
    }

    /**
     * Retrieve the signed-in courier's own profile.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function myProfile(array $actor): array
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

            return $this->success('Courier profile retrieved successfully.', [
                'courier' => $courier,
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'courier profile');
        }
    }

    /**
     * Change courier availability.
     *
     * Admins can update any courier. A courier can update only their own
     * profile. Accepted statuses: available, unavailable, busy.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateAvailability(array $actor, int $courierId, array $input): array
    {
        $denied = $this->authorize($actor, ['admin', 'courier']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $courierId = $this->positiveInteger($courierId, 'Courier ID');
            $status = trim((string) ($input['status'] ?? ''));

            if (!in_array($status, ['available', 'unavailable', 'busy'], true)) {
                return $this->failure('Invalid courier availability status.', 422);
            }

            if (($actor['role'] ?? '') === 'courier') {
                $ownCourier = $this->couriers->findByUserId((int) $actor['id_user']);

                if ($ownCourier === null || (int) $ownCourier['id_kurir'] !== $courierId) {
                    return $this->failure('You can only update your own courier profile.', 403);
                }

                if ($status === 'busy') {
                    return $this->failure('Busy status is managed automatically when an order is assigned.', 422);
                }

                if ($this->couriers->hasActiveAssignments($courierId)) {
                    return $this->failure('Your availability cannot be changed while you have an active delivery. Complete or have the order cancelled first.', 409);
                }
            } elseif ($this->couriers->hasActiveAssignments($courierId) && $status !== 'busy') {
                return $this->failure('This courier has an active delivery and must remain busy.', 409);
            }

            if (!$this->couriers->updateAvailability($courierId, $status)) {
                return $this->failure('Courier not found or availability was not changed.', 404);
            }

            return $this->success('Courier availability updated successfully.', [
                'status' => $status,
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'courier availability update');
        }
    }

    /**
     * Delete a courier profile without deleting the linked user account.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function delete(array $actor, int $courierId): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $courierId = $this->positiveInteger($courierId, 'Courier ID');

            if (!$this->couriers->delete($courierId)) {
                return $this->failure('Courier profile not found.', 404);
            }

            return $this->success('Courier profile deleted successfully.');
        } catch (Throwable $error) {
            return $this->handleException($error, 'courier delete');
        }
    }
}
