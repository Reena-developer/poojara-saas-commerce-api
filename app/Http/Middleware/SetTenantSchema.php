<?php

namespace App\Http\Middleware;

use App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantSchema
{
    public function __construct(
        private readonly TenantManager $tenantManager
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isMerchant()) {
            $tenant = $user->tenant;

            if (! $tenant || ! $tenant->isApproved()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Merchant account is pending approval.',
                    'status'  => $tenant?->status ?? 'unknown',
                ], 403);
            }

            $this->tenantManager->setTenant($tenant);
        }

        $response = $next($request);

        if ($user?->isMerchant()) {
            $this->tenantManager->resetToPublic();
        }

        return $response;
    }
}