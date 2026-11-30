<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);

        $middleware->web(append: [AddSecurityHeaders::class]);

        // Reject unexpected Host headers in production so a poisoned Host
        // cannot be stored as an external post-login "intended" URL.
        $middleware->trustHosts(static function (): array {
            $hosts = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) config('app.trusted_hosts', '')),
            )));

            if ($hosts === []) {
                $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

                if (is_string($appHost) && $appHost !== '') {
                    $hosts[] = $appHost;
                }

                foreach (['localhost', '127.0.0.1'] as $developmentHost) {
                    if (! in_array($developmentHost, $hosts, true)) {
                        $hosts[] = $developmentHost;
                    }
                }
            }

            return $hosts;
        }, false);

        // Deployments behind a known reverse proxy can opt in explicitly.
        $proxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        )));

        if ($proxies !== []) {
            $middleware->trustProxies($proxies);
        }

        // Any guest who reaches a protected page is sent to the sign-in form.
        $middleware->redirectGuestsTo(fn () => route('login'));

        // A signed-in administrator who ends up on the sign-in form again
        // goes straight back to the dashboard.
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $message = 'This request is larger than the server accepts, so nothing was saved. If you were uploading a file, choose a smaller file and try again. If it continues with a file within the form limit, the server request limit may need to be raised.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return response()->view('errors.413', [
                'isProfileUpload' => $request->is('admin/profile'),
                'message' => $message,
            ], 413);
        });
    })->create();
