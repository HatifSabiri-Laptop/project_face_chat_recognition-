<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyIngestionApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedKey = (string) config('services.ingestion.api_key');
        $providedKey = (string) $request->header('X-API-KEY', '');

        if ($expectedKey === '') {
            return response()->json([
                'message' => 'Ingestion API key is not configured on the server.',
            ], 500);
        }

        if ($providedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            return response()->json([
                'message' => 'Unauthorized. Invalid or missing X-API-KEY header.',
            ], 401);
        }

        return $next($request);
    }
}