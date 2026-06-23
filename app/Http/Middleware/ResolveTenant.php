<?php

namespace App\Http\Middleware;

use App\Repositories\TenantRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantRepository $tenantRepository,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-Key');

        if (empty($apiKey)) {
            return response()->json(['message' => 'Missing X-API-Key header'], 401);
        }

        $tenant = $this->tenantRepository->findByApiKey($apiKey);

        if ($tenant === null) {
            return response()->json(['message' => 'Invalid API key'], 401);
        }

        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
