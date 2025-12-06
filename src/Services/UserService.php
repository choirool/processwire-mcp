<?php
namespace App\Services;

/**
 * UserService — wrapper for ProcessWire user operations (shim-friendly)
 */
class UserService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
    }

    protected function hasUsers(): bool
    {
        if (!$this->wire) return false;
        return is_object($this->wire) && property_exists($this->wire, 'users') && method_exists($this->wire->users, 'get');
    }

    public function getCurrentUser(): ?array
    {
        if ($this->hasUsers()) {
            $u = $this->wire->user;
            return ['id' => $u->id ?? null, 'name' => $u->name ?? ($u->login ?? null), 'roles' => method_exists($u, 'roles') ? iterator_to_array($u->roles) : []];
        }

        // shim
        return ['id' => 0, 'name' => 'simulated', 'roles' => ['guest']];
    }

    public function listUsers(int $limit = 50): array
    {
        $out = [];
        if ($this->hasUsers()) {
            try {
                $coll = $this->wire->users->find("template!=admin, limit={$limit}");
                foreach ($coll as $u) {
                    $out[] = ['id' => $u->id ?? null, 'name' => $u->name ?? ($u->login ?? null), 'roles' => method_exists($u, 'roles') ? iterator_to_array($u->roles) : []];
                }
                return ['success' => true, 'total' => count($out), 'users' => $out];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'list_failed', 'details' => $e->getMessage()];
            }
        }

        // shim
        for ($i = 1; $i <= min(3, $limit); $i++) $out[] = ['id' => $i, 'name' => 'user' . $i, 'roles' => ['editor']];
        return ['success' => true, 'total' => count($out), 'users' => $out];
    }

    public function createUser(array $data, bool $simulate = false): array
    {
        $name = $data['name'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if (!$name || !$password) return ['success' => false, 'error' => 'missing_name_or_password'];

        if ($simulate) return ['success' => true, 'simulated' => true, 'user_id' => rand(1000, 9999)];

        if ($this->hasUsers()) {
            try {
                $users = $this->wire->users;
                $u = $users->new();
                $u->name = $name;
                if ($email) $u->email = $email;
                $u->pass = $password;
                $users->save($u);
                return ['success' => true, 'user_id' => $u->id ?? null];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'create_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'user_id' => rand(1000, 9999)];
    }

    public function updateUserFields($user, array $fields, bool $simulate = false): array
    {
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        $old = [];
        foreach ($fields as $k => $v) $old[$k] = $user->{$k} ?? null;
        if ($simulate) return ['success' => true, 'simulated' => true, 'old' => $old, 'new' => $fields];

        if ($this->hasUsers()) {
            try {
                foreach ($fields as $k => $v) $user->{$k} = $v;
                if (method_exists($user, 'save')) $user->save();
                return ['success' => true, 'user_id' => $user->id ?? null, 'old' => $old, 'new' => $fields];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'update_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'old' => $old, 'new' => $fields];
    }

    public function changeUserPassword($user, string $password, bool $simulate = false): array
    {
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        if ($simulate) return ['success' => true, 'simulated' => true];

        if ($this->hasUsers()) {
            try {
                $user->pass = $password;
                if (method_exists($user, 'save')) $user->save();
                return ['success' => true, 'user_id' => $user->id ?? null];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'password_change_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true];
    }

    public function deleteUser($user, bool $simulate = false): array
    {
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        if ($simulate) return ['success' => true, 'simulated' => true];

        if ($this->hasUsers()) {
            try {
                if (method_exists($this->wire->users, 'delete')) $this->wire->users->delete($user);
                else if (method_exists($user, 'delete')) $user->delete();
                return ['success' => true, 'user_id' => $user->id ?? null];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'delete_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true];
    }

    public function addRoleToUser($user, $role): array
    {
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        if (!$this->hasUsers()) return ['success' => true, 'simulated' => true];

        try {
            if (is_string($role)) $role = $this->wire->roles->get($role);
            if ($role) $user->addRole($role);
            if (method_exists($user, 'save')) $user->save();
            return ['success' => true, 'user_id' => $user->id ?? null];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'add_role_failed', 'details' => $e->getMessage()];
        }
    }

    public function removeRoleFromUser($user, $role): array
    {
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        if (!$this->hasUsers()) return ['success' => true, 'simulated' => true];

        try {
            if (is_string($role)) $role = $this->wire->roles->get($role);
            if ($role) $user->removeRole($role);
            if (method_exists($user, 'save')) $user->save();
            return ['success' => true, 'user_id' => $user->id ?? null];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'remove_role_failed', 'details' => $e->getMessage()];
        }
    }

    public function getUserById($id)
    {
        if (!$id) return null;
        if ($this->hasUsers()) return $this->wire->users->get((int)$id);
        $stub = new \stdClass();
        $stub->id = (int)$id; $stub->name = 'sim-' . $id; return $stub;
    }
}
