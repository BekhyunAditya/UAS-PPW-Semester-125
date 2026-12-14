<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PetModel.php';

/**
 * Handles customer pet-management actions.
 *
 * Customers can only view and change pets linked to their own user account.
 */
class PetController extends BaseController
{
    private PetModel $pets;

    public function __construct(PetModel $pets)
    {
        $this->pets = $pets;
    }

    /**
     * List the signed-in customer's pets.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function listMine(array $actor): array
    {
        $denied = $this->authorize($actor, ['customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $pets = $this->pets->findByUserId((int) $actor['id_user']);
            return $this->success('Pets retrieved successfully.', ['pets' => $pets]);
        } catch (Throwable $error) {
            return $this->handleException($error, 'pet list');
        }
    }

    /**
     * Create a pet for the signed-in customer.
     *
     * Expected input: pet_name, pet_type, breed (optional), age (optional),
     * notes (optional).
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
            $age = $this->readAge($input['age'] ?? null);
            $petId = $this->pets->create(
                (int) $actor['id_user'],
                (string) ($input['pet_name'] ?? $input['nama_hewan'] ?? ''),
                (string) ($input['pet_type'] ?? $input['jenis_hewan'] ?? ''),
                $this->optionalText($input['breed'] ?? $input['ras'] ?? null),
                $age,
                $this->optionalText($input['notes'] ?? $input['catatan_khusus'] ?? null)
            );

            return $this->success('Pet created successfully.', ['pet_id' => $petId], 201);
        } catch (Throwable $error) {
            return $this->handleException($error, 'pet create');
        }
    }

    /**
     * Update a pet owned by the signed-in customer.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function update(array $actor, int $petId, array $input): array
    {
        $denied = $this->authorize($actor, ['customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $petId = $this->positiveInteger($petId, 'Pet ID');
            $updated = $this->pets->update(
                $petId,
                (int) $actor['id_user'],
                (string) ($input['pet_name'] ?? $input['nama_hewan'] ?? ''),
                (string) ($input['pet_type'] ?? $input['jenis_hewan'] ?? ''),
                $this->optionalText($input['breed'] ?? $input['ras'] ?? null),
                $this->readAge($input['age'] ?? null),
                $this->optionalText($input['notes'] ?? $input['catatan_khusus'] ?? null)
            );

            if (!$updated) {
                return $this->failure('Pet not found or you do not own this pet.', 404);
            }

            return $this->success('Pet updated successfully.');
        } catch (Throwable $error) {
            return $this->handleException($error, 'pet update');
        }
    }

    /**
     * Delete a pet owned by the signed-in customer.
     *
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function delete(array $actor, int $petId): array
    {
        $denied = $this->authorize($actor, ['customer']);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $petId = $this->positiveInteger($petId, 'Pet ID');

            if (!$this->pets->delete($petId, (int) $actor['id_user'])) {
                return $this->failure('Pet not found or you do not own this pet.', 404);
            }

            return $this->success('Pet deleted successfully.');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                return $this->failure('This pet is linked to an order and cannot be deleted.', 409);
            }
            return $this->handleException($error, 'pet delete');
        } catch (Throwable $error) {
            return $this->handleException($error, 'pet delete');
        }
    }

    private function readAge(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $age = filter_var($value, FILTER_VALIDATE_INT);
        if ($age === false) {
            throw new InvalidArgumentException('Pet age must be a whole number.');
        }

        return $age;
    }

    private function optionalText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim((string) $value) === '' ? null : trim((string) $value);
    }
}
