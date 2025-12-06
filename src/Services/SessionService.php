<?php
namespace App\Services;

/**
 * SessionService — wrapper to manage session variables and login/logout operations.
 */
class SessionService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
    }

    public function getSessionVariable(string $key, $default = null)
    {
        if ($this->wire && isset($this->wire->session) && method_exists($this->wire->session, 'get')) {
            return $this->wire->session->get($key) ?? $default;
        }
        return $_SESSION[$key] ?? $default;
    }

    public function setSessionVariable(string $key, $value): bool
    {
        if ($this->wire && isset($this->wire->session) && method_exists($this->wire->session, 'set')) {
            return $this->wire->session->set($key, $value);
        }
        $_SESSION[$key] = $value;
        return true;
    }

    public function removeSessionVariable(string $key): bool
    {
        if ($this->wire && isset($this->wire->session) && method_exists($this->wire->session, 'remove')) {
            return $this->wire->session->remove($key);
        }
        if (isset($_SESSION[$key])) unset($_SESSION[$key]);
        return true;
    }

    public function isUserLoggedIn(): bool
    {
        if ($this->wire && isset($this->wire->user)) {
            $u = $this->wire->user;
            if (method_exists($u, 'isLoggedIn')) return (bool)$u->isLoggedIn();
            // ProcessWire user truthiness check
            return (int)($u->id ?? 0) > 0;
        }
        return !empty($_SESSION['user_logged_in']);
    }

    public function loginUser(string $username, string $password, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'login' => $username];

        if ($this->wire && method_exists($this->wire, 'login')) {
            try {
                $ok = $this->wire->login($username, $password);
                return ['success' => (bool)$ok];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'login_failed', 'details' => $e->getMessage()];
            }
        }

        // fallback: set session marker if credentials are provided
        if ($username && $password) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_name'] = $username;
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'invalid_credentials'];
    }

    public function logoutUser(): bool
    {
        if ($this->wire && method_exists($this->wire, 'logout')) {
            try {
                $this->wire->logout();
                return true;
            } catch (\Throwable $e) {
                return false;
            }
        }
        unset($_SESSION['user_logged_in'], $_SESSION['user_name']);
        return true;
    }

    public function redirectTo(string $url)
    {
        // for CLI return a special result
        if (php_sapi_name() === 'cli') return ['redirect' => $url];
        header('Location: ' . $url);
        exit(0);
    }
}
