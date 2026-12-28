<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginThrottleService;

class AuthController extends Controller
{
    private const GENERIC_FAILURE   = 'Incorrect credentials or account temporarily locked.';
    private const IP_WINDOW_MINUTES = 15;
    private const IP_MAX_FAILURES   = 30;
    // Hash bcrypt de un valor aleatorio descartado; nunca coincide con una contraseña real.
    // Su coste debe ser el de PASSWORD_DEFAULT: si difiere, el tiempo de respuesta delata qué cuentas existen.
    private const DUMMY_HASH        = '$2y$12$sKBEoaaa5XX62oA3vQg2t.3yvfdjiZTZW3BbDo1CRe.gEewkNQu0i';

    private User                 $userModel;
    private LoginThrottleService $throttle;

    public function __construct()
    {
        $this->userModel = new User();
        $this->throttle  = new LoginThrottleService($this->userModel);
    }

    public function showLoginForm(): void
    {
        $this->renderStandalone('auth/login', [], 'Sign In', ['login']);
    }

    public function login(): void
    {
        $this->csrfCheck();

        $rawIdentifier = $_POST['identifier'] ?? '';
        $rawPassword   = $_POST['password'] ?? '';
        $identifier    = is_string($rawIdentifier) ? mb_substr(trim($rawIdentifier), 0, 100) : '';
        $password      = is_string($rawPassword) ? $rawPassword : '';

        if (empty($identifier) || empty($password)) {
            $_SESSION['message'] = 'Please fill in all fields.';
            $_SESSION['icon']    = 'error';
            $this->redirect(URL . 'login');
        }

        // Límite por IP: cubre intentos contra cuentas inexistentes, que el contador por cuenta no ve.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($ip !== '' && (new ActivityLog())->countRecentFailedLogins($ip, self::IP_WINDOW_MINUTES) >= self::IP_MAX_FAILURES) {
            $_SESSION['message'] = self::GENERIC_FAILURE;
            $_SESSION['icon']    = 'error';
            $this->redirect(URL . 'login');
        }

        // 1. Resolve user row without verifying password yet
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
        $user    = $isEmail
            ? $this->userModel->findByEmail($identifier)
            : $this->userModel->findByDocumentNumber($identifier);

        // 2. Throttle check — only when the user exists
        $locked = $user && $this->throttle->isLocked($user)['locked'];

        // 3. Verify password
        // El hash ficticio iguala el tiempo de una cuenta inexistente o bloqueada al de una real.
        $passwordMatches = password_verify($password, $locked ? self::DUMMY_HASH : ($user['password'] ?? self::DUMMY_HASH));

        if ($locked) {
            // Mensaje genérico: distinguir "bloqueada" revelaría que la cuenta existe.
            $_SESSION['message'] = self::GENERIC_FAILURE;
            $_SESSION['icon']    = 'error';
            $this->redirect(URL . 'login');
        }

        $validCredentials = $passwordMatches && $user;

        // Un hash antiguo se verifica más rápido que el ficticio: se compensa en todo acceso rechazado.
        if ($user && (!$validCredentials || (int) $user['status'] !== User::STATUS_ACTIVE)) {
            $this->throttle->compensateTiming($user['password']);
        }

        if (!$validCredentials) {
            // Register failure only when the user exists (avoid phantom rows)
            if ($user) {
                $this->throttle->registerFailure($user);
            }

            AuditLogger::log(
                'auth',
                'login_failed',
                "Failed login attempt for: {$identifier}",
                ['identifier_type' => $isEmail ? 'email' : 'document'],
                null,
                $identifier
            );

            $_SESSION['message'] = self::GENERIC_FAILURE;
            $_SESSION['icon']    = 'error';
            $this->redirect(URL . 'login');
        }

        // 4. Account status check
        if ((int) $user['status'] === User::STATUS_PENDING) {
            $_SESSION['message'] = 'Your account is pending activation. Check your email to set your password.';
            $_SESSION['icon']    = 'warning';
            $this->redirect(URL . 'login');
        }

        if ((int) $user['status'] === User::STATUS_INACTIVE) {
            $_SESSION['message'] = 'Your account is deactivated. Please contact an administrator.';
            $_SESSION['icon']    = 'warning';
            $this->redirect(URL . 'login');
        }

        // 5. Successful login
        Auth::login($user, Auth::buildPermNames($user));
        regenerateCSRFToken();
        $this->throttle->clearOnSuccess($user);

        // Antes de emitir la cookie: el cambio de hash revoca el token remember-me y la huella de sesión.
        $passwordHash = $user['password'];
        if ($this->userModel->rehashPasswordIfNeeded((int) $user['id'], $password, $passwordHash, $newHash)) {
            $passwordHash = $newHash;
            Auth::syncPasswordFingerprint($passwordHash);
        }

        AuditLogger::log(
            'auth',
            'login',
            "Successful login: {$user['name']} {$user['first_surname']}",
            ['email' => $user['email']]
        );

        if (!empty($_POST['remember']) && $_POST['remember'] === '1') {
            Auth::issueRememberCookie((int) $user['id'], $passwordHash);
        }

        $_SESSION['welcome_user'] = $_SESSION['user_name'];
        $this->redirect(URL);
    }

    public function logout(): void
    {
        $this->csrfCheck();
        AuditLogger::log('auth', 'logout', 'User logged out');
        Auth::logout();
        $this->redirect(URL . 'login');
    }

    public function showForgotPasswordForm(): void
    {
        $this->renderStandalone('auth/forgot_password', [], 'Forgot Password', ['forgot_password']);
    }

    public function requestPasswordReset(): void
    {
        (new PasswordResetController())->requestReset();
    }

    public function resetPassword(): void
    {
        (new PasswordResetController())->resetPassword();
    }
}
