<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Middleware\UserLanguageMiddleware;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'setUserLanguage' => UserLanguageMiddleware::class,
            'role'               => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'         => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route('admin.task.index'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 419 — устаревший CSRF-токен или потерянная сессия (страница входа открыта давно, кнопка «Назад»,
        // cookie сессии перезаписана другим сайтом на том же IP). Вместо страницы ошибки: сбрасываем сессию
        // (браузер получит новую cookie и свежий токен) и возвращаем на страницу входа с сообщением.
        // AJAX/JSON-запросы получают 419 как раньше.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419
                || ! $e->getPrevious() instanceof TokenMismatchException
                || $request->expectsJson()) {
                return null;
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect('/')->with('auth_notice', __('auth.session_expired'));
        });
    })->create();
