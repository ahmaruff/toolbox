# Laravel Error Handler

Kalo develop API di laravel, kita harus handle response ketika terjadi error.  

Umumnya setiap aplikasi punya struktur API response-nya tersendiri,  
Sehingga sering kali setiap terjadi error kita harus handle struktur API response-nya, dan itu lama-lama jadi tedious.

Oleh karena itu saya bikin handle ini, agar ketika throw error, sudah otomatis response-nya sesuai dengan struktur API response kita.

---

Karena sejak laravel 11, Code Boilerplate-nya agak berubah, jadi ini saya kasih 2 cara, buat laravel <= 10, kita langsung ubah di `app/Exceptions/Handler.php`.
Sedangkan untuk laravel >= 11, kita pake Custom Service.

## Laravel 10 Kebawah

Copy file `Handler.php` dan replace file yang ada di `app/Exceptions/Handler.php`


## Laravel 11 Keatas

1. Copy file `ExceptionHandlerService.php` to `app/Services`
2. Update AppServiceProviders to register the service`
    1. Buka file `app/Providers/AppServiceProvider.php`
    2. Pada method `register()` tambahkan kode dibawah ini:

    ```php
    ....

    $this->app->bind(ExceptionHandlerService::class, function ($app) {
        return new ExceptionHandlerService(
            logService: $app->make(LogService::class)
        );
    });

    ....

    ```

3. Panggil Error Handler Service tadi ketika terjadi error
    1. Buka file `bootstrap/app.php`
    2. Tambah chain method call `withException()`, contohnya seperti dibawah ini (sesuaikan dengan jebutuhan:

    ```php
    <?php

    use Illuminate\Foundation\Application;
    use Illuminate\Foundation\Configuration\Exceptions;
    use Illuminate\Foundation\Configuration\Middleware;

    return Application::configure(basePath: dirname(__DIR__))
        ->withExceptions(function (Exceptions $exceptions): void {
            $exceptions->dontFlash([
                'current_password',
                'password',
                'password_confirmation',
            ]);

            // Single exception handler that routes to service
            $exceptions->render(function (Throwable $e) {
                return app(App\Services\ExceptionHandlerService::class)->handle($e);
            });
        })->create();

    ```

