<?php
namespace App\Services;

/**
 * PageService — lightweight wrapper that interacts with ProcessWire when available,
 * and provides simulated behavior when not. Designed for use by MCP tools.
 */
class PageService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
    }

    protected function hasPages(): bool
    {
        if (!$this->wire) return false;
        return is_object($this->wire) && property_exists($this->wire, 'pages') && method_exists($this->wire->pages, 'get');
    }

    /**
     * Resolve a page from id, path, or selector
     * Accepts: int id OR string path ("/path/to/page") OR selector string
     */
    public function getPage($idOrPathOrSelector)
    {
        if (!$idOrPathOrSelector) return null;

        if ($this->hasPages()) {
            $pages = $this->wire->pages;
            if (is_numeric($idOrPathOrSelector)) {
                return $pages->get((int)$idOrPathOrSelector);
            }

            if (is_string($idOrPathOrSelector)) {
                // path starting with slash
                if (str_starts_with($idOrPathOrSelector, '/')) {
                    return $pages->get($idOrPathOrSelector);
                }
                // try id-like string
                if (ctype_digit($idOrPathOrSelector)) {
                    return $pages->get((int)$idOrPathOrSelector);
                }
                // treat as selector
                $result = $pages->find($idOrPathOrSelector);
                return count($result) ? $result->first() : null;
            }
        }

        // shim behaviour: if provided a numeric id or path-like string, return a fake object
        if (is_numeric($idOrPathOrSelector) || is_string($idOrPathOrSelector)) {
            $stub = new \stdClass();
            $stub->id = is_numeric($idOrPathOrSelector) ? (int)$idOrPathOrSelector : null;
            $stub->title = 'Simulated page';
            $stub->path = is_string($idOrPathOrSelector) && str_starts_with($idOrPathOrSelector, '/') ? $idOrPathOrSelector : '/simulated/page';
            $stub->template = (object)['id' => 1, 'name' => 'basic'];
            $stub->fields = (object)[];
            return $stub;
        }

        return null;
    }

    public function toArray($page, array $options = []): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        // If it's a ProcessWire Page object (best-effort checks)
        $result = [];
        if (is_object($page)) {
            $result['id'] = $page->id ?? null;
            $result['title'] = $page->title ?? null;
            if (isset($page->path)) $result['path'] = $page->path;
            elseif (method_exists($page, 'path')) $result['path'] = $page->path();
            // template
            if (isset($page->template)) {
                $t = $page->template;
                $result['template'] = is_object($t) ? ($t->name ?? null) : $t;
            }

            // provide a small summary of fields
            $fields = [];
            if ($this->hasPages() && method_exists($page, 'get')) {
                // attempt to read a handful of fields if present
                try {
                    foreach (['title', 'summary', 'body', 'name'] as $f) {
                        if (isset($page->{$f})) $fields[$f] = $page->{$f};
                    }
                } catch (\Throwable $e) {
                    // ignore field extraction errors
                }
            } else {
                // shim fields
                $fields = (array)($page->fields ?? []);
            }

            $result['fields'] = $fields;
            return ['success' => true, 'page' => $result];
        }

        return ['success' => false, 'error' => 'invalid_page'];
    }

    public function getParent($page): ?\stdClass
    {
        if (!$page) return null;
        if ($this->hasPages()) {
            if (isset($page->parent)) return $page->parent;
            if (method_exists($page, 'parent')) return $page->parent();
        }

        // shim fallback
        $p = new \stdClass();
        $p->id = $page->id ? max(1, $page->id - 1) : 1;
        $p->title = 'Simulated parent';
        $p->path = dirname($page->path ?? '/simulated/page');
        return $p;
    }

    public function getChildren($page, int $depth = 1, int $limit = 50, ?string $selector = null): array
    {
        $children = [];
        if (!$page) return $children;
        if ($this->hasPages()) {
            try {
                $coll = $page->children;
                if ($selector) {
                    $coll = $this->wire->pages->find("parent={$page->id}, {$selector}");
                }
                $count = 0;
                foreach ($coll as $c) {
                    if ($count++ >= $limit) break;
                    $children[] = ['id' => $c->id ?? null, 'title' => $c->title ?? null, 'path' => $c->path ?? null, 'template' => is_object($c->template) ? $c->template->name ?? null : ($c->template ?? null)];
                }
            } catch (\Throwable $e) {
                // ignore
            }
            return $children;
        }

        // shim: make a few fake children
        for ($i = 1; $i <= min(3, $limit); $i++) {
            $children[] = ['id' => ($page->id ?? 100) + $i, 'title' => "Child {$i}", 'path' => ($page->path ?? '/simulated/page') . '/child-' . $i, 'template' => 'basic'];
        }
        return $children;
    }

    public function getTemplateMeta($page): array
    {
        $template = ['id' => null, 'name' => null, 'fields' => []];
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        if ($this->hasPages()) {
            $t = $page->template ?? null;
            if (is_object($t)) {
                $template['id'] = $t->id ?? null;
                $template['name'] = $t->name ?? null;
                // attempt to list fields
                try {
                    if (isset($t->fields) && is_iterable($t->fields)) {
                        foreach ($t->fields as $f) {
                            $template['fields'][] = ['name' => $f->name ?? null, 'label' => $f->label ?? null, 'type' => $f->type ?? null, 'required' => $f->required ?? false];
                        }
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
            }
            return ['success' => true, 'template' => $template];
        }

        // shim
        $template['id'] = $page->template->id ?? 1;
        $template['name'] = is_object($page->template) ? ($page->template->name ?? 'basic') : 'basic';
        $template['fields'] = [['name' => 'title', 'label' => 'Title', 'type' => 'Text', 'required' => true]];
        return ['success' => true, 'template' => $template];
    }

    public function getFields($page, array $fields = null, bool $includeMeta = false): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        $out = [];
        if ($this->hasPages() && method_exists($page, 'get')) {
            try {
                if ($fields === null) {
                    // provide a selection of fields
                    $fields = ['title', 'name'];
                }
                foreach ($fields as $f) {
                    $out[$f] = $page->{$f} ?? null;
                    if ($includeMeta) {
                        $out["__meta_{$f}"] = ['field' => $f];
                    }
                }
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'read_error', 'details' => $e->getMessage()];
            }
            return ['success' => true, 'fields' => $out];
        }

        // shim values
        if ($fields === null) $fields = ['title', 'name'];
        foreach ($fields as $f) {
            $out[$f] = $page->{$f} ?? null;
            if ($includeMeta) $out["__meta_{$f}"] = ['field' => $f];
        }
        return ['success' => true, 'fields' => $out];
    }

    public function updateField($page, string $field, $value, bool $simulate = false): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];
        $old = $page->{$field} ?? null;

        if ($simulate) {
            return ['success' => true, 'page_id' => $page->id ?? null, 'field' => $field, 'old_value' => $old, 'new_value' => $value, 'simulated' => true];
        }

        if ($this->hasPages()) {
            try {
                $page->{$field} = $value;
                // attempt save
                if (method_exists($page, 'save')) {
                    $page->save();
                }
                $this->logWrite($page->id ?? null, $field, $old, $value, false);
                return ['success' => true, 'page_id' => $page->id ?? null, 'field' => $field, 'old_value' => $old, 'new_value' => $value, 'simulated' => false];
            } catch (\Throwable $e) {
                $this->logWrite($page->id ?? null, $field, $old, $value, false, $e->getMessage());
                return ['success' => false, 'error' => 'save_failed', 'details' => $e->getMessage()];
            }
        }

        // shim: write to a log and return success
        $this->logWrite($page->id ?? null, $field, $old, $value, true);
        return ['success' => true, 'page_id' => $page->id ?? null, 'field' => $field, 'old_value' => $old, 'new_value' => $value, 'simulated' => true];
    }

    /**
     * Create a new page. Accepts associative array with minimal keys: 'title', 'template', 'parent' (id or path)
     */
    public function createPage(array $data, bool $simulate = false): array
    {
        $title = $data['title'] ?? ($data['name'] ?? 'Untitled');
        $template = $data['template'] ?? null;
        $parent = $data['parent'] ?? null;

        if ($simulate) {
            return ['success' => true, 'simulated' => true, 'page_id' => rand(1000, 9999), 'title' => $title];
        }

        if ($this->hasPages()) {
            try {
                $pages = $this->wire->pages;
                $p = $pages->new();
                $p->title = $title;
                if ($template) $p->template = $template;
                if ($parent) $p->parent = $pages->get($parent);
                $pages->save($p);
                $this->logWrite($p->id ?? null, '__create', null, $title, false);
                return ['success' => true, 'page_id' => $p->id ?? null, 'title' => $title, 'simulated' => false];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'create_failed', 'details' => $e->getMessage()];
            }
        }

        // shim create
        $id = rand(1000, 9999);
        $this->logWrite($id, '__create', null, $title, true);
        return ['success' => true, 'page_id' => $id, 'title' => $title, 'simulated' => true];
    }

    /**
     * Update multiple fields on a page (associative array)
     */
    public function updateFields($page, array $fields, bool $simulate = false): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];
        $oldValues = [];
        foreach ($fields as $k => $v) {
            $oldValues[$k] = $page->{$k} ?? null;
        }
        if ($simulate) {
            return ['success' => true, 'simulated' => true, 'page_id' => $page->id ?? null, 'old' => $oldValues, 'new' => $fields];
        }

        if ($this->hasPages()) {
            try {
                foreach ($fields as $k => $v) $page->{$k} = $v;
                if (method_exists($page, 'save')) $page->save();
                $this->logWrite($page->id ?? null, '__update', $oldValues, $fields, false);
                return ['success' => true, 'page_id' => $page->id ?? null, 'old' => $oldValues, 'new' => $fields, 'simulated' => false];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'save_failed', 'details' => $e->getMessage()];
            }
        }

        $this->logWrite($page->id ?? null, '__update', $oldValues, $fields, true);
        return ['success' => true, 'page_id' => $page->id ?? null, 'old' => $oldValues, 'new' => $fields, 'simulated' => true];
    }

    public function deletePage($page, bool $simulate = false): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];
        $id = $page->id ?? null;
        if ($simulate) {
            $this->logWrite($id, '__delete', null, null, true);
            return ['success' => true, 'simulated' => true, 'page_id' => $id];
        }

        if ($this->hasPages()) {
            try {
                if (method_exists($this->wire->pages, 'delete')) {
                    $this->wire->pages->delete($page);
                } else if (method_exists($page, 'delete')) {
                    $page->delete();
                }
                $this->logWrite($id, '__delete', null, null, false);
                return ['success' => true, 'simulated' => false, 'page_id' => $id];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'delete_failed', 'details' => $e->getMessage()];
            }
        }

        $this->logWrite($id, '__delete', null, null, true);
        return ['success' => true, 'simulated' => true, 'page_id' => $id];
    }

    public function duplicatePage($page, bool $simulate = false): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];
        if ($simulate) {
            $newId = rand(1000, 9999);
            $this->logWrite($page->id ?? null, '__duplicate', null, null, true);
            return ['success' => true, 'simulated' => true, 'page_id' => $newId];
        }

        if ($this->hasPages()) {
            try {
                if (method_exists($this->wire->pages, 'clone')) {
                    $clone = $this->wire->pages->clone($page); // older API (best-effort)
                } elseif (method_exists($page, 'clone')) {
                    $clone = $page->clone();
                } else {
                    throw new \RuntimeException('duplicate_not_supported');
                }
                $this->logWrite($page->id ?? null, '__duplicate', null, $clone->id ?? null, false);
                return ['success' => true, 'simulated' => false, 'page_id' => $clone->id ?? null];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'duplicate_failed', 'details' => $e->getMessage()];
            }
        }

        $this->logWrite($page->id ?? null, '__duplicate', null, null, true);
        return ['success' => true, 'simulated' => true, 'page_id' => rand(1000, 9999)];
    }

    public function movePage($page, $newParent, bool $simulate = false): array
    {
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        if ($simulate) {
            return ['success' => true, 'simulated' => true, 'page_id' => $page->id ?? null, 'new_parent' => $newParent];
        }

        if ($this->hasPages()) {
            try {
                $pages = $this->wire->pages;
                $parentObj = is_object($newParent) ? $newParent : $pages->get($newParent);
                if ($parentObj) {
                    if (method_exists($page, 'parent')) $page->parent = $parentObj;
                    if (method_exists($page, 'save')) $page->save();
                    $this->logWrite($page->id ?? null, '__move', null, ['to' => $parentObj->id ?? null], false);
                    return ['success' => true, 'page_id' => $page->id ?? null, 'new_parent' => $parentObj->id ?? null];
                }
                return ['success' => false, 'error' => 'parent_not_found'];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'move_failed', 'details' => $e->getMessage()];
            }
        }

        $this->logWrite($page->id ?? null, '__move', null, ['to' => $newParent], true);
        return ['success' => true, 'simulated' => true, 'page_id' => $page->id ?? null, 'new_parent' => $newParent];
    }

    protected function logWrite($pageId, $field, $oldValue, $newValue, $simulated = false, ?string $error = null): void
    {
        $file = __DIR__ . '/../../storage/mcp.log';
        $dir = dirname($file);
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $entry = [
            'time' => date(DATE_ATOM),
            'page_id' => $pageId,
            'field' => $field,
            'old' => $oldValue,
            'new' => $newValue,
            'simulated' => $simulated,
            'error' => $error
        ];
        @file_put_contents($file, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
