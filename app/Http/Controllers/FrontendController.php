<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Form;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    /**
     * Display the Homepage (Blog Index)
     */
    public function index()
    {
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();

        $posts = collect();
        if (($settings['home_show_news'] ?? '1') == '1') {
            $posts = Post::with('category')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->latest('published_at')
                ->take(3)
                ->get();
        }

        $events = collect();
        if (($settings['home_show_events'] ?? '1') == '1') {
            $events = \App\Models\Event::where('start_time', '>=', now())
                ->orderBy('start_time', 'asc')
                ->take(3)
                ->get();
        }

        $testimonials = collect();
        if (($settings['home_show_testimonials'] ?? '1') == '1') {
            $testiLimit = (int) ($settings['home_testimonials_limit'] ?? 5);
            $testimonials = \App\Models\Testimonial::where('is_active', true)
                ->latest()
                ->take($testiLimit)
                ->get();
        }

        $teachers = collect();
        if (($settings['home_show_teachers'] ?? '1') == '1') {
            $teachers = \App\Models\Teacher::where('is_active', true)
                ->orderBy('order', 'asc')
                ->orderBy('id', 'asc')
                ->get();
        }

        $featuredFacilities = collect();
        if (($settings['home_show_facilities'] ?? '1') == '1') {
            $featuredFacilities = \App\Models\Facility::where('is_active', true)
                ->orderBy('order', 'asc')
                ->orderBy('id', 'desc')
                ->take(4)
                ->get();
        }

        return view('welcome', compact('settings', 'posts', 'events', 'testimonials', 'teachers', 'featuredFacilities'));
    }

    /**
     * Display All Posts (Berita)
     */
    public function posts()
    {
        $posts = Post::with('category')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->paginate(9);

        return view('frontend.index', compact('posts'));
    }

    /**
     * Display All Events (Agenda)
     */
    public function events()
    {
        $events = \App\Models\Event::where('start_time', '>=', now())
            ->orderBy('start_time', 'asc')
            ->paginate(12);

        return view('frontend.events', compact('events'));
    }

    /**
     * Show a specific Event
     */
    public function showEvent(\App\Models\Event $event)
    {
        return view('frontend.event', compact('event'));
    }

    /**
     * Show a detailed Post with sidebar data and approved comments
     */
    public function showPost($slug)
    {
        $post = Post::with(['category', 'author', 'approvedComments', 'tags'])
            ->where('slug', $slug)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->firstOrFail();

        // Sidebar data
        $recentPosts = Post::with(['category', 'author'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->take(5)
            ->get();

        $categories = Category::withCount(['posts' => function ($q) {
            $q->whereNotNull('published_at')->where('published_at', '<=', now());
        }])->having('posts_count', '>', 0)->get();

        $upcomingEvents = \App\Models\Event::where('start_time', '>=', now())
            ->orderBy('start_time', 'asc')
            ->take(2)
            ->get();

        $post->content = $this->parseShortcodes($post->content);
        return view('frontend.post', compact('post', 'recentPosts', 'categories', 'upcomingEvents'));
    }

    /**
     * Store a comment submitted by visitors (pending moderation).
     */
    public function storeComment(Request $request, $slug)
    {
        $post = Post::where('slug', $slug)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->firstOrFail();

        // CAPTCHA & Honeypot Verification
        $captchaResult = \App\Services\CaptchaService::verify($request->all(), 'comments');
        if (!$captchaResult['success']) {
            \App\Services\SecurityService::logThreat('spam_bot', 'low', "Spam bot tertangkap pada Komentar: " . $captchaResult['message']);
            return back()->withInput()->withErrors(['captcha' => $captchaResult['message']]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|min:8|max:25',
            'content' => 'required|string|max:2000',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'phone.min' => 'Nomor HP minimal 8 karakter.',
            'phone.max' => 'Nomor HP maksimal 25 karakter.',
            'content.required' => 'Isi komentar tidak boleh kosong.',
            'content.max' => 'Komentar maksimal 2000 karakter.',
        ]);

        $post->comments()->create([
            'name' => strip_tags($validated['name']),
            'email' => $validated['email'],
            'phone' => strip_tags($validated['phone']),
            'content' => strip_tags($validated['content']),
            'status' => 'pending',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('comment_success', 'Terima kasih! Komentar Anda berhasil dikirim dan akan diverifikasi oleh moderator terlebih dahulu sebelum dipublikasikan.');
    }

    /**
     * Resolve a slug — try Post first, then Page, with smart fallback for legacy WordPress ID permalinks.
     */
    public function showSlug($slug)
    {
        // 1. Try exact post match first
        $post = Post::with('category')
            ->where('slug', $slug)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->first();

        if ($post) {
            return $this->showPost($slug);
        }

        // 2. Smart Match: If visitor requested a URL ending with -{id} (e.g. legacy WP permalinks like /judul-post-36007),
        // but database has the base slug /judul-post (without ID)
        if (preg_match('/^(.*?)-(\d+)$/', $slug, $matches)) {
            $baseSlug = $matches[1];
            $postByBase = Post::where('slug', $baseSlug)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->first();

            if ($postByBase) {
                return redirect()->to(url('/' . $postByBase->slug), 301);
            }
        }

        // 3. Smart Match: If database has the slug WITH ID (e.g. /judul-post-36007),
        // but visitor requested the base slug without ID /judul-post
        $candidate = Post::where('slug', 'like', $slug . '-%')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->get()
            ->first(function ($p) use ($slug) {
                return preg_match('/^' . preg_quote($slug, '/') . '-\d+$/', $p->slug);
            });

        if ($candidate) {
            return redirect()->to(url('/' . $candidate->slug), 301);
        }

        // Fallback to page
        $page = \App\Models\Page::where('slug', $slug)->first();
        if ($page) {
            if (!$page->is_published && !auth()->check()) {
                abort(404);
            }
            $isPreview = !$page->is_published && auth()->check();
            $page->content = $this->parseShortcodes($page->content);
            return view('pages.show', compact('page', 'isPreview'));
        }

        abort(404);
    }

    /**
     * Show Posts by Category
     */
    public function showCategory($slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $posts = $category->posts()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->paginate(9);

        return view('frontend.category', compact('category', 'posts'));
    }

    /**
     * Show Posts by Tag
     */
    public function showTag($slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $posts = $tag->posts()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->paginate(9);

        return view('frontend.tag', compact('tag', 'posts'));
    }

    /**
     * Show a specific Form
     */
    public function showForm($slug)
    {
        $form = Form::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('frontend.form', compact('form'));
    }

    /**
     * Handle Form Submission
     */
    public function submitForm(Request $request, $slug)
    {
        $form = Form::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        // Dynamically build validation rules based on form structure
        $rules = [];
        $fields = is_string($form->fields) ? json_decode($form->fields, true) : $form->fields;
        $fileFields = [];

        if (is_array($fields)) {
            foreach ($fields as $field) {
                $label = $field['name'] ?? 'Untitled Field';
                $inputName = \Illuminate\Support\Str::slug($label, '_');
                $rule = [];

                if (!empty($field['required'])) {
                    $rule[] = 'required';
                } else {
                    $rule[] = 'nullable';
                }

                if ($field['type'] === 'email') {
                    $rule[] = 'email';
                } elseif ($field['type'] === 'number') {
                    $rule[] = 'numeric';
                } elseif ($field['type'] === 'date') {
                    $rule[] = 'date';
                } elseif ($field['type'] === 'file') {
                    $rule[] = 'file|mimes:jpg,jpeg,png,webp,pdf,doc,docx|max:2048'; // 2MB limit with safe MIME whitelist
                    $fileFields[] = $inputName;
                } elseif ($field['type'] === 'checkbox') {
                    $rule[] = 'array';
                }

                $rules[$inputName] = implode('|', $rule);
            }
        }

        // CAPTCHA & Honeypot Verification
        if ($form->use_captcha) {
            $captchaResult = \App\Services\CaptchaService::verify($request->all(), 'forms');
            if (!$captchaResult['success']) {
                \App\Services\SecurityService::logThreat('spam_bot', 'low', "Spam bot tertangkap pada Formulir Dinamis: " . $captchaResult['message']);
                return back()->withInput()->withErrors(['captcha' => $captchaResult['message']]);
            }
        }

        $validatedData = $request->validate($rules);
        $dataToSave = $validatedData;

        // Handle File Uploads
        foreach ($fileFields as $fileInputName) {
            if ($request->hasFile($fileInputName)) {
                $file = $request->file($fileInputName);
                // Save to 'local' disk instead of 'public' to prevent PII exposure
                $path = $file->store('submissions/' . $form->slug, 'local');
                $dataToSave[$fileInputName] = $path;
            }
        }

        // Save submission
        $form->submissions()->create([
            'data' => $dataToSave,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', 'Terima kasih! Formulir Anda telah berhasil dikirim.');
    }

    /**
     * Testimonials Listing Page
     */
    public function testimonials(Request $request)
    {
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        $query = \App\Models\Testimonial::where('is_active', true);

        if ($request->has('role') && in_array($request->role, ['parent', 'student', 'alumni'])) {
            $query->where('role', $request->role);
        }

        $testimonials = $query->latest()->paginate(12)->withQueryString();

        return view('testimonials.index', compact('testimonials', 'settings'));
    }

    /**
     * Halaman Khusus: Kurikulum Khas Al Irsyad
     */
    public function kurikulum()
    {
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        return view('frontend.kurikulum', compact('settings'));
    }

    /**
     * Halaman Khusus: Fasilitas & Sarana Prasarana
     */
    public function fasilitas()
    {
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        $dbFacilities = \App\Models\Facility::where('is_active', true)
                            ->orderBy('order', 'asc')
                            ->orderBy('id', 'desc')
                            ->get();
        return view('frontend.fasilitas', compact('settings', 'dbFacilities'));
    }

    /**
     * Halaman Khusus: Ekstrakurikuler & Pengembangan Bakat Santri
     */
    public function ekskul()
    {
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        $dbExtracurriculars = \Illuminate\Support\Facades\Schema::hasTable('extracurriculars')
            ? \App\Models\Extracurricular::where('is_active', true)
                ->orderBy('order', 'asc')
                ->orderBy('id', 'desc')
                ->get()
            : collect();
        return view('frontend.ekskul', compact('settings', 'dbExtracurriculars'));
    }

    /**
     * Halaman Khusus: Pearson International Class Program (ICP)
     */
    public function pearson()
    {
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        return view('frontend.pearson-icp', compact('settings'));
    }

    /**
     * Generate dynamic sitemap_index.xml
     */
    public function sitemapIndex()
    {
        return response()->view('frontend.sitemap.index')
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function sitemapPosts()
    {
        $items = Post::whereNotNull('published_at')->where('published_at', '<=', now())->orderBy('updated_at', 'desc')->get();
        return response()->view('frontend.sitemap.items', ['items' => $items, 'type' => 'post'])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function sitemapPages()
    {
        $excludedSlugs = [
            'blog', 'evaluasikegiatanalirsyadpemalang',
            'shop', 'cart', 'checkout', 'my-account', 'account', 'user-account',
            'user-login', 'user-register', 'forgot-password', 'reset-password',
            'lp-checkout', 'lp-profile', 'courses', 'instructors', 'instructor',
            'lp-become-a-teacher', 'lp-become-a-teacher-2', 'become-a-teacher',
            'lp-term-conditions', 'faculty', 'faculty-detail', 'academics',
            'academics-detail', 'major-program', 'campus-life', 'admission',
            'research', 'community', 'gallery', 'demo-university',
            'portfolio-masonry', 'portfolio-masonry-2', 'laman-contoh',
            'maintenance', 'about-us22', 'aboutsss', 'faqs',
        ];

        $items = \App\Models\Page::where('status', 'published')
            ->whereNotIn('slug', $excludedSlugs)
            ->orderBy('updated_at', 'desc')
            ->get();

        $latestPageUpdate = $items->first()?->updated_at ?? \Carbon\Carbon::create(2026, 12, 1, 0, 0, 0, 'UTC');

        return response()->view('frontend.sitemap.items', [
            'items' => $items,
            'type' => 'page',
            'latestStaticUpdate' => $latestPageUpdate,
        ])->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function sitemapCategories()
    {
        $items = Category::orderBy('updated_at', 'desc')->get();
        return response()->view('frontend.sitemap.items', ['items' => $items, 'type' => 'category'])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function sitemapEvents()
    {
        $items = \App\Models\Event::orderBy('updated_at', 'desc')->get();
        return response()->view('frontend.sitemap.items', ['items' => $items, 'type' => 'event'])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    /**
     * Generate dynamic robots.txt
     */
    public function robots()
    {
        $content = "User-agent: *\n";
        $content .= "Allow: /\n\n";
        $content .= "Sitemap: " . url('sitemap_index.xml') . "\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Parse Shortcodes and embeds in content (Forms, PDF/DearFlip reader & buttons, YouTube)
     */
    protected function parseShortcodes($content)
    {
        if (empty($content)) return $content;

        // 1. Dynamic Forms Shortcode [form:slug]
        $content = preg_replace_callback('/\[form:([a-zA-Z0-9-]+)\]/', function ($matches) {
            $slug = $matches[1];
            $form = \App\Models\Form::where('slug', $slug)->where('is_active', true)->first();
            
            if (!$form) {
                return "<div style='padding:1rem;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;border-radius:8px;'>[Formulir tidak ditemukan: {$slug}]</div>";
            }

            return view('frontend.partials.form-embed', compact('form'))->render();
        }, $content);

        // 2. PDF Button Variant [pdf-button url="..." title="..."]
        $content = preg_replace_callback('/\[pdf-button\s+url=[\'"]([^\'"]+)[\'"](?:\s+title=[\'"]([^\'"]*)[\'"])?[^\]]*\]/i', function ($matches) {
            $url = $matches[1];
            $title = !empty($matches[2]) ? $matches[2] : 'Buka / Unduh Dokumen (PDF)';
            return '
            <div class="my-6 text-center">
                <a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" class="btn-pdf inline-flex items-center justify-center gap-2.5 px-7 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md hover:shadow-lg transition-all duration-200 no-underline text-base">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>' . e($title) . '</span>
                </a>
            </div>';
        }, $content);

        // 3. PDF Card Variant [pdf-card url="..." title="..."]
        $content = preg_replace_callback('/\[pdf-card\s+url=[\'"]([^\'"]+)[\'"](?:\s+title=[\'"]([^\'"]*)[\'"])?[^\]]*\]/i', function ($matches) {
            $url = $matches[1];
            $title = !empty($matches[2]) ? $matches[2] : 'Dokumen PDF Resmi';
            return '
            <div class="my-6 p-4 sm:p-5 rounded-2xl border border-emerald-200 bg-emerald-50/60 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"></path></svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 text-base mb-0.5">' . e($title) . '</h4>
                        <p class="text-xs text-emerald-800 font-medium mb-0">Dokumen PDF Resmi</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" class="btn-pdf inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl text-xs sm:text-sm transition no-underline shadow-sm">
                        <span>Buka PDF</span>
                    </a>
                    <a href="' . e($url) . '" download class="btn-pdf inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-emerald-50 text-emerald-900 font-semibold rounded-xl text-xs sm:text-sm border border-emerald-300 transition no-underline shadow-sm">
                        <span>Unduh</span>
                    </a>
                </div>
            </div>';
        }, $content);

        // 4. Interactive PDF / 3D Flipbook Reader: [pdf url="..." title="..."] or [dflip id="..."] or [dflip source="..."]
        $content = preg_replace_callback('/\[(?:pdf|dflip)(?:\s+[^\]]*)?\](?:\[\/(?:pdf|dflip)\])?/i', function ($matches) {
            $tag = $matches[0];
            $pdfUrl = null;
            if (preg_match('/(?:url|source|src)=[\'"]([^\'"]+)[\'"]/i', $tag, $m)) {
                $pdfUrl = $m[1];
            }
            $mediaId = null;
            if (preg_match('/id=[\'\"&#8220;&#8221;]?(\d+)[\'\"&#8220;&#8221;]?/i', $tag, $m)) {
                $mediaId = $m[1];
            }
            $title = null;
            if (preg_match('/title=[\'"]([^\'"]*)[\'"]/i', $tag, $m)) {
                $title = $m[1];
            }

            if (empty($pdfUrl) && !empty($mediaId)) {
                $media = \App\Models\Media::find($mediaId);
                if ($media) {
                    $pdfUrl = $media->url;
                    $title = $title ?: ($media->title ?: $media->name);
                }
            }

            if (empty($pdfUrl)) {
                $pdfUrl = asset('storage/media/brosur-ppdb-2026-2027.pdf');
            }

            $title = $title ?: 'Buku Informasi & Publikasi Resmi';
            return view('frontend.partials.pdf-embed', compact('pdfUrl', 'title'))->render();
        }, $content);

        // 5. YouTube Embed Auto-parsing for bare YouTube URLs in paragraphs:
        // E.g. <p>https://www.youtube.com/watch?v=k5hG9sqHYBY</p> or <p>https://youtu.be/k5hG9sqHYBY</p>
        $content = preg_replace_callback(
            '/<p>\s*https?:\/\/(?:www\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})(?:[^\s<]*)\s*<\/p>/i',
            function ($matches) {
                $videoId = $matches[1];
                return '
                <div class="video-container my-8 aspect-video w-full rounded-2xl overflow-hidden shadow-xl border border-gray-100 bg-black">
                    <iframe class="w-full h-full" src="https://www.youtube-nocookie.com/embed/' . $videoId . '?rel=0" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>';
            },
            $content
        );

        return $content;
    }

    /**
     * Track client-side analytics event for PPDB and leads.
     */
    public function trackEvent(Request $request)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('ppdb_events')) {
                $event = $request->input('event') ?? ($request->json('event') ?? 'unknown');
                $category = $request->input('category') ?? ($request->json('category') ?? 'general');
                $label = $request->input('label') ?? ($request->json('label') ?? '');
                $path = $request->input('path') ?? ($request->json('path') ?? '');

                \App\Models\PpdbEvent::create([
                    'event_name' => substr((string)$event, 0, 50),
                    'category'   => substr((string)$category, 0, 50),
                    'label'      => substr((string)$label, 0, 255),
                    'url'        => substr((string)$path, 0, 255),
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string)$request->userAgent(), 0, 255),
                ]);
            }
            return response()->json(['status' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error'], 200);
        }
    }
}


