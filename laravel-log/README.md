# Laravel Log

Ini cuma snippet saya buat implementasi request logging di laravel.  
Snippet ini cuma leverage logging system yang udah ada di laravel. pake format json biar enak diparsing

Ini bakal log semua API request dan WEB request yang methodnya `POST`, `PUT`, `DELETE`, `PATCH`

## Dependencies

1. [jenssegers/agent](https://github.com/jenssegers/agent)

## How To

1. install dependencies

```
composer require jenssegers/agent
```

2. Buat Folder `app/Services` (jika belum ada)
3. Copy file `AgentService.php` ke dalam folder `Services`
4. Copy file `LogService.php` ke dalam folder `Services`
5. Buat channel log baru "activity"
    1. Buka file `config/logging.php`
    2. Didalam array `"channels"`, tambahkan kode dibawah ini (dapat diubah sesuai kebutuhan)

    ```php
    ....

    'activity' => [
        'driver' => 'daily',
        'path' => storage_path('logs/activity.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'replace_placeholders' => true,
        'formatter' => Monolog\Formatter\JsonFormatter::class,
        'days' => 14,
    ],

    ....

    ```

    3. (opsional) update default log channel menjadi activity


    ```php
    'default' => env('LOG_CHANNEL', 'stack'),

    ....

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', env('LOG_STACK', 'single,activity')),
            'ignore_exceptions' => false,
        ],

    ....
    ```

6. Register `AgentService` & `LogService` ke Service Providers
    1. Buka file `app/Providers/AppServiceProvider.php`
    2. Pada method `register()` tambahkan kode dibawah ini:

    ```php
    ....

    $this->app->singleton(LogService::class, function ($app) {
        return new LogService(
            agentService: $app->make(AgentService::class)
        );
    });

    ....

    ```

7. Salin file `RequestLoggingMiddleware.php` ke dalam folder `app/Http/Middleware`
8. Daftarkan middleware (:q

9. Done

