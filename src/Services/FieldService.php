<?php
namespace App\Services;

/**
 * FieldService — wrapper for ProcessWire field operations. Falls back to shim behaviour when PW absent.
 */
class FieldService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
    }

    protected function hasFields(): bool
    {
        return is_object($this->wire) && property_exists($this->wire, 'fields') && method_exists($this->wire->fields, 'get');
    }

    public function listFields(): array
    {
        $out = [];
        if ($this->hasFields()) {
            try {
                foreach ($this->wire->fields as $f) {
                    $out[] = ['name' => $f->name ?? null, 'label' => $f->label ?? null, 'type' => $f->type ?? null, 'id' => $f->id ?? null];
                }
                return ['success' => true, 'total' => count($out), 'fields' => $out];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'list_failed', 'details' => $e->getMessage()];
            }
        }

        // shim: return a couple of sample field definitions
        $out = [
            ['name' => 'title', 'label' => 'Title', 'type' => 'Text', 'id' => 1],
            ['name' => 'body', 'label' => 'Body', 'type' => 'Text', 'id' => 2]
        ];
        return ['success' => true, 'total' => count($out), 'fields' => $out];
    }

    public function getField(string $name): array
    {
        if ($this->hasFields()) {
            try {
                $f = $this->wire->fields->get($name);
                if (!$f) return ['success' => false, 'error' => 'not_found'];
                return ['success' => true, 'field' => ['name' => $f->name ?? null, 'label' => $f->label ?? null, 'type' => $f->type ?? null, 'id' => $f->id ?? null]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'get_failed', 'details' => $e->getMessage()];
            }
        }

        // shim: look up sample
        if ($name === 'title' || $name === 'body') {
            return ['success' => true, 'field' => ['name' => $name, 'label' => ucfirst($name), 'type' => 'Text', 'id' => ($name === 'title' ? 1 : 2)]];
        }

        return ['success' => false, 'error' => 'not_found'];
    }

    public function createField(array $data, bool $simulate = false): array
    {
        $name = $data['name'] ?? null;
        $type = $data['type'] ?? 'Text';
        if (!$name) return ['success' => false, 'error' => 'missing_name'];

        if ($simulate) return ['success' => true, 'simulated' => true, 'field' => ['name' => $name, 'type' => $type, 'id' => rand(100, 999)]];

        if ($this->hasFields()) {
            try {
                $f = $this->wire->fields->new();
                $f->name = $name;
                $f->type = $type;
                if (method_exists($this->wire->fields, 'save')) $this->wire->fields->save($f);
                return ['success' => true, 'field' => ['name' => $name, 'type' => $type, 'id' => $f->id ?? null]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'create_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'field' => ['name' => $name, 'type' => $type, 'id' => rand(100, 999)]];
    }

    public function updateField(string $name, array $props, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'field' => array_merge(['name' => $name], $props)];

        if ($this->hasFields()) {
            try {
                $f = $this->wire->fields->get($name);
                if (!$f) return ['success' => false, 'error' => 'not_found'];
                foreach ($props as $k => $v) $f->{$k} = $v;
                if (method_exists($this->wire->fields, 'save')) $this->wire->fields->save($f);
                return ['success' => true, 'field' => ['name' => $f->name ?? null, 'id' => $f->id ?? null]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'update_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'field' => array_merge(['name' => $name], $props)];
    }

    public function deleteField(string $name, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'field' => $name];

        if ($this->hasFields()) {
            try {
                $f = $this->wire->fields->get($name);
                if (!$f) return ['success' => false, 'error' => 'not_found'];
                if (method_exists($this->wire->fields, 'delete')) $this->wire->fields->delete($f);
                return ['success' => true, 'field' => $name];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'delete_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'field' => $name];
    }

    public function cloneField(string $name, string $newName, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'field' => $newName];

        if ($this->hasFields()) {
            try {
                $f = $this->wire->fields->get($name);
                if (!$f) return ['success' => false, 'error' => 'not_found'];
                // Try ProcessWire clone API (best-effort)
                if (method_exists($this->wire->fields, 'clone')) {
                    $clone = $this->wire->fields->clone($f, $newName);
                } else {
                    // naive: create new field with same type
                    $clone = $this->wire->fields->new();
                    $clone->name = $newName;
                    $clone->type = $f->type ?? $clone->type ?? 'Text';
                    if (method_exists($this->wire->fields, 'save')) $this->wire->fields->save($clone);
                }
                return ['success' => true, 'field' => ['name' => $newName, 'id' => $clone->id ?? null]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'clone_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'field' => $newName];
    }
}
