<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ServiceModel.php';

/**
 * Handles the PetRide service catalogue.
 *
 * Reading the service catalogue is public. Creating, editing, and deleting
 * services requires an administrator account.
 */
class ServiceController extends BaseController
{
    private ServiceModel $services;

    public function __construct(ServiceModel $services)
    {
        $this->services = $services;
    }

    /**
     * Get the public service catalogue.
     *
     * @return array<string, mixed>
     */
    public function getAll(): array
    {
        try {
            return $this->success('Services retrieved successfully.', [
                'services' => $this->services->getAll(),
            ]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'service list');
        }
    }

    /**
     * Create a service. Admin access only.
     *
     * Expected input: name, description (optional), price.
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
            $serviceId = $this->services->create(
                (string) ($input['name'] ?? ''),
                $this->optionalText($input['description'] ?? null),
                $this->readPrice($input['price'] ?? null)
            );

            return $this->success('Service created successfully.', [
                'service_id' => $serviceId,
            ], 201);
        } catch (Throwable $error) {
            return $this->handleException($error, 'service create');
        }
    }

    /**
     * Update an existing service. Admin access only.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function update(array $actor, int $serviceId, array $input): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $serviceId = $this->positiveInteger($serviceId, 'Service ID');
            $updated = $this->services->update(
                $serviceId,
                (string) ($input['name'] ?? ''),
                $this->optionalText($input['description'] ?? null),
                $this->readPrice($input['price'] ?? null)
            );

            if (!$updated) {
                return $this->failure('Service not found or no changes were made.', 404);
            }

            return $this->success('Service updated successfully.');
        } catch (Throwable $error) {
            return $this->handleException($error, 'service update');
        }
    }

    /**
     * Delete a service. Existing orders may prevent deletion.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function delete(array $actor, int $serviceId): array
    {
        $denied = $this->authorize($actor, ['admin']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $serviceId = $this->positiveInteger($serviceId, 'Service ID');

            if (!$this->services->delete($serviceId)) {
                return $this->failure('Service not found.', 404);
            }

            return $this->success('Service deleted successfully.');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                return $this->failure('This service is used by an existing order and cannot be deleted.', 409);
            }
            return $this->handleException($error, 'service delete');
        } catch (Throwable $error) {
            return $this->handleException($error, 'service delete');
        }
    }

    private function readPrice(mixed $value): float
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('Service price must be a number.');
        }

        $price = (float) $value;
        if (!is_finite($price) || $price < 0) {
            throw new InvalidArgumentException('Service price must be a valid non-negative number.');
        }

        return $price;
    }

    private function optionalText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        return $text === '' ? null : $text;
    }
}
