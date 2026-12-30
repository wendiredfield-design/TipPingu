<?php

use App\Http\Middleware\DonationSubmissionDiagnostics;
use App\Services\DonationDiagnostics as DonationDiagnosticEvents;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Railway terminates TLS at its edge proxy; trust its X-Forwarded-* headers
        // so generated URLs (assets, signed media, password reset) use https.
        $middleware->trustProxies(at: '*');
        $middleware->prependToGroup('web', DonationSubmissionDiagnostics::class);
        $middleware->prependToGroup('api', DonationSubmissionDiagnostics::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $correlationId = $request->attributes->get(DonationDiagnosticEvents::CORRELATION_ATTRIBUTE);
            if (is_string($correlationId)) {
                $response->headers->set('X-Donation-Correlation-ID', $correlationId);

                $category = match ($response->getStatusCode()) {
                    419 => 'csrf',
                    422 => 'validation',
                    429 => 'rate_limited',
                    409 => 'request_error',
                    502 => 'gateway',
                    503 => 'unavailable',
                    default => $response->getStatusCode() >= 500 ? 'internal_error' : 'request_error',
                };
                app(DonationDiagnosticEvents::class)->record('donation.submit.failed', [
                    'category' => $category,
                    'status' => $response->getStatusCode(),
                    'exception_class' => $exception::class,
                ]);
            }

            return $response;
        });
    })->create();
