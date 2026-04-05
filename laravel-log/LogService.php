<?php

// app/Services/LogService.php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogService
{
    protected $request;

    protected $logData;

    protected $startTime;

    protected AgentService $agentService;

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAIL = 'fail';

    public const STATUS_ERROR = 'error';

    public const LEVEL_DEBUG = 'debug';

    public const LEVEL_INFO = 'info';

    public const LEVEL_NOTICE = 'notice';

    public const LEVEL_WARNING = 'warning';

    public const LEVEL_ERROR = 'error';

    public const LEVEL_CRITICAL = 'critical';

    public const LEVEL_ALERT = 'alert';

    public const LEVEL_EMERGENCY = 'emergency';

    public function __construct(AgentService $agentService)
    {
        $requestId = App::bound('request_id') ? App::make('request_id') : Str::uuid();

        $this->start();

        $this->logData = [
            'meta' => [
                'request_id' => $requestId,
                'status' => self::STATUS_SUCCESS,
                'level' => self::LEVEL_INFO,
                'code' => 200,
                'task' => 'default_task',
                'message' => 'Success',
                'duration_ms' => 0,
            ],

            'request' => [
                'method' => null,
                'url' => null,
                'ip' => null,
                'data' => null,
                'agent' => [
                    'browser' => null,
                    'platform' => null,
                    'device' => null,
                ],
            ],

            'user' => [
                'id' => null,
                'email' => null,
            ],

            'response' => [
                'data' => null,
            ],

            'error' => [
                'message' => null,
                'file' => null,
                'line' => null,
                'trace' => null,
                'type' => null,
                'class' => null,
            ],

            'timestamp' => [
                'utc' => Carbon::now()->utc()->toIso8601ZuluString(),
                'local' => Carbon::now()->setTimezone('Asia/Jakarta')->toIso8601String(),
            ],

            'app_version' => config('app.version', null),
            'app_env' => config('app.env', null),
            'app_service' => config('app.service', null),
        ];

        $this->agentService = $agentService;
    }

    public function status(string $status): self
    {
        $this->logData['meta']['status'] = strtolower($status);

        return $this;
    }

    public function level(string $level): self
    {
        $this->logData['meta']['level'] = strtolower($level);

        return $this;
    }

    public function code(int $code): self
    {
        $this->logData['meta']['code'] = $code;

        return $this;
    }

    public function message(string $message): self
    {
        $this->logData['meta']['message'] = $message;

        return $this;
    }

    public function task(?string $task = null): self
    {
        $this->logData['meta']['task'] = $task ?? $this->getDefaultTaskName();

        return $this;
    }

    public function cli(): self
    {
        $this->startTime = microtime(true);

        $this->logData['request'] = [
            'method' => 'CLI',
            'url' => implode(' ', $_SERVER['argv'] ?? []),
            'ip' => gethostbyname(gethostname()),
            'data' => null,
            'agent' => [
                'device' => 'cli',
                'platform' => PHP_OS,
                'platform_version' => null,
                'browser' => php_uname('s'),
                'browser_version' => null,
            ],
        ];

        $user = Auth::user();
        if ($user) {
            $this->logData['user']['id'] = $user->id;
            $this->logData['user']['email'] = $user->email;
        }

        return $this;
    }

    public function request(Request $request): self
    {
        $this->request = $request;
        $this->startTime = microtime(true);

        $this->logData['request']['method'] = $request->method();
        $this->logData['request']['url'] = $request->fullUrl();
        $this->logData['request']['ip'] = $request->ip();

        // Only include request data for mutations or errors
        if (in_array($request->method(), ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $this->logData['request']['data'] = $this->sanitizeRequestData($request->all());
        }

        $user = Auth::user();
        if ($user) {
            $this->logData['user']['id'] = $user->id;
            $this->logData['user']['email'] = $user->email;
        }

        return $this;
    }

    public function response($response): self
    {
        if ($response instanceof \Illuminate\Http\JsonResponse) {
            $response = $response->getData(true);
        }

        if (is_array($response)) {
            $this->logData['response']['data'] = $this->sanitizeRequestData($response);
        } else {
            $this->logData['response']['data'] = is_string($response)
                ? substr($response, 0, 500) . '...'
                : $response;
        }

        return $this;
    }

    public function error(\Throwable $error): self
    {
        $this->logData['meta']['status'] = self::STATUS_ERROR;
        $this->logData['meta']['level'] = self::LEVEL_ERROR;

        // Just the first 3 calls to see the immediate cause
        $stack = collect($error->getTrace())->take(3)->map(function ($frame) {
            return sprintf(
                "%s:%s (%s)",
                $frame['file'] ?? 'internal',
                $frame['line'] ?? '0',
                $frame['function'] ?? 'unknown'
            );
        })->toArray();

        $this->logData['error'] = [
            'message' => $error->getMessage(),
            'file'    => $error->getFile(),
            'line'    => $error->getLine(),
            'type'    => class_basename($error),
            'stack'   => $stack
        ];

        return $this;
    }

    public function data(array $data): self
    {
        $data = $this->sanitizeRequestData($data);

        // Allow adding custom data at root level
        foreach ($data as $key => $value) {
            // Don't overwrite existing structure
            if (! in_array($key, ['meta', 'request', 'user', 'response', 'error', 'timestamp'])) {
                $this->logData[$key] = $value;
            }
        }

        return $this;
    }

    public function start(): self
    {
        $this->startTime = microtime(true);

        return $this;
    }

    public function save(): bool
    {
        // Calculate duration
        if ($this->startTime) {
            $this->logData['meta']['duration_ms'] = (int) round((microtime(true) - $this->startTime) * 1000, 0);
        }

        // Include user agent data if available
        if ($this->request) {
            $agent = $this->agentService->getAgent($this->request);
            $this->logData['request']['agent'] = $agent;
        } elseif (app()->runningInConsole()) {
            $this->cli();
        }

        // Clean up empty nested objects
        // $this->logData = $this->removeEmptyObjects($this->logData);

        if (empty($this->logData['meta']['task'])) {
            $this->logData['meta']['task'] = $this->getDefaultTaskName();
        }

        // Log using the level
        $level = $this->logData['meta']['level'] ?? 'info';

        if (method_exists(Log::channel('activity'), $level)) {
            Log::channel('activity')->$level($this->logData['meta']['message'], $this->logData);
        } else {
            Log::channel('activity')->debug('[Invalid level fallback] '.$this->logData['meta']['message'], $this->logData);
        }

        return true;
    }

    private function sanitizeRequestData(array $data, int $depth = 0): array
    {
        // Limit recursion depth to prevent memory issues
        if ($depth > 5) {
            return ['... [MAX DEPTH REACHED]'];
        }

        $sensitive = ['password', 'password_confirmation', 'token', 'access_token', 'credentials', 'secret'];

        // Limit the number of keys we log (e.g., if someone sends an array of 1000 items)
        if (count($data) > 50) {
            $data = array_slice($data, 0, 50, true);
            $data['... [ADDITIONAL KEYS TRUNCATED]'] = true;
        }

        foreach ($data as $key => $value) {
            // 1. Remove Sensitive Fields
            if (in_array(strtolower($key), $sensitive)) {
                $data[$key] = '[FILTERED]';
                continue;
            }

            // 2. Handle Nested Arrays
            if (is_array($value)) {
                $data[$key] = $this->sanitizeRequestData($value, $depth + 1);
            }
            // 3. Truncate Long Strings
            elseif (is_string($value) && strlen($value) > 500) {
                $data[$key] = substr($value, 0, 500) . '... [TRUNCATED]';
            }
        }

        return $data;
    }

    private function removeEmptyObjects(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // Remove null values from nested arrays
                $cleaned = array_filter($value, function ($v) {
                    return $v !== null;
                });

                // If nested array is empty after cleaning, remove it
                if (empty($cleaned)) {
                    unset($data[$key]);
                } else {
                    $data[$key] = $cleaned;
                }
            } elseif ($value === null) {
                unset($data[$key]);
            }
        }

        return $data;
    }

    private function getDefaultTaskName(): ?string
    {
        // 1. Try to get the Laravel Route Name (e.g., 'orders.store')
        if ($this->request && $this->request->route()) {
            return $this->request->route()->getName() ?? $this->request->path();
        }

        // 2. If CLI, get the command name
        if (app()->runningInConsole()) {
            return $_SERVER['argv'][1] ?? 'cli_command';
        }

        return 'default_task';
    }

    public function detectContext($request = null): self
    {
        if ($request && $request instanceof Request) {
            return $this->request($request);
        }

        if (app()->runningInConsole()) {
            return $this->cli();
        }

        return $this;
    }
}
