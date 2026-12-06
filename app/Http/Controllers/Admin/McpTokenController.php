<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\McpToken;
use App\Models\User;
use App\Services\SecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class McpTokenController extends Controller
{
    public function index(): View
    {
        $tableReady = Schema::hasTable('mcp_tokens');
        $tokens = $tableReady
            ? McpToken::with('user:id,name,email,role')->latest()->get()
            : collect();

        $users = User::orderBy('name')->get(['id', 'name', 'email', 'role']);

        return view('admin.mcp-tokens.index', compact('tokens', 'users', 'tableReady'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'user_id' => 'nullable|integer|exists:users,id',
            'scopes' => 'nullable|array',
            'scopes.*' => 'string|in:public_read,articles_write,analytics_read,*',
            'days' => 'nullable|integer|min:1|max:3650',
        ]);

        $user = !empty($validated['user_id']) ? User::find((int) $validated['user_id']) : null;
        $scopes = !empty($validated['scopes']) ? array_values(array_unique($validated['scopes'])) : null;
        $expiresAt = !empty($validated['days']) ? now()->addDays((int) $validated['days']) : null;

        $issued = McpToken::issue($validated['name'], $user, $scopes, $expiresAt);

        SecurityService::logAudit(
            'mcp_token_created',
            'security',
            "Superadmin membuat token MCP '{$issued['token']->name}' (scopes: " . implode(',', $issued['token']->effectiveScopes()) . ').',
            (string) auth()->id()
        );

        return redirect()
            ->route('admin.mcp-tokens.index')
            ->with('new_mcp_token', $issued['plainTextToken'])
            ->with('new_mcp_token_name', $issued['token']->name)
            ->with('success', 'Token MCP baru berhasil dibuat. Salin token di bawah sekarang karena tidak akan ditampilkan lagi.');
    }

    public function revoke(McpToken $mcpToken): RedirectResponse
    {
        if ($mcpToken->revoked_at === null) {
            $mcpToken->update(['revoked_at' => now()]);

            SecurityService::logAudit(
                'mcp_token_revoked',
                'security',
                "Superadmin mencabut (revoke) token MCP '{$mcpToken->name}'.",
                (string) auth()->id()
            );
        }

        return redirect()
            ->route('admin.mcp-tokens.index')
            ->with('success', "Token '{$mcpToken->name}' telah dicabut (revoked).");
    }

    public function destroy(McpToken $mcpToken): RedirectResponse
    {
        $name = $mcpToken->name;
        $mcpToken->delete();

        SecurityService::logAudit(
            'mcp_token_deleted',
            'security',
            "Superadmin menghapus token MCP '{$name}'.",
            (string) auth()->id()
        );

        return redirect()
            ->route('admin.mcp-tokens.index')
            ->with('success', "Token '{$name}' berhasil dihapus.");
    }
}
