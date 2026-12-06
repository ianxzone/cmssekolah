<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McpToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token_hash',
        'scopes',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $casts = [
        'scopes' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Issue a new MCP token and return both the model and the plain-text secret (shown once).
     *
     * @return array{token: self, plainTextToken: string}
     */
    public static function issue(
        string $name,
        ?User $user = null,
        ?array $scopes = null,
        ?\DateTimeInterface $expiresAt = null
    ): array {
        $plain = 'mcp_' . bin2hex(random_bytes(24));

        $record = self::create([
            'user_id' => $user?->id,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'scopes' => $scopes,
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $record,
            'plainTextToken' => $plain,
        ];
    }

    /**
     * Look up an active (non-revoked, non-expired) token by its plain-text Bearer value.
     */
    public static function findActive(string $plainText): ?self
    {
        if ($plainText === '') {
            return null;
        }

        $record = self::with('user')
            ->where('token_hash', hash('sha256', $plainText))
            ->whereNull('revoked_at')
            ->first();

        if (!$record) {
            return null;
        }

        if ($record->expires_at !== null && $record->expires_at->isPast()) {
            return null;
        }

        return $record;
    }

    /**
     * Resolve effective scopes based on explicit token scopes or the owning user's role.
     *
     * @return array<int, string>
     */
    public function effectiveScopes(): array
    {
        if (is_array($this->scopes) && count($this->scopes) > 0) {
            return $this->scopes;
        }

        $role = $this->user?->role;

        return match ($role) {
            User::ROLE_SUPERADMIN, User::ROLE_ADMIN, User::ROLE_EDITOR => ['*'],
            User::ROLE_AUTHOR, User::ROLE_CONTRIBUTOR => ['public_read', 'articles_write'],
            default => ['public_read'],
        };
    }

    public function hasScope(string $requiredScope): bool
    {
        $scopes = $this->effectiveScopes();

        return in_array('*', $scopes, true) || in_array($requiredScope, $scopes, true);
    }
}
