<?php

namespace App\Http\Controllers;

use App\Services\Mcp\AdsAnalyticsTools;
use App\Services\Mcp\ArticleTools;
use App\Services\Mcp\PpdbAnalyticsTools;
use App\Services\Mcp\SchoolPublicTools;
use App\Services\SecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class McpController extends Controller
{
    /**
     * Required scope for each MCP tool.
     */
    protected const TOOL_SCOPES = [
        'list_categories_and_tags' => 'public_read',
        'list_articles' => 'public_read',
        'get_article' => 'public_read',
        'get_school_directory' => 'public_read',
        'create_guestbook_lead' => 'guestbook_write',
        'create_article_draft' => 'articles_write',
        'update_article_draft' => 'articles_write',
        'list_media' => 'articles_write',
        'build_utm_link' => 'articles_write',
        'get_ppdb_summary' => 'analytics_read',
        'get_ads_performance' => 'analytics_read',
        'get_campaign_roi' => 'analytics_read',
    ];

    public function __construct(
        protected ArticleTools $articleTools,
        protected PpdbAnalyticsTools $ppdbTools,
        protected AdsAnalyticsTools $adsTools,
        protected SchoolPublicTools $schoolTools,
    ) {
    }

    /**
     * Health / metadata endpoint for authenticated GET /mcp probes.
     */
    public function info(Request $request): JsonResponse
    {
        $mcpUser = $request->attributes->get('mcp_user');
        $mcpToken = $request->attributes->get('mcp_token');

        return response()->json([
            'name' => config('mcp.server_name', 'sdit-cms-mcp'),
            'version' => config('mcp.server_version', '1.0.0'),
            'protocolVersion' => config('mcp.protocol_version', '2025-03-26'),
            'transport' => 'streamable-http',
            'status' => 'ready',
            'auth' => [
                'token_name' => $mcpToken?->name ?? 'env_default',
                'user_id' => $mcpUser?->id,
                'user_name' => $mcpUser?->name,
                'role' => $mcpUser?->role ?? ($mcpToken ? 'public_bot' : 'superadmin'),
                'scopes' => $request->attributes->get('mcp_scopes', ['*']),
            ],
        ]);
    }

    /**
     * Handle MCP JSON-RPC 2.0 requests over Streamable HTTP (POST /mcp).
     */
    public function handle(Request $request): JsonResponse|Response
    {
        $payload = $request->json()->all();
        $id = $payload['id'] ?? null;
        $method = $payload['method'] ?? null;
        $params = $payload['params'] ?? [];

        if (($payload['jsonrpc'] ?? null) !== '2.0' || !is_string($method) || $method === '') {
            return $this->jsonRpcError($id, -32600, 'Invalid JSON-RPC 2.0 request.', 400);
        }

        // Notifications (no id) such as notifications/initialized return 202 Accepted.
        if ($id === null && str_starts_with($method, 'notifications/')) {
            return response('', 202);
        }

        return match ($method) {
            'initialize' => $this->jsonRpcResult($id, [
                'protocolVersion' => config('mcp.protocol_version', '2025-03-26'),
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                ],
                'serverInfo' => [
                    'name' => config('mcp.server_name', 'sdit-cms-mcp'),
                    'version' => config('mcp.server_version', '1.0.0'),
                ],
            ]),
            'ping' => $this->jsonRpcResult($id, (object) []),
            'tools/list' => $this->jsonRpcResult($id, [
                'tools' => $this->allowedToolDefinitions($request),
            ]),
            'tools/call' => $this->handleToolCall($request, $id, $params),
            default => $this->jsonRpcError($id, -32601, "Method not found: {$method}", 404),
        };
    }

    protected function allowedToolDefinitions(Request $request): array
    {
        $all = array_merge(
            ArticleTools::definitions(),
            SchoolPublicTools::definitions(),
            PpdbAnalyticsTools::definitions(),
            AdsAnalyticsTools::definitions()
        );

        return array_values(array_filter($all, function (array $tool) use ($request) {
            $required = self::TOOL_SCOPES[$tool['name']] ?? '*';
            return $this->hasScope($request, $required);
        }));
    }

    protected function handleToolCall(Request $request, mixed $id, array $params): JsonResponse
    {
        $toolName = $params['name'] ?? null;
        $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        if (!is_string($toolName) || $toolName === '') {
            return $this->jsonRpcError($id, -32602, 'Missing tool name.', 400);
        }

        if (!array_key_exists($toolName, self::TOOL_SCOPES)) {
            return $this->jsonRpcError($id, -32601, "Unknown tool: {$toolName}", 404);
        }

        $requiredScope = self::TOOL_SCOPES[$toolName];
        if (!$this->hasScope($request, $requiredScope)) {
            $this->audit($request, 'mcp_forbidden', "Token lacks scope '{$requiredScope}' for tool '{$toolName}'.");

            return $this->jsonRpcResult($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => "Forbidden: your MCP token does not have '{$requiredScope}' permission to call '{$toolName}'.",
                    ],
                ],
                'isError' => true,
            ]);
        }

        $mcpUser = $request->attributes->get('mcp_user');
        $canViewDrafts = $this->hasScope($request, 'articles_write');

        try {
            $result = match ($toolName) {
                'list_categories_and_tags' => $this->articleTools->listCategoriesAndTags(),
                'list_articles' => $this->articleTools->listArticles($arguments, $canViewDrafts),
                'get_article' => $this->articleTools->getArticle($arguments, $canViewDrafts),
                'get_school_directory' => $this->schoolTools->getSchoolDirectory($arguments),
                'create_guestbook_lead' => $this->schoolTools->createGuestbookLead($arguments),
                'create_article_draft' => $this->articleTools->createArticleDraft($arguments, $mcpUser?->id),
                'update_article_draft' => $this->articleTools->updateArticleDraft($arguments),
                'list_media' => $this->articleTools->listMedia($arguments),
                'build_utm_link' => $this->articleTools->buildUtmLink($arguments),
                'get_ppdb_summary' => $this->ppdbTools->getPpdbSummary($arguments),
                'get_ads_performance' => $this->adsTools->getAdsPerformance($arguments),
                'get_campaign_roi' => $this->adsTools->getCampaignRoi($arguments),
            };

            $this->audit($request, 'mcp_tool_call', "Executed MCP tool '{$toolName}'.");

            return $this->jsonRpcResult($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                    ],
                ],
                'isError' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('MCP tool execution failed', [
                'tool' => $toolName,
                'user_id' => $mcpUser?->id,
                'error' => $e->getMessage(),
            ]);

            return $this->jsonRpcResult($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Error: ' . $e->getMessage(),
                    ],
                ],
                'isError' => true,
            ]);
        }
    }

    protected function hasScope(Request $request, string $requiredScope): bool
    {
        $scopes = $request->attributes->get('mcp_scopes', []);
        return in_array('*', $scopes, true) || in_array($requiredScope, $scopes, true);
    }

    protected function audit(Request $request, string $action, string $description): void
    {
        try {
            if (!Schema::hasTable('audit_logs')) {
                return;
            }
            $mcpUser = $request->attributes->get('mcp_user');
            $mcpToken = $request->attributes->get('mcp_token');
            $actor = $mcpToken ? "[MCP:{$mcpToken->name}] " : '[MCP:env] ';
            SecurityService::logAudit($action, 'mcp', $actor . $description, $mcpUser?->id ? (string) $mcpUser->id : null);
        } catch (\Throwable) {
            // Never fail an MCP call due to audit logging
        }
    }

    protected function jsonRpcResult(mixed $id, array|object $result): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ]);
    }

    protected function jsonRpcError(mixed $id, int $code, string $message, int $httpStatus = 400): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $httpStatus);
    }
}
