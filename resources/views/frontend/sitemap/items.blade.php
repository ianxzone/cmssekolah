<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<?php echo '<?xml-stylesheet type="text/xsl" href="' . asset('sitemap.xsl') . '"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @if($type == 'page')
    @php
        $staticLastmod = ($latestStaticUpdate ?? now())->tz('UTC')->toAtomString();
        $coreRoutes = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => url('/tkit'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/sdit'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/smpit'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/smait'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/daycare'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/blog'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => url('/agenda'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => url('/ekstrakurikuler'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => url('/testimoni'), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ];
    @endphp
    @foreach($coreRoutes as $core)
    <url>
        <loc>{{ $core['loc'] }}</loc>
        <lastmod>{{ $staticLastmod }}</lastmod>
        <changefreq>{{ $core['changefreq'] }}</changefreq>
        <priority>{{ $core['priority'] }}</priority>
    </url>
    @endforeach
    @endif

    @foreach($items as $item)
    <url>
        @if($type == 'post')
            <loc>{{ url('/' . $item->slug) }}</loc>
        @elseif($type == 'page')
            <loc>{{ url('/' . $item->slug) }}</loc>
        @elseif($type == 'category')
            <loc>{{ url('/category/' . $item->slug) }}</loc>
        @elseif($type == 'event')
            <loc>{{ url('/agenda/' . $item->slug) }}</loc>
        @endif
        <lastmod>{{ ($item->updated_at ?? now())->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>{{ $type == 'page' ? 'monthly' : 'weekly' }}</changefreq>
        <priority>{{ $type == 'page' ? '0.8' : '0.7' }}</priority>
    </url>
    @endforeach
</urlset>
