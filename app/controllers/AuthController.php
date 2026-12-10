<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/UserModel.php';

/**
 * Coordinates customer registration and login.
 *
 * HTTP request handling and JSON responses belong in the API route.
 */
class AuthController
{
    private UserModel $users;

    public function __construct(UserModel $users)
    {
        $this->users = $users;
    }

    /**
     * Register a customer account.
     *
     * Expected input keys: full_name, email, phone, password, confirm_password.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function register(array $input): array
    {
        $name = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        if ($name === '' || $email === '' || $phone === '' || $password === '') {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Please complete all required fields.',
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Please enter a valid email address.',
            ];
        }

        if (strlen($password) < 8) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Password must be at least 8 characters.',
            ];
        }

        if ($password !== $confirmPassword) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'The passwords do not match.',
            ];
        }

        if ($this->users->emailExists($email)) {
            return [
                'http_status' => 409,
                'success' => false,
                'message' => 'An account with this email already exists.',
            ];
        }

        try {
            $userId = $this->users->create(
                $name,
                $email,
                $password,
                $phone
            );
        } catch (InvalidArgumentException $error) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => $error->getMessage(),
            ];
        } catch (PDOException $error) {
            // Do not expose database details to the API client.
            error_log('PetRide registration database error: ' . $error->getMessage());

            return [
                'http_status' => 500,
                'success' => false,
                'message' => 'The account could not be created. Please try again.',
            ];
        }

        return [
            'http_status' => 201,
            'success' => true,
            'message' => 'Your PetRide account has been created.',
            'data' => [
                'id_user' => $userId,
            ],
        ];
    }

    /**
     * Register a courier account and its courier profile.
     *
     * Expected input keys: full_name, email, phone, password, confirm_password.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function registerCourier(array $input): array
    {
        $name = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        if ($name === '' || $email === '' || $phone === '' || $password === '') {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Please complete all required fields.',
            ];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Please enter a valid email address.',
            ];
        }
        if (strlen($password) < 8) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Password must be at least 8 characters.',
            ];
        }
        if ($password !== $confirmPassword) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'The passwords do not match.',
            ];
        }
        if ($this->users->emailExists($email)) {
            return [
                'http_status' => 409,
                'success' => false,
                'message' => 'An account with this email already exists.',
            ];
        }

        try {
            $userId = $this->users->createCourierAccount($name, $email, $password, $phone);
        } catch (InvalidArgumentException $error) {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => $error->getMessage(),
            ];
        } catch (PDOException $error) {
            error_log('PetRide courier registration database error: ' . $error->getMessage());
            if ($this->users->emailExists($email)) {
                return [
                    'http_status' => 409,
                    'success' => false,
                    'message' => 'An account with this email already exists.',
                ];
            }
            return [
                'http_status' => 500,
                'success' => false,
                'message' => 'The courier account could not be created. Please try again.',
            ];
        } catch (Throwable $error) {
            error_log('PetRide courier registration error: ' . $error->getMessage());
            return [
                'http_status' => 500,
                'success' => false,
                'message' => 'The courier account could not be created. Please try again.',
            ];
        }

        return [
            'http_status' => 201,
            'success' => true,
            'message' => 'Your courier account has been created. Your availability starts as unavailable.',
            'data' => [
                'id_user' => $userId,
                'role' => 'courier',
            ],
        ];
    }

    /**
     * Authenticate a user and store their safe profile in the session.
     *
     * Expected input keys: email, password.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function login(array $input): array
    {
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        if ($email === '' || $password === '') {
            return [
                'http_status' => 422,
                'success' => false,
                'message' => 'Email and password are required.',
            ];
        }

        $user = $this->users->findByEmail($email);

        // Use the same message for an unknown email and a wrong password.
        if ($user === null || !password_verify($password, $user['password'])) {
            return [
                'http_status' => 401,
                'success' => false,
                'message' => 'Invalid email or password.',
            ];
        }

        // The courier portal accepts courier accounts only; reject other
        // roles before creating a session so the browser is not half-signed-in.
        if (($input['expected_role'] ?? '') === 'courier' && $user['role'] !== 'courier') {
            return [
                'http_status' => 403,
                'success' => false,
                'message' => 'This is the courier portal. Please use a courier account.',
            ];
        }

        if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
            return [
                'http_status' => 500,
                'success' => false,
                'message' => 'Could not start a login session. Please try again.',
            ];
        }

        session_regenerate_id(true);

        // Never put the password hash in the session.
        $safeUser = [
            'id_user' => (int) $user['id_user'],
            'nama' => $user['nama'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        $_SESSION['user'] = $safeUser;

        return [
            'http_status' => 200,
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => $safeUser,
            ],
        ];
    }
}
