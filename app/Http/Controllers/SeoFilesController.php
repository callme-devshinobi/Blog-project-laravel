<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Post;
use App\Support\Seo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SeoFilesController extends Controller
{
    // ------------------------------------------------------------------ main site

    public function robots()
    {
        if (! Seo::indexable()) {
            return $this->plain("User-agent: *\nDisallow: /\n");
        }

        $private = [
            '/admin', '/dashboard', '/settings', '/profile', '/billing', '/comments', '/posts/',
            '/login', '/register', '/forgot-password', '/reset-password', '/webhooks', '/internal',
        ];

        $lines = array_merge(
            ['User-agent: *'],
            array_map(fn ($path) => 'Disallow: ' . $path, $private),
            ['', 'Sitemap: ' . url('/sitemap.xml')]
        );

        return $this->plain(implode("\n", $lines) . "\n");
    }

    public function sitemap()
    {
        abort_unless(Seo::indexable(), 404);

        $xml = Cache::remember('sitemap:main:' . request()->getHost(), 3600, function () {
            $root   = rtrim(url('/'), '/');
            $latest = Post::visible()->max('updated_at');

            $urls = [
                ['loc' => $root,               'lastmod' => $latest],
                ['loc' => $root . '/posts',    'lastmod' => $latest],
                ['loc' => $root . '/categories'],
                ['loc' => $root . '/blogs'],
                ['loc' => $root . '/about'],
                ['loc' => $root . '/contact'],
            ];

            foreach (Category::whereHas('posts', fn ($q) => $q->visible())->get(['slug']) as $category) {
                $urls[] = ['loc' => $root . '/show/' . $category->slug];
            }

            // every blog that lives on this site (blogs with their own domain have their own sitemap)
            Blog::whereNull('suspended_at')->with('user')->orderBy('id')->chunkById(200, function ($blogs) use (&$urls, $root) {
                foreach ($blogs as $blog) {
                    if (count($urls) >= 49000) {
                        return false;
                    }

                    $base = $blog->public_base;

                    if (! str_starts_with($base . '/', $root . '/')) {
                        continue;
                    }

                    $posts = $blog->posts()->published()->get(['blog_id', 'slug', 'updated_at']);

                    $urls[] = ['loc' => $base, 'lastmod' => $posts->max('updated_at')];

                    foreach ($posts as $post) {
                        $urls[] = ['loc' => $base . '/post/' . $post->slug, 'lastmod' => $post->updated_at];
                    }
                }
            });

            return $this->urlset($urls);
        });

        return $this->xml($xml);
    }

    public function feed()
    {
        $posts = Post::visible()
            ->with(['blog.user', 'user', 'category'])
            ->latest('published_at')
            ->take(30)
            ->get();

        $site = (string) config('devnotes.site.name');

        return $this->xml($this->rss(
            $site,
            rtrim(url('/'), '/'),
            (string) config('devnotes.site.hero_desc'),
            url('/feed.xml'),
            $posts
        ));
    }

    // -------------------------------------------------------------------- a blog
    // (on a custom domain these are reached as /robots.txt, /sitemap.xml and /feed.xml)

    public function blogRobots(Blog $blog)
    {
        abort_if($blog->suspended_at, 404);

        if (! Seo::indexable()) {
            return $this->plain("User-agent: *\nDisallow: /\n");
        }

        return $this->plain("User-agent: *\nDisallow:\n\nSitemap: " . $blog->public_base . "/sitemap.xml\n");
    }

    public function blogSitemap(Blog $blog)
    {
        abort_if($blog->suspended_at || ! Seo::indexable(), 404);

        $xml = Cache::remember('sitemap:blog:' . $blog->id, 3600, function () use ($blog) {
            $base  = $blog->public_base;
            $posts = $blog->posts()->published()->latest('published_at')->take(49000)->get(['blog_id', 'slug', 'updated_at']);
            $last  = $posts->max('updated_at');

            $urls = [
                ['loc' => $base,                  'lastmod' => $last],
                ['loc' => $base . '/posts',       'lastmod' => $last],
                ['loc' => $base . '/categories'],
                ['loc' => $base . '/about'],
                ['loc' => $base . '/contact'],
            ];

            $categories = Category::whereHas('posts', fn ($q) => $q->published()->where('blog_id', $blog->id))->get(['slug']);

            foreach ($categories as $category) {
                $urls[] = ['loc' => $base . '/show/' . $category->slug];
            }

            foreach ($posts as $post) {
                $urls[] = ['loc' => $base . '/post/' . $post->slug, 'lastmod' => $post->updated_at];
            }

            return $this->urlset($urls);
        });

        return $this->xml($xml);
    }

    public function blogFeed(Blog $blog)
    {
        abort_if($blog->suspended_at, 404);

        $posts = $blog->posts()
            ->published()
            ->with(['blog.user', 'user', 'category'])
            ->latest('published_at')
            ->take(30)
            ->get();

        return $this->xml($this->rss(
            $blog->title,
            $blog->public_base,
            $blog->bio ?: $blog->title . ', a blog on ' . config('devnotes.site.name'),
            $blog->public_base . '/feed.xml',
            $posts
        ));
    }

    // ------------------------------------------------------------------- helpers

    private function urlset(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach (array_slice($urls, 0, 50000) as $url) {
            $xml .= '  <url><loc>' . $this->x($url['loc']) . '</loc>';

            if (! empty($url['lastmod'])) {
                $xml .= '<lastmod>' . Carbon::parse($url['lastmod'])->toAtomString() . '</lastmod>';
            }

            $xml .= "</url>\n";
        }

        return $xml . "</urlset>\n";
    }

    private function rss(string $title, string $link, string $description, string $selfUrl, $posts): string
    {
        $items = '';

        foreach ($posts as $post) {
            $items .= "    <item>\n"
                . '      <title>' . $this->x($post->title) . "</title>\n"
                . '      <link>' . $this->x($post->share_url) . "</link>\n"
                . '      <guid isPermaLink="true">' . $this->x($post->share_url) . "</guid>\n"
                . '      <pubDate>' . $post->published_at->toRfc2822String() . "</pubDate>\n"
                . '      <dc:creator>' . $this->x($post->user?->name) . "</dc:creator>\n"
                . '      <category>' . $this->x($post->category?->name) . "</category>\n"
                . '      <description>' . $this->x($post->excerpt) . "</description>\n"
                . "    </item>\n";
        }

        $built = $posts->first()?->published_at?->toRfc2822String() ?? now()->toRfc2822String();

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss version="2.0" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n"
            . "  <channel>\n"
            . '    <title>' . $this->x($title) . "</title>\n"
            . '    <link>' . $this->x($link) . "</link>\n"
            . '    <description>' . $this->x($description) . "</description>\n"
            . "    <language>en</language>\n"
            . '    <lastBuildDate>' . $built . "</lastBuildDate>\n"
            . '    <atom:link href="' . $this->x($selfUrl) . '" rel="self" type="application/rss+xml"/>' . "\n"
            . $items
            . "  </channel>\n</rss>\n";
    }

    /** Safe text for inside XML: bad characters removed, and & < > quotes escaped. */
    private function x(?string $value): string
    {
        $clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function plain(string $body)
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    private function xml(string $body)
    {
        return response($body, 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=600']);
    }
}