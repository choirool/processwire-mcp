<?php
namespace App\Services;

/**
 * TemplateService — wrapper for ProcessWire templates; shim-friendly for local dev.
 */
class TemplateService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
    }

    protected function hasTemplates(): bool
    {
        return is_object($this->wire) && property_exists($this->wire, 'templates') && method_exists($this->wire->templates, 'get');
    }

    public function listTemplates(): array
    {
        $out = [];
        if ($this->hasTemplates()) {
            try {
                foreach ($this->wire->templates as $t) {
                    $out[] = ['id' => $t->id ?? null, 'name' => $t->name ?? null, 'label' => $t->label ?? null];
                }
                return ['success' => true, 'total' => count($out), 'templates' => $out];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'list_failed', 'details' => $e->getMessage()];
            }
        }

        // shim: sample templates
        $out = [['id' => 1, 'name' => 'basic', 'label' => 'Basic'], ['id' => 2, 'name' => 'article', 'label' => 'Article']];
        return ['success' => true, 'total' => count($out), 'templates' => $out];
    }

    public function getTemplate($nameOrId): array
    {
        if ($this->hasTemplates()) {
            try {
                $t = $this->wire->templates->get($nameOrId);
                if (!$t) return ['success' => false, 'error' => 'not_found'];
                $fields = [];
                if (isset($t->fields) && is_iterable($t->fields)) {
                    foreach ($t->fields as $f) $fields[] = ['name' => $f->name ?? null, 'label' => $f->label ?? null];
                }
                return ['success' => true, 'template' => ['id' => $t->id ?? null, 'name' => $t->name ?? null, 'fields' => $fields]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'get_failed', 'details' => $e->getMessage()];
            }
        }

        // shim
        if ($nameOrId === 'basic' || $nameOrId == 1) {
            return ['success' => true, 'template' => ['id' => 1, 'name' => 'basic', 'fields' => [['name' => 'title'], ['name' => 'body']]]];
        }
        return ['success' => false, 'error' => 'not_found'];
    }

    public function createTemplate(array $data, bool $simulate = false): array
    {
        $name = $data['name'] ?? null;
        if (!$name) return ['success' => false, 'error' => 'missing_name'];
        if ($simulate) return ['success' => true, 'simulated' => true, 'template' => ['name' => $name, 'id' => rand(100, 999)]];

        if ($this->hasTemplates()) {
            try {
                $t = $this->wire->templates->new();
                $t->name = $name;
                if (method_exists($this->wire->templates, 'save')) $this->wire->templates->save($t);
                return ['success' => true, 'template' => ['name' => $name, 'id' => $t->id ?? null]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'create_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'template' => ['name' => $name, 'id' => rand(100,999)]];
    }

    public function updateTemplate($nameOrId, array $props, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'template' => array_merge(['id' => $nameOrId], $props)];
        if ($this->hasTemplates()) {
            try {
                $t = $this->wire->templates->get($nameOrId);
                if (!$t) return ['success' => false, 'error' => 'not_found'];
                foreach ($props as $k => $v) $t->{$k} = $v;
                if (method_exists($this->wire->templates, 'save')) $this->wire->templates->save($t);
                return ['success' => true, 'template' => ['id' => $t->id ?? null, 'name' => $t->name ?? null]];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'update_failed', 'details' => $e->getMessage()];
            }
        }

        return ['success' => true, 'simulated' => true, 'template' => array_merge(['id' => $nameOrId], $props)];
    }

    public function deleteTemplate($nameOrId, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'template' => $nameOrId];
        if ($this->hasTemplates()) {
            try {
                $t = $this->wire->templates->get($nameOrId);
                if (!$t) return ['success' => false, 'error' => 'not_found'];
                if (method_exists($this->wire->templates, 'delete')) $this->wire->templates->delete($t);
                return ['success' => true, 'template' => $nameOrId];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'delete_failed', 'details' => $e->getMessage()];
            }
        }
        return ['success' => true, 'simulated' => true, 'template' => $nameOrId];
    }

    public function addFieldsToTemplate($template, array $fields, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'template' => $template, 'fields' => $fields];
        if ($this->hasTemplates()) {
            try {
                $t = $this->wire->templates->get($template);
                if (!$t) return ['success' => false, 'error' => 'not_found'];
                if (isset($t->fields) && is_iterable($t->fields)) {
                    foreach ($fields as $f) $t->fields->add($this->wire->fields->get($f));
                }
                if (method_exists($this->wire->templates, 'save')) $this->wire->templates->save($t);
                return ['success' => true, 'template' => $template, 'fields' => $fields];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'add_fields_failed', 'details' => $e->getMessage()];
            }
        }
        return ['success' => true, 'simulated' => true, 'template' => $template, 'fields' => $fields];
    }

    public function removeFieldFromTemplate($template, string $fieldName, bool $simulate = false): array
    {
        if ($simulate) return ['success' => true, 'simulated' => true, 'template' => $template, 'field' => $fieldName];
        if ($this->hasTemplates()) {
            try {
                $t = $this->wire->templates->get($template);
                if (!$t) return ['success' => false, 'error' => 'not_found'];
                if (isset($t->fields) && is_iterable($t->fields)) {
                    $t->fields->remove($this->wire->fields->get($fieldName));
                }
                if (method_exists($this->wire->templates, 'save')) $this->wire->templates->save($t);
                return ['success' => true, 'template' => $template, 'field' => $fieldName];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'remove_field_failed', 'details' => $e->getMessage()];
            }
        }
        return ['success' => true, 'simulated' => true, 'template' => $template, 'field' => $fieldName];
    }
}
