<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\DonationDiagnostics as Diagnostics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DonationSubmissionDiagnostics
{
    public function __construct(private Diagnostics $diagnostics) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! in_array($request->path(), ['donations', 'api/donations'], true)) {
            return $next($request);
        }

        $correlationId = (string) Str::uuid();
        $request->attributes->set(Diagnostics::CORRELATION_ATTRIBUTE, $correlationId);
        $this->diagnostics->record('donation.submit.received');

        $response = $next($request);
        $response->headers->set('X-Donation-Correlation-ID', $correlationId);

        return $response;
    }
}
