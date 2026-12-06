<?php

namespace Tests\Feature;

use App\Models\AdCampaignMetric;
use App\Models\McpToken;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ads\AdsCredentialStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdsAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmin_can_access_and_update_ads_credentials(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $author = User::factory()->create(['role' => User::ROLE_AUTHOR]);

        // Admin & Author are forbidden (403)
        $this->actingAs($admin)->get('/admin/ads/credentials')->assertStatus(403);
        $this->actingAs($admin)->post('/admin/ads/credentials', [])->assertStatus(403);
        $this->actingAs($author)->get('/admin/ads/credentials')->assertStatus(403);

        // Superadmin can view & save credentials
        $this->actingAs($superadmin)->get('/admin/ads/credentials')->assertOk();

        $this->actingAs($superadmin)->post('/admin/ads/credentials', [
            'meta_ads_account_id' => 'act_999888',
            'meta_ads_access_token' => 'super-secret-meta-token-123',
            'google_ads_customer_id' => '123-456-7890',
            'google_ads_developer_token' => 'dev-secret-xyz',
        ])->assertRedirect('/admin/ads/credentials');

        $this->assertEquals('act_999888', Setting::get('meta_ads_account_id'));
        $this->assertStringStartsWith('enc:', (string) Setting::get('meta_ads_access_token'));
        $this->assertNotEquals('super-secret-meta-token-123', Setting::get('meta_ads_access_token'));
        $this->assertEquals('super-secret-meta-token-123', AdsCredentialStore::getSecret('meta_ads_access_token', 'META_ADS_ACCESS_TOKEN'));

        // Secrets must NOT be echoed back in the HTML view
        $page = $this->actingAs($superadmin)->get('/admin/ads/credentials')->assertOk();
        $page->assertDontSee('super-secret-meta-token-123');
        $page->assertDontSee('dev-secret-xyz');
        $page->assertSee('Tersimpan');
    }

    public function test_admin_can_view_ads_performance_without_credentials_link(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $author = User::factory()->create(['role' => User::ROLE_AUTHOR]);

        AdCampaignMetric::create([
            'platform' => AdCampaignMetric::PLATFORM_GOOGLE,
            'account_id' => '1234567890',
            'campaign_id' => 'g_1',
            'campaign_name' => 'Search SDIT',
            'utm_campaign' => 'search_sdit',
            'date' => now()->toDateString(),
            'impressions' => 1000,
            'clicks' => 80,
            'spend' => 160000,
            'currency' => 'IDR',
            'conversions' => 4,
        ]);

        // Author cannot view ads performance
        $this->actingAs($author)->get('/admin/ads/performance')->assertStatus(403);

        // Admin can view ads performance, sees campaign data, but does NOT see credentials link
        $res = $this->actingAs($admin)->get('/admin/ads/performance')->assertOk();
        $res->assertSee('Search SDIT');
        $res->assertDontSee('/admin/ads/credentials');
    }

    public function test_only_superadmin_can_manage_mcp_tokens(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $author = User::factory()->create(['role' => User::ROLE_AUTHOR]);

        // Admin & Author cannot access MCP token management
        $this->actingAs($admin)->get('/admin/mcp-tokens')->assertStatus(403);
        $this->actingAs($author)->get('/admin/mcp-tokens')->assertStatus(403);

        // Superadmin creates a token via UI
        $createRes = $this->actingAs($superadmin)->post('/admin/mcp-tokens', [
            'name' => 'Grok Bot UI Test',
            'user_id' => $author->id,
            'scopes' => ['articles_write'],
            'days' => 30,
        ])->assertRedirect('/admin/mcp-tokens');

        $createRes->assertSessionHas('new_mcp_token');
        $plainToken = session('new_mcp_token');

        // Issued token works on /mcp
        $this->withToken($plainToken)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ])->assertOk();

        // Superadmin revokes token -> /mcp rejects it
        $record = McpToken::where('name', 'Grok Bot UI Test')->firstOrFail();
        $this->actingAs($superadmin)->patch("/admin/mcp-tokens/{$record->id}/revoke")
            ->assertRedirect('/admin/mcp-tokens');

        $this->withToken($plainToken)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ])->assertStatus(401);
    }
}
