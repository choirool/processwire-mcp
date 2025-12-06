#!/usr/bin/env php
<?php
declare(strict_types=1);

// Minimal CLI entry point for the MCP server scaffold. Supports discovery, stdio and http modes.

$root = __DIR__;
if (file_exists($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';
}

$config = file_exists($root . '/config.php') ? (require $root . '/config.php') : [];

// Bootstrap ProcessWire if available
if (file_exists($root . '/bootstrap.php')) {
    $wire = require $root . '/bootstrap.php';
}

$argv = $_SERVER['argv'] ?? [];

// parse args
$opts = [];
foreach ($argv as $a) {
    if (str_starts_with($a, '--')) {
        [$k, $v] = array_pad(explode('=', substr($a, 2), 2), 2, null);
        $opts[$k] = $v ?? true;
    }
}

$transport = $opts['transport'] ?? $config['transport'] ?? 'stdio';
if (isset($opts['host'])) $config['host'] = $opts['host'];
if (isset($opts['port'])) $config['port'] = intval($opts['port']);

function findTools(array $toolPaths): array
{
    $found = [];
    foreach ($toolPaths as $p) {
        if (!is_dir($p)) continue;
        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p));
        foreach ($iter as $file) {
            if (!$file->isFile()) continue;
            if ($file->getExtension() !== 'php') continue;
            $contents = file_get_contents($file->getPathname());
            // quick heuristic: look for McpTool attribute in file
            if (strpos($contents, 'McpTool') !== false) {
                // attempt to load class by PSR-4 guess: convert path to namespace
                // This is a simple best-effort approach for the scaffold.
                $rel = substr($file->getPathname(), strlen(__DIR__) + 1);
                $class = str_replace(['/', '.php'], ['\\', ''], $rel);
                $class = preg_replace('#^src\\\\#', 'App\\', $class);
                if (class_exists($class)) {
                    $rc = new ReflectionClass($class);
                    foreach ($rc->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
                        foreach ($m->getAttributes() as $attr) {
                            $nm = $attr->getName();
                            if (str_ends_with($nm, 'McpTool')) {
                                // get args if any
                                $args = $attr->getArguments();
                                $name = $args['name'] ?? ($m->getName());
                                $desc = $args['description'] ?? '';
                                $found[$name] = [
                                    'class' => $class,
                                    'method' => $m->getName(),
                                    'description' => $desc
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
    // fallback: check App\Tools\ExampleTools
    if (empty($found) && class_exists('\App\\Tools\\ExampleTools')) {
        $rc = new ReflectionClass('\App\\Tools\\ExampleTools');
        foreach ($rc->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
            $found[$m->getName()] = ['class' => $rc->getName(), 'method' => $m->getName(), 'description' => 'example'];
        }
    }
    return $found;
}

$toolPaths = $config['tool_paths'] ?? [__DIR__ . '/src/Tools'];
$tools = findTools($toolPaths);

if (isset($opts['discover'])) {
    echo json_encode(['tools' => $tools], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(0);
}

if ($transport === 'stdio') {
    echo "Starting MCP server (stdio transport)\n";
    // simple loop that reads JSON lines from STDIN and responds with an echo or executes known tools
    $stdin = fopen('php://stdin', 'r');
    while (!feof($stdin)) {
        $line = trim(fgets($stdin));
        if ($line === '') continue;
        $req = json_decode($line, true);
        if (!$req) {
            echo json_encode(['error' => 'invalid json']) . PHP_EOL;
            continue;
        }
        $action = $req['action'] ?? null;
        if (!$action) {
            echo json_encode(['error' => 'missing action']) . PHP_EOL;
            continue;
        }
        if (!isset($tools[$action])) {
            echo json_encode(['error' => 'unknown tool', 'action' => $action]) . PHP_EOL;
            continue;
        }
        $tool = $tools[$action];
        $class = $tool['class'];
        $method = $tool['method'];
        $params = $req['params'] ?? [];
        try {
            $result = $class::$method(...array_values((array)$params));
            echo json_encode(['result' => $result]) . PHP_EOL;
        } catch (Throwable $e) {
            echo json_encode(['error' => 'execution error', 'msg' => $e->getMessage()]) . PHP_EOL;
        }
    }
    fclose($stdin);
    exit(0);
}

if ($transport === 'http') {
    // attempt to start a basic ReactPHP HTTP server if available
    if (!class_exists('\React\\Http\\HttpServer')) {
        fwrite(STDERR, "ReactPHP not available. Please run `composer install` to enable HTTP transport.\n");
        exit(2);
    }

    $host = $config['host'] ?? '127.0.0.1';
    $port = $config['port'] ?? 8080;

    // Use dynamic class resolution to avoid hard static references during analysis
    $loopClass = '\\React\\EventLoop\\Loop';
    $serverClass = '\\React\\Http\\Server';
    $responseClass = '\\React\\Http\\Message\\Response';
    $socketClass = '\\React\\Socket\\SocketServer';

    $loop = $loopClass::get();
    $server = new $serverClass(function ($request) use ($tools, $config, $responseClass) {
        $path = ltrim($request->getUri()->getPath(), '/');
        if ($path === '' || $path === 'index') {
            if (class_exists($responseClass)) return new $responseClass(200, ['Content-Type' => 'application/json'], json_encode(['tools' => array_keys($tools)]));
            return ['status' => 200, 'headers' => ['Content-Type' => 'application/json'], 'body' => json_encode(['tools' => array_keys($tools)])];
        }
        // path used as tool name
            if (!isset($tools[$path])) {
                if (class_exists($responseClass)) return new $responseClass(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'tool not found']));
                return ['status' => 404, 'headers' => ['Content-Type' => 'application/json'], 'body' => json_encode(['error' => 'tool not found'])];
        }
        $tool = $tools[$path];
        $params = $request->getQueryParams();
        try {
            $result = $tool['class']::{$tool['method']}(...array_values($params));
            if (class_exists($responseClass)) return new $responseClass(200, ['Content-Type' => 'application/json'], json_encode(['result' => $result]));
            return ['status' => 200, 'headers' => ['Content-Type' => 'application/json'], 'body' => json_encode(['result' => $result])];
        } catch (\Throwable $e) {
            if (class_exists($responseClass)) return new $responseClass(500, ['Content-Type' => 'application/json'], json_encode(['error' => 'execution error', 'msg' => $e->getMessage()]));
            return ['status' => 500, 'headers' => ['Content-Type' => 'application/json'], 'body' => json_encode(['error' => 'execution error', 'msg' => $e->getMessage()])];
        }
    });

    $socket = new $socketClass("{$host}:{$port}");
    $server->listen($socket);

    echo "HTTP server listening on http://{$host}:{$port}\n";
    $loop->run();
    exit(0);
}

fwrite(STDERR, "Unknown transport: {$transport}\n");
exit(1);
