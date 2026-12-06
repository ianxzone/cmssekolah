<?php

namespace App\Http\Middleware;

use App\Models\McpToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class McpAuthMiddleware
{
    /**
     * Authenticate incoming MCP requests via per-user McpToken or fallback MCP_API_TOKEN.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && !$request->secure()) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => [
                    'code' => -32000,
                    'message' => 'HTTPS is required for MCP endpoint in production.',
                ],
            ], 403);
        }

        $providedToken = $request->bearerToken() ?: (string) $request->header('X-MCP-Token', '');

        if ($providedToken === '') {
            return $this->unauthorized($request, 'Unauthorized: missing MCP Bearer token.');
        }

        // 1. Check per-user database token (with role & scope)
        if (Schema::hasTable('mcp_tokens')) {
            $tokenRecord = McpToken::findActive($providedToken);
            if ($tokenRecord !== null) {
                $tokenRecord->forceFill(['last_used_at' => now()])->saveQuietly();

                $request->attributes->set('mcp_token', $tokenRecord);
                $request->attributes->set('mcp_user', $tokenRecord->user);
                $request->attributes->set('mcp_scopes', $tokenRecord->effectiveScopes());

                return $next($request);
            }
        }

        // 2. Fallback to static env token (superadmin scope) if configured
        $envToken = (string) config('mcp.token', '');
        if ($envToken !== '' && hash_equals($envToken, $providedToken)) {
            $request->attributes->set('mcp_token', null);
            $request->attributes->set('mcp_user', null);
            $request->attributes->set('mcp_scopes', ['*']);

            return $next($request);
        }

        return $this->unauthorized($request, 'Unauthorized: invalid, expired, or revoked MCP token.');
    }

    protected function unauthorized(Request $request, string $message): Response
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $request->input('id'),
            'error' => [
                'code' => -32001,
                'message' => $message,
            ],
        ], 401);
    }
}
