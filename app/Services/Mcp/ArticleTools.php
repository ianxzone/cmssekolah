<?php

namespace App\Services\Mcp;

use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ArticleTools
{
    /**
     * Return JSON Schema definitions for all article-related MCP tools.
     */
    public static function definitions(): array
    {
        return [
            [
                'name' => 'list_categories_and_tags',
                'description' => 'List all available article categories and tags in the school CMS so you can pick valid category_id and tags before creating a draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'list_articles',
                'description' => 'Search and list school news/articles with optional status, category_id, and keyword filters.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => [
                            'type' => 'string',
                            'enum' => ['all', 'draft', 'published', 'scheduled'],
                            'description' => 'Filter by publication status (default: all).',
                        ],
                        'category_id' => [
                            'type' => 'integer',
                            'description' => 'Filter by category ID.',
                        ],
                        'search' => [
                            'type' => 'string',
                            'description' => 'Search keyword in article title.',
                        ],
                        'limit' => [
                            'type' => 'integer',
                            'description' => 'Maximum number of articles to return (1-50, default 10).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_article',
                'description' => 'Get full details of a single article by id or slug, including content and SEO metadata.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Article ID.'],
                        'slug' => ['type' => 'string', 'description' => 'Article slug.'],
                    ],
                ],
            ],
            [
                'name' => 'create_article_draft',
                'description' => 'Create a new school article strictly as a DRAFT (published_at = null) for admin review before publishing.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['title', 'content', 'category_id'],
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Article headline (max 255 chars).'],
                        'subtitle' => ['type' => 'string', 'description' => 'Optional subtitle (max 255 chars).'],
                        'slug' => ['type' => 'string', 'description' => 'Optional URL slug (auto-generated from title if omitted).'],
                        'category_id' => ['type' => 'integer', 'description' => 'Valid category ID from list_categories_and_tags.'],
                        'content' => ['type' => 'string', 'description' => 'Full article body in clean HTML or Markdown.'],
                        'description' => ['type' => 'string', 'description' => 'Short summary / excerpt.'],
                        'seo_title' => ['type' => 'string', 'description' => 'Optional SEO title (max 255 chars).'],
                        'seo_description' => ['type' => 'string', 'description' => 'Optional SEO meta description.'],
                        'image' => ['type' => 'string', 'description' => 'Optional featured image path from list_media or full URL.'],
                        'tags' => [
                            'type' => 'array',
                            'items' => ['type' => 'string'],
                            'description' => 'Optional list of tag names (auto-created if new).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'update_article_draft',
                'description' => 'Update an existing DRAFT article (published_at must be null). Refuses to modify already-published articles.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['id'],
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'ID of the draft article to update.'],
                        'title' => ['type' => 'string'],
                        'subtitle' => ['type' => 'string'],
                        'category_id' => ['type' => 'integer'],
                        'content' => ['type' => 'string'],
                        'description' => ['type' => 'string'],
                        'seo_title' => ['type' => 'string'],
                        'seo_description' => ['type' => 'string'],
                        'image' => ['type' => 'string'],
                        'tags' => [
                            'type' => 'array',
                            'items' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }

    public function listCategoriesAndTags(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug'])->toArray(),
            'tags' => Tag::orderBy('name')->get(['id', 'name', 'slug'])->toArray(),
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }

    public function listArticles(array $args, bool $canViewDrafts = true): array
    {
        $status = $canViewDrafts ? ($args['status'] ?? 'all') : 'published';
        $limit = max(1, min(50, (int) ($args['limit'] ?? 10)));

        $query = Post::with(['category:id,name,slug', 'tags:id,name']);

        if ($status === 'published') {
            $query->whereNotNull('published_at')->where('published_at', '<=', now());
        } elseif ($status === 'scheduled') {
            $query->whereNotNull('published_at')->where('published_at', '>', now());
        } elseif ($status === 'draft') {
            $query->whereNull('published_at');
        }

        if (!empty($args['category_id'])) {
            $query->where('category_id', (int) $args['category_id']);
        }

        if (!empty($args['search'])) {
            $query->where('title', 'like', '%' . $args['search'] . '%');
        }

        $posts = $query->latest()->limit($limit)->get();

        return [
            'count' => $posts->count(),
            'articles' => $posts->map(fn (Post $post) => $this->formatSummary($post))->all(),
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }

    public function getArticle(array $args, bool $canViewDrafts = true): array
    {
        if (empty($args['id']) && empty($args['slug'])) {
            throw new \InvalidArgumentException('Provide either id or slug.');
        }

        $query = Post::with(['category:id,name,slug', 'tags:id,name']);
        if (!$canViewDrafts) {
            $query->whereNotNull('published_at')->where('published_at', '<=', now());
        }

        $post = !empty($args['id'])
            ? $query->find((int) $args['id'])
            : $query->where('slug', $args['slug'])->first();

        if (!$post) {
            throw new \RuntimeException('Article not found.');
        }

        return [
            'id' => $post->id,
            'title' => $post->title,
            'subtitle' => $post->subtitle,
            'slug' => $post->slug,
            'status' => $this->resolveStatus($post),
            'category' => $post->category ? ['id' => $post->category->id, 'name' => $post->category->name] : null,
            'tags' => $post->tags->pluck('name')->all(),
            'description' => $post->description,
            'content' => $post->content,
            'seo_title' => $post->seo_title,
            'seo_description' => $post->seo_description,
            'published_at' => $post->published_at?->toIso8601String(),
            'created_at' => $post->created_at?->toIso8601String(),
            'url' => url('/berita/' . $post->slug),
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }

    public function createArticleDraft(array $args, ?int $authenticatedUserId = null): array
    {
        $validator = Validator::make($args, [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255',
            'category_id' => 'required|integer|exists:categories,id',
            'content' => 'required|string',
            'description' => 'nullable|string',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'image' => 'nullable|string|max:500',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ]);

        if ($validator->fails()) {
            throw new \InvalidArgumentException($validator->errors()->first());
        }

        $data = $validator->validated();
        $baseSlug = Str::slug($data['slug'] ?? $data['title']) ?: 'artikel-' . time();
        $slug = $this->uniqueSlug($baseSlug);

        $authorId = $authenticatedUserId ?: (int) config('mcp.default_author_id', 1);
        if (!User::where('id', $authorId)->exists()) {
            $authorId = User::value('id') ?? 1;
        }

        $post = Post::create([
            'user_id' => $authorId,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'slug' => $slug,
            'category_id' => $data['category_id'],
            'content' => $data['content'],
            'description' => $data['description'] ?? Str::limit(strip_tags($data['content']), 160),
            'seo_title' => $data['seo_title'] ?? $data['title'],
            'seo_description' => $data['seo_description'] ?? ($data['description'] ?? Str::limit(strip_tags($data['content']), 155)),
            'image' => $data['image'] ?? null,
            'published_at' => null, // Always save as draft for admin review
        ]);

        if (!empty($data['tags'])) {
            $this->syncTags($post, $data['tags']);
        }

        $post->load(['category:id,name,slug', 'tags:id,name']);

        return [
            'message' => 'Draft article created successfully.',
            'article' => $this->formatSummary($post),
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }

    public function updateArticleDraft(array $args): array
    {
        $validator = Validator::make($args, [
            'id' => 'required|integer|exists:posts,id',
            'title' => 'sometimes|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'category_id' => 'sometimes|integer|exists:categories,id',
            'content' => 'sometimes|string',
            'description' => 'nullable|string',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'image' => 'nullable|string|max:500',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ]);

        if ($validator->fails()) {
            throw new \InvalidArgumentException($validator->errors()->first());
        }

        $post = Post::findOrFail((int) $args['id']);

        if ($post->published_at !== null) {
            throw new \RuntimeException('Refused: this article is already published or scheduled. Only draft articles can be edited via MCP.');
        }

        $updatable = array_intersect_key($validator->validated(), array_flip([
            'title', 'subtitle', 'category_id', 'content', 'description', 'seo_title', 'seo_description', 'image',
        ]));

        if (!empty($updatable)) {
            $post->update($updatable);
        }

        if (array_key_exists('tags', $args) && is_array($args['tags'])) {
            $this->syncTags($post, $args['tags']);
        }

        $post->load(['category:id,name,slug', 'tags:id,name']);

        return [
            'message' => 'Draft article updated successfully.',
            'article' => $this->formatSummary($post),
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }

    public function listMedia(array $args): array
    {
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));
        $query = Media::where('mime_type', 'like', 'image/%')->latest();

        if (!empty($args['search'])) {
            $s = '%' . trim((string) $args['search']) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', $s)
                    ->orWhere('title', 'like', $s)
                    ->orWhere('alt_text', 'like', $s);
            });
        }

        $items = $query->limit($limit)->get();

        return [
            'count' => $items->count(),
            'media' => $items->map(fn (Media $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'title' => $m->title,
                'alt_text' => $m->alt_text,
                'path' => $m->path,
                'url' => $m->url,
            ])->all(),
        ];
    }

    public function buildUtmLink(array $args): array
    {
        $validator = Validator::make($args, [
            'path' => 'nullable|string|max:500',
            'utm_source' => 'required|string|max:100',
            'utm_medium' => 'required|string|max:100',
            'utm_campaign' => 'required|string|max:150',
            'utm_content' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            throw new \InvalidArgumentException($validator->errors()->first());
        }

        $data = $validator->validated();
        $rawPath = trim((string) ($data['path'] ?? '/')) ?: '/';
        $baseUrl = str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')
            ? $rawPath
            : url($rawPath);

        $params = array_filter([
            'utm_source' => Str::slug($data['utm_source'], '_'),
            'utm_medium' => Str::slug($data['utm_medium'], '_'),
            'utm_campaign' => Str::slug($data['utm_campaign'], '_'),
            'utm_content' => !empty($data['utm_content']) ? Str::slug($data['utm_content'], '_') : null,
        ]);

        $separator = str_contains($baseUrl, '?') ? '&' : '?';

        return [
            'url' => $baseUrl . $separator . http_build_query($params),
            'utm_campaign' => $params['utm_campaign'],
            'params' => $params,
        ];
    }

    protected function uniqueSlug(string $baseSlug): string
    {
        $slug = $baseSlug;
        $counter = 2;
        while (Post::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        return $slug;
    }

    protected function syncTags(Post $post, array $tagNames): void
    {
        $tagIds = [];
        foreach ($tagNames as $name) {
            $clean = trim($name);
            if ($clean === '') {
                continue;
            }
            $tag = Tag::firstOrCreate(
                ['slug' => Str::slug($clean)],
                ['name' => $clean]
            );
            $tagIds[] = $tag->id;
        }
        $post->tags()->sync($tagIds);
    }

    protected function resolveStatus(Post $post): string
    {
        if ($post->published_at === null) {
            return 'draft';
        }
        return $post->published_at->isFuture() ? 'scheduled' : 'published';
    }

    protected function formatSummary(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $this->resolveStatus($post),
            'category' => $post->category?->name,
            'tags' => $post->tags->pluck('name')->all(),
            'seo_title' => $post->seo_title,
            'published_at' => $post->published_at?->toIso8601String(),
            'url' => url('/berita/' . $post->slug),
            [
                'name' => 'list_media',
                'description' => 'List uploaded images from Media Manager so you can attach a valid image path to an article draft.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search by file name, title, or alt text.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items (1-50, default 20).'],
                    ],
                ],
            ],
            [
                'name' => 'build_utm_link',
                'description' => 'Generate a standardized UTM campaign URL for Meta Ads, Google Ads, IG, or WA Broadcast so traffic matches get_campaign_roi.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['utm_source', 'utm_medium', 'utm_campaign'],
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Target path or full URL (e.g. /berita/juara-tahfidz or /).'],
                        'utm_source' => ['type' => 'string', 'description' => 'e.g. facebook, google, instagram, whatsapp.'],
                        'utm_medium' => ['type' => 'string', 'description' => 'e.g. ads, cpc, story, broadcast.'],
                        'utm_campaign' => ['type' => 'string', 'description' => 'Campaign identifier (will be normalized).'],
                        'utm_content' => ['type' => 'string', 'description' => 'Optional ad variation / creative name.'],
                    ],
                ],
            ],
        ];
    }
}
