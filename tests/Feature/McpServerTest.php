<?php

namespace Tests\Feature;

use App\Models\AdCampaignMetric;
use App\Models\Category;
use App\Models\Extracurricular;
use App\Models\GuestBookEntry;
use App\Models\McpToken;
use App\Models\Media;
use App\Models\Post;
use App\Models\PpdbEvent;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ads\AdsCredentialStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    protected string $token = 'test-mcp-secret-token';

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('mcp.token', $this->token);
    }

    public function test_mcp_rejects_missing_or_invalid_token(): void
    {
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertStatus(401);

        $this->withToken('wrong-token')->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertStatus(401);
    }

    public function test_mcp_initialize_and_tools_list(): void
    {
        $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'sdit-cms-mcp');

        $response = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ])->assertOk();

        $toolNames = collect($response->json('result.tools'))->pluck('name')->all();
        $this->assertEquals([
            'list_categories_and_tags',
            'list_articles',
            'get_article',
            'create_article_draft',
            'update_article_draft',
            'list_media',
            'build_utm_link',
            'get_school_directory',
            'create_guestbook_lead',
            'get_ppdb_summary',
            'get_ads_performance',
            'get_campaign_roi',
        ], $toolNames);
    }

    public function test_mcp_per_user_author_token_attributes_post_and_blocks_analytics(): void
    {
        $author = User::factory()->create(['role' => User::ROLE_AUTHOR]);
        $issued = McpToken::issue('Claude Humas', $author);
        $category = Category::create(['name' => 'Prestasi', 'slug' => 'prestasi']);

        // Author sees article tools, NOT get_ppdb_summary
        $listRes = $this->withToken($issued['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ])->assertOk();

        $toolNames = collect($listRes->json('result.tools'))->pluck('name')->all();
        $this->assertNotContains('get_ppdb_summary', $toolNames);
        $this->assertContains('create_article_draft', $toolNames);

        // Author creates a draft -> post.user_id must match $author->id
        $createRes = $this->withToken($issued['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_article_draft',
                'arguments' => [
                    'title' => 'Berita Kegiatan Humas',
                    'category_id' => $category->id,
                    'content' => '<p>Konten berita sekolah.</p>',
                ],
            ],
        ])->assertOk();

        $this->assertFalse($createRes->json('result.isError'));
        $payload = json_decode($createRes->json('result.content.0.text'), true);
        $post = Post::findOrFail($payload['article']['id']);
        $this->assertEquals($author->id, $post->user_id);

        // Author cannot call get_ppdb_summary directly
        $forbiddenRes = $this->withToken($issued['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => [
                'name' => 'get_ppdb_summary',
                'arguments' => ['days' => 7],
            ],
        ])->assertOk();

        $this->assertTrue($forbiddenRes->json('result.isError'));
        $this->assertNotNull($issued['token']->fresh()->last_used_at);
    }

    public function test_mcp_public_bot_token_only_reads_published_articles(): void
    {
        $category = Category::create(['name' => 'Info', 'slug' => 'info']);
        $user = User::factory()->create();

        Post::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Artikel Tayang',
            'slug' => 'artikel-tayang',
            'content' => '<p>Publik</p>',
            'published_at' => now()->subDay(),
        ]);

        Post::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Artikel Rahasia Draft',
            'slug' => 'artikel-rahasia-draft',
            'content' => '<p>Draft</p>',
            'published_at' => null,
        ]);

        $bot = McpToken::issue('Grok Bot CS', null, ['public_read']);

        $res = $this->withToken($bot['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'list_articles',
                'arguments' => ['status' => 'draft'],
            ],
        ])->assertOk();

        $data = json_decode($res->json('result.content.0.text'), true);
        $this->assertEquals(1, $data['count']);
        $this->assertEquals('Artikel Tayang', $data['articles'][0]['title']);

        // Revoked token is rejected
        $bot['token']->update(['revoked_at' => now()]);
        $this->withToken($bot['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ])->assertStatus(401);
    }

    public function test_mcp_creates_and_updates_article_draft_only(): void
    {
        $user = User::factory()->create();
        Config::set('mcp.default_author_id', $user->id);
        $category = Category::create(['name' => 'Prestasi', 'slug' => 'prestasi']);

        $createRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_article_draft',
                'arguments' => [
                    'title' => 'Santri SDIT Juara 1 Tahfidz',
                    'category_id' => $category->id,
                    'content' => '<p>Alhamdulillah santri SDIT meraih juara 1.</p>',
                    'tags' => ['Tahfidz', 'Prestasi'],
                ],
            ],
        ])->assertOk();

        $this->assertFalse($createRes->json('result.isError'));
        $payload = json_decode($createRes->json('result.content.0.text'), true);
        $this->assertEquals('draft', $payload['article']['status']);

        $post = Post::findOrFail($payload['article']['id']);
        $this->assertNull($post->published_at);

        // Update draft
        $updateRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => [
                'name' => 'update_article_draft',
                'arguments' => [
                    'id' => $post->id,
                    'seo_title' => 'Juara 1 Tahfidz Tingkat Kota',
                ],
            ],
        ])->assertOk();

        $this->assertFalse($updateRes->json('result.isError'));
        $this->assertEquals('Juara 1 Tahfidz Tingkat Kota', $post->fresh()->seo_title);

        // Published post cannot be edited via update_article_draft
        $post->update(['published_at' => now()]);
        $refusedRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'tools/call',
            'params' => [
                'name' => 'update_article_draft',
                'arguments' => [
                    'id' => $post->id,
                    'title' => 'Should Fail',
                ],
            ],
        ])->assertOk();

        $this->assertTrue($refusedRes->json('result.isError'));
    }

    public function test_mcp_ppdb_summary_returns_events_and_utm_breakdown(): void
    {
        PpdbEvent::create([
            'event_name' => 'click_wa_ppdb',
            'category' => 'ppdb',
            'label' => 'Banner Artikel',
            'url' => 'https://sekolah.test/berita/prestasi?utm_source=facebook&utm_medium=ads&utm_campaign=ppdb_2026',
        ]);

        $res = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/call',
            'params' => [
                'name' => 'get_ppdb_summary',
                'arguments' => ['days' => 7],
            ],
        ])->assertOk();

        $this->assertFalse($res->json('result.isError'));
        $data = json_decode($res->json('result.content.0.text'), true);
        $this->assertEquals(1, $data['totals']['click_wa_ppdb']);
        $this->assertEquals('facebook / ads / ppdb_2026', $data['utm_breakdown'][0]['source_campaign']);
    }

    public function test_mcp_ads_performance_and_campaign_roi(): void
    {
        AdCampaignMetric::create([
            'platform' => AdCampaignMetric::PLATFORM_META,
            'account_id' => 'act_123',
            'campaign_id' => 'camp_1',
            'campaign_name' => 'PPDB 2026',
            'utm_campaign' => 'ppdb_2026',
            'date' => now()->toDateString(),
            'impressions' => 5000,
            'clicks' => 200,
            'spend' => 300000,
            'currency' => 'IDR',
            'conversions' => 10,
        ]);

        PpdbEvent::create([
            'event_name' => 'click_wa_ppdb',
            'category' => 'ppdb',
            'label' => 'Banner Artikel',
            'url' => 'https://sekolah.test/berita/prestasi?utm_source=facebook&utm_medium=ads&utm_campaign=ppdb_2026',
        ]);

        PpdbEvent::create([
            'event_name' => 'click_wa_ppdb',
            'category' => 'ppdb',
            'label' => 'Biolink',
            'url' => 'https://sekolah.test/links?utm_source=facebook&utm_medium=ads&utm_campaign=ppdb_2026',
        ]);

        $perfRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 7,
            'method' => 'tools/call',
            'params' => [
                'name' => 'get_ads_performance',
                'arguments' => ['days' => 7],
            ],
        ])->assertOk();

        $this->assertFalse($perfRes->json('result.isError'));
        $perf = json_decode($perfRes->json('result.content.0.text'), true);
        $this->assertEquals(300000, $perf['by_platform'][0]['spend']);
        $this->assertEquals(4.0, $perf['by_platform'][0]['ctr_percent']);

        $roiRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 8,
            'method' => 'tools/call',
            'params' => [
                'name' => 'get_campaign_roi',
                'arguments' => ['days' => 7],
            ],
        ])->assertOk();

        $this->assertFalse($roiRes->json('result.isError'));
        $roi = json_decode($roiRes->json('result.content.0.text'), true);
        $this->assertEquals(2, $roi['campaigns'][0]['website_wa_clicks']);
        $this->assertEquals(150000, $roi['campaigns'][0]['cost_per_wa_lead']);
    }

    public function test_mcp_public_bot_can_read_directory_and_capture_guestbook_lead(): void
    {
        Extracurricular::create([
            'title' => 'Panahan Sunnah',
            'category' => 'Olahraga',
            'is_active' => true,
            'order' => 1,
        ]);

        $bot = McpToken::issue('Grok Bot CS', null, ['public_read']);

        $dirRes = $this->withToken($bot['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 9,
            'method' => 'tools/call',
            'params' => [
                'name' => 'get_school_directory',
                'arguments' => ['section' => 'extracurriculars'],
            ],
        ])->assertOk();

        $this->assertFalse($dirRes->json('result.isError'));
        $dirData = json_decode($dirRes->json('result.content.0.text'), true);
        $this->assertEquals('Panahan Sunnah', $dirData['extracurriculars'][0]['title']);

        $leadRes = $this->withToken($bot['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 10,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_guestbook_lead',
                'arguments' => [
                    'name' => 'Ibu Siti Aminah',
                    'phone' => '081234567890',
                    'purpose' => 'Tanya biaya masuk SDIT gelombang 1',
                    'institution' => 'TKIT Ceria',
                ],
            ],
        ])->assertOk();

        $this->assertFalse($leadRes->json('result.isError'));
        $this->assertDatabaseHas('guest_book_entries', [
            'name' => 'Ibu Siti Aminah',
            'phone' => '081234567890',
            'status' => 'pending',
        ]);
    }

    public function test_mcp_guestbook_lead_triggers_telegram_notification_when_configured(): void
    {
        Http::fake();
        AdsCredentialStore::setSecret('telegram_bot_token', 'bot123:secret');
        Setting::set('telegram_chat_id', '-100999888', 'text');

        $bot = McpToken::issue('Grok Bot CS', null, ['public_read']);

        $res = $this->withToken($bot['plainTextToken'])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 11,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_guestbook_lead',
                'arguments' => [
                    'name' => 'Bapak Ahmad',
                    'phone' => '081399998888',
                    'purpose' => 'Jadwal observasi PPDB',
                ],
            ],
        ])->assertOk();

        $this->assertFalse($res->json('result.isError'));
        Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org/botbot123:secret/sendMessage')
            && $req['chat_id'] === '-100999888');
    }

    public function test_mcp_list_media_attach_image_build_utm_and_daily_digest(): void
    {
        $user = User::factory()->create();
        Config::set('mcp.default_author_id', $user->id);
        $category = Category::create(['name' => 'Berita', 'slug' => 'berita']);

        Media::create([
            'name' => 'lomba-tahfidz.jpg',
            'file_name' => 'lomba-tahfidz.jpg',
            'mime_type' => 'image/jpeg',
            'path' => 'posts/lomba-tahfidz.jpg',
            'disk' => 'public',
            'size' => 10240,
            'title' => 'Lomba Tahfidz',
        ]);

        $mediaRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 12,
            'method' => 'tools/call',
            'params' => [
                'name' => 'list_media',
                'arguments' => ['search' => 'Tahfidz'],
            ],
        ])->assertOk();

        $mediaData = json_decode($mediaRes->json('result.content.0.text'), true);
        $this->assertEquals('posts/lomba-tahfidz.jpg', $mediaData['media'][0]['path']);

        $utmRes = $this->withToken($this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 13,
            'method' => 'tools/call',
            'params' => [
                'name' => 'build_utm_link',
                'arguments' => [
                    'path' => '/berita/juara-tahfidz',
                    'utm_source' => 'facebook',
                    'utm_medium' => 'ads',
                    'utm_campaign' => 'PPDB 2026 Gelombang 1',
                ],
            ],
        ])->assertOk();

        $utmData = json_decode($utmRes->json('result.content.0.text'), true);
        $this->assertStringContainsString('utm_campaign=ppdb_2026_gelombang_1', $utmData['url']);

        // Test daily digest command
        Http::fake();
        AdsCredentialStore::setSecret('telegram_bot_token', 'bot123:secret');
        Setting::set('telegram_chat_id', '-100999888', 'text');

        $this->artisan('ads:daily-digest', ['--date' => now()->toDateString()])
            ->assertSuccessful();

        Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org/botbot123:secret/sendMessage')
            && str_contains($req['text'], 'Laporan Harian PPDB'));
    }
}
