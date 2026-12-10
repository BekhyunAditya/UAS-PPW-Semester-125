<?php
declare(strict_types=1);

/**
 * Shared helpers used by PetRide controllers.
 *
 * Controllers return data arrays. The REST API layer will turn those arrays
 * into HTTP status codes and JSON responses.
 */
abstract class BaseController
{
    /**
     * Check the signed-in user's role and ID.
     *
     * The actor should normally be the user array stored in $_SESSION['user'].
     *
     * @param array<string, mixed> $actor
     * @param array<int, string> $allowedRoles
     * @return array<string, mixed>|null Null means access is allowed.
     */
    protected function authorize(array $actor, array $allowedRoles): ?array
    {
        $userId = filter_var($actor['id_user'] ?? null, FILTER_VALIDATE_INT);
        $role = (string) ($actor['role'] ?? '');

        if ($userId === false || $userId === null || $userId <= 0) {
            return $this->failure('You must be logged in to perform this action.', 401);
        }

        if (!in_array($role, $allowedRoles, true)) {
            return $this->failure('You do not have permission to perform this action.', 403);
        }

        return null;
    }

    /**
     * Build a successful controller response.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function success(string $message, array $data = [], int $status = 200): array
    {
        return [
            'http_status' => $status,
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
    }

    /**
     * Build a failed controller response.
     *
     * @return array<string, mixed>
     */
    protected function failure(string $message, int $status = 422): array
    {
        return [
            'http_status' => $status,
            'success' => false,
            'message' => $message,
        ];
    }

    /**
     * Convert expected validation/database exceptions into safe responses.
     *
     * Database details are written to the server log, not returned to users.
     *
     * @return array<string, mixed>
     */
    protected function handleException(Throwable $error, string $context): array
    {
        if ($error instanceof InvalidArgumentException) {
            return $this->failure($error->getMessage(), 422);
        }

        if ($error instanceof PDOException) {
            error_log('PetRide ' . $context . ' database error: ' . $error->getMessage());
            return $this->failure('The request could not be completed. Please try again.', 500);
        }

        error_log('PetRide ' . $context . ' error: ' . $error->getMessage());
        return $this->failure('An unexpected error occurred. Please try again.', 500);
    }

    /**
     * Convert an input value to a positive integer.
     */
    protected function positiveInteger(mixed $value, string $fieldName): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer === false || $integer <= 0) {
            throw new InvalidArgumentException($fieldName . ' must be a positive whole number.');
        }

        return $integer;
    }
}
