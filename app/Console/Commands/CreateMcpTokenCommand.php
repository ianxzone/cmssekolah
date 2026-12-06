<?php

namespace App\Console\Commands;

use App\Models\McpToken;
use App\Models\User;
use Illuminate\Console\Command;

class CreateMcpTokenCommand extends Command
{
    protected $signature = 'mcp:token
        {name : Label for the token (e.g. "Claude Humas" or "Grok Bot CS")}
        {--user= : User ID or email to bind this token to (optional for public_read bot)}
        {--scopes= : Comma-separated scopes (public_read,articles_write,analytics_read,*)}
        {--days= : Optional expiration in days}';

    protected $description = 'Issue a per-user or bot MCP Bearer token with role-based scopes';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $userOption = $this->option('user');
        $scopesOption = $this->option('scopes');
        $daysOption = $this->option('days');

        $user = null;
        if ($userOption !== null && $userOption !== '') {
            $user = is_numeric($userOption)
                ? User::find((int) $userOption)
                : User::where('email', $userOption)->first();

            if (!$user) {
                $this->error("User not found: {$userOption}");
                return self::FAILURE;
            }
        }

        $scopes = null;
        if ($scopesOption !== null && $scopesOption !== '') {
            $scopes = array_values(array_filter(array_map('trim', explode(',', (string) $scopesOption))));
        }

        $expiresAt = ($daysOption !== null && is_numeric($daysOption))
            ? now()->addDays((int) $daysOption)
            : null;

        $issued = McpToken::issue($name, $user, $scopes, $expiresAt);

        $this->info('MCP token created successfully (copy this now; it will not be shown again):');
        $this->line('');
        $this->line('  Token      : ' . $issued['plainTextToken']);
        $this->line('  Name       : ' . $issued['token']->name);
        $this->line('  User       : ' . ($user ? "{$user->name} (id={$user->id}, role={$user->role})" : 'none (bot)'));
        $this->line('  Scopes     : ' . implode(', ', $issued['token']->effectiveScopes()));
        $this->line('  Expires At : ' . ($expiresAt ? $expiresAt->toDateTimeString() : 'never'));
        $this->line('');

        return self::SUCCESS;
    }
}
