<?php

namespace App\Support;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Seo
{
    // ---------- what a page can set ----------

    private static function bag(): array
    {
        return (array) request()->attributes->get('seo', []);
    }

    public static function set(array $meta): void
    {
        request()->attributes->set('seo', array_merge(static::bag(), $meta));
        request()->attributes->remove('seo_resolved');
    }

    /** A post page: cover image, title, excerpt, author, dates and breadcrumbs. */
    public static function article(Post $post): void
    {
        $post->loadMissing(['blog.user', 'user', 'category']);

        $blog = $post->blog;
        $tags = is_array($post->tags) ? $post->tags : (json_decode((string) $post->tags, true) ?: []);

        $crumbs = [];

        if ($blog) {
            $crumbs[] = ['name' => $blog->title, 'url' => $blog->public_base];

            if ($post->category) {
                $crumbs[] = ['name' => $post->category->name, 'url' => $blog->public_base . '/show/' . $post->category->slug];
            }

            $crumbs[] = ['name' => $post->title, 'url' => $post->share_url];
        }

        static::set([
            'type'        => 'article',
            'title'       => $post->title,
            'page_title'  => $post->title . ' — ' . ($blog?->title ?? config('devnotes.site.name')),
            'description' => $post->excerpt ?: strip_tags((string) $post->body),
            'url'         => $post->share_url,
            'image'       => static::postImage($post),
            'published'   => $post->published_at,
            'modified'    => $post->updated_at,
            'section'     => $post->category?->name,
            'tags'        => $tags,
            'author'      => $post->user?->name,
            'robots'      => 'index, follow, max-image-preview:large',
            'breadcrumbs' => $crumbs,
        ]);
    }

    /** A blog's pages: the author's photo is the preview picture. Titles come from the page type. */
    public static function blog(Blog $blog): void
    {
        $avatar = $blog->user?->avatar_url;

        static::set([
            'image' => $avatar
                ? ['url' => static::absolute($avatar), 'alt' => (string) $blog->user->name]
                : static::siteImage(),
        ]);
    }

    // ---------- may search engines come in? ----------

    public static function indexStatus(): array
    {
        if (! config('devnotes.seo.indexing', true)) {
            return ['on' => false, 'reason' => 'Search engines are switched off in the setting below.'];
        }

        if (! app()->environment('production')) {
            return ['on' => false, 'reason' => 'APP_ENV is "' . app()->environment() . '", not "production". On your live server, set APP_ENV=production in the .env file.'];
        }

        return ['on' => true, 'reason' => null];
    }

    public static function indexable(): bool
    {
        return static::indexStatus()['on'];
    }

    // ---------- what the layout reads ----------

    public static function pageTitle(): string
    {
        return static::resolved()['page_title'];
    }

    public static function tags(): string
    {
        $m    = static::resolved();
        $blog = static::currentBlog();

        $tag = fn (string $attr, string $name, ?string $value) => ($value !== null && $value !== '')
            ? '<meta ' . $attr . '="' . $name . '" content="' . e($value) . '">'
            : null;

        $img    = $m['image'];
        $hasImg = ! empty($img['url']);

        // search engines: keep out of unfinished sites, follow the page's own rule otherwise
        $robots = ! static::indexable() ? 'noindex, nofollow' : ($m['robots'] ?? null);

        $feedUrl = ($blog ? $blog->public_base : rtrim(url('/'), '/')) . '/feed.xml';

        $lines = [
            '<meta name="description" content="' . e($m['description']) . '">',
            $tag('name', 'robots', $robots),
            '<link rel="canonical" href="' . e($m['url']) . '">',
            '<link rel="alternate" type="application/rss+xml" title="' . e(($blog ? $blog->title : $m['site']) . ' — RSS feed') . '" href="' . e($feedUrl) . '">',
            $tag('property', 'og:site_name', $m['site']),
            $tag('property', 'og:type', $m['type']),
            $tag('property', 'og:title', $m['title']),
            $tag('property', 'og:description', $m['description']),
            $tag('property', 'og:url', $m['url']),
        ];

        // the site owner's proof of ownership for Google and Bing (main site only)
        if (! $blog) {
            $lines[] = $tag('name', 'google-site-verification', config('devnotes.seo.google'));
            $lines[] = $tag('name', 'msvalidate.01', config('devnotes.seo.bing'));
        }

        if ($hasImg) {
            $lines[] = $tag('property', 'og:image', $img['url']);
            $lines[] = $tag('property', 'og:image:width', isset($img['width']) ? (string) $img['width'] : null);
            $lines[] = $tag('property', 'og:image:height', isset($img['height']) ? (string) $img['height'] : null);
            $lines[] = $tag('property', 'og:image:alt', $img['alt'] ?? $m['title']);
        }

        // X (Twitter), and the apps that read the same tags
        $lines[] = $tag('name', 'twitter:card', $hasImg ? 'summary_large_image' : 'summary');
        $lines[] = $tag('name', 'twitter:title', $m['title']);
        $lines[] = $tag('name', 'twitter:description', $m['description']);

        if ($hasImg) {
            $lines[] = $tag('name', 'twitter:image', $img['url']);
            $lines[] = $tag('name', 'twitter:image:alt', $img['alt'] ?? $m['title']);
        }

        if ($m['type'] === 'article') {
            $lines[] = $tag('property', 'article:published_time', $m['published']?->toIso8601String());
            $lines[] = $tag('property', 'article:modified_time', $m['modified']?->toIso8601String());
            $lines[] = $tag('property', 'article:section', $m['section']);
            $lines[] = $tag('name', 'author', $m['author']);

            foreach ((array) $m['tags'] as $t) {
                $lines[] = $tag('property', 'article:tag', (string) $t);
            }
        }

        return implode("\n  ", array_filter($lines)) . static::jsonLd($m);
    }

    // ---------- the details ----------

    private static function resolved(): array
    {
        $cached = request()->attributes->get('seo_resolved');

        if ($cached) {
            return $cached;
        }

        $blog = static::currentBlog();
        $site = (string) config('devnotes.site.name');
        $page = max(1, (int) request()->query('page', 1));

        $defaults = array_merge([
            'type'        => 'website',
            'site'        => $site,
            'url'         => static::currentUrl(),
            'image'       => static::siteImage(),
            'published'   => null,
            'modified'    => null,
            'section'     => null,
            'tags'        => [],
            'author'      => null,
            'robots'      => null,
            'breadcrumbs' => [],
        ], static::pageDefaults(static::pageKind(), $blog, $site));

        $m = array_merge($defaults, static::bag());

        // page 2, 3... of a list get their own title
        if ($page > 1 && $m['type'] !== 'article') {
            $m['title']      .= ' — Page ' . $page;
            $m['page_title'] .= ' — Page ' . $page;
        }

        $m['title']       = Str::limit(trim((string) $m['title']), 110, '…');
        $m['description'] = (string) Str::of(strip_tags((string) $m['description']))->squish()->limit(200, '…');

        if ($m['description'] === '') {
            $m['description'] = (string) config('devnotes.site.hero_desc');
        }

        request()->attributes->set('seo_resolved', $m);

        return $m;
    }

    /** Which kind of page is this? Works on the main site, on /@name/... and on custom domains. */
    private static function pageKind(): string
    {
        $path = trim(request()->path(), '/');
        $path = preg_replace('~^@[^/]+/?~', '', $path);

        return match (true) {
            $path === ''                    => 'home',
            $path === 'posts'               => 'posts',
            $path === 'categories'          => 'categories',
            Str::startsWith($path, 'show/') => 'category',
            Str::startsWith($path, 'post/') => 'post',
            $path === 'about'               => 'about',
            $path === 'contact'             => 'contact',
            $path === 'search'              => 'search',
            $path === 'blogs'               => 'blogs',
            default                         => 'other',
        };
    }

    /** A different title and description for each kind of page. */
    private static function pageDefaults(string $kind, ?Blog $blog, string $site): array
    {
        $where = $blog ? $blog->title : $site;
        $tail  = ' — ' . $where;
        $q     = Str::limit(trim((string) request()->query('q', '')), 80, '');

        $make = fn (string $title, string $description, array $extra = []) => array_merge([
            'title'       => $title . $tail,
            'page_title'  => $title . $tail,
            'description' => $description,
        ], $extra);

        switch ($kind) {
            case 'posts':
                return $make('All posts', $blog
                    ? "Every post published on {$where}, newest first."
                    : "Browse every tutorial, guide and insight published on {$site}, newest first.");

            case 'categories':
                return $make('Categories', $blog
                    ? "Browse the topics {$where} writes about."
                    : "Browse every topic covered on {$site}.");

            case 'category':
                $cat  = Category::where('slug', (string) request()->route('slug'))->first(['name', 'description']);
                $name = $cat?->name ?? 'Category';

                return $make($name . ' posts', $cat?->description ?: "All {$name} posts on {$where}, newest first.");

            case 'about':
                if ($blog) {
                    return $make('About', $blog->bio ?: "Learn more about {$where} and who writes it.");
                }

                return $make('About', SiteContent::about()['intro'] ?? "Learn more about {$site}.");

            case 'contact':
                if ($blog) {
                    $owner = $blog->user?->name ?? 'the author';

                    return $make('Contact', "Get in touch with {$owner}, the writer of {$where}.");
                }

                return $make('Contact', SiteContent::contact()['intro'] ?? "Get in touch with {$site}.");

            case 'search':
                return $make($q !== '' ? "Search results for “{$q}”" : 'Search', "Search the posts on {$where}.", ['robots' => 'noindex, follow']);

            case 'blogs':
                return $make('Blogs', "Browse the blogs written on {$site}, each by its own author.");
        }

        // the home page
        return $blog
            ? ['title' => $blog->title, 'page_title' => $blog->title . ' — on ' . $site, 'description' => $blog->bio ?: $blog->title . ', a blog on ' . $site]
            : ['title' => $site, 'page_title' => $site . ' — ' . config('devnotes.site.hero_title'), 'description' => config('devnotes.site.hero_desc')];
    }

    private static function currentBlog(): ?Blog
    {
        $blog = app()->bound('customDomainBlog') ? app('customDomainBlog') : request()->route('blog');

        return $blog instanceof Blog ? $blog : null;
    }

    private static function currentUrl(): string
    {
        $blog = static::currentBlog();

        // on a custom domain the request is rewritten to /@name/..., so rebuild the real address
        if ($blog && app()->bound('customDomainBlog')) {
            $path = '/' . ltrim(Str::after('/' . request()->path(), '/@' . $blog->subdomain), '/');
            $url  = $blog->public_base . ($path === '/' ? '' : $path);
        } else {
            $url = url()->current();
        }

        // page 2, 3... of a list are their own pages, not copies of page 1
        $page = (int) request()->query('page', 1);

        return $page > 1 ? $url . '?page=' . $page : $url;
    }

    private static function postImage(Post $post): array
    {
        $path = $post->featured_image;
        $alt  = $post->image_alt ?: $post->title;

        if (! $path) {
            return static::siteImage();
        }

        // a cover that is a web link: we can't know its size
        if (preg_match('#^https?://#i', $path)) {
            return ['url' => $path, 'alt' => $alt];
        }

        $size = static::imageSize($path);

        return [
            'url'    => static::storageUrl($path),
            'width'  => $size[0] ?? null,
            'height' => $size[1] ?? null,
            'alt'    => $alt,
        ];
    }

    /** The site's own picture, used when a post has no cover. */
    private static function siteImage(): array
    {
        $path = config('devnotes.site.hero_image_path');
        $alt  = (string) config('devnotes.site.name');

        if ($path) {
            $size = static::imageSize($path);

            return [
                'url'    => static::storageUrl($path),
                'width'  => $size[0] ?? null,
                'height' => $size[1] ?? null,
                'alt'    => $alt,
            ];
        }

        return ['url' => (string) config('devnotes.site.hero_image'), 'alt' => $alt];
    }

    /** Built from the address the visitor used, so it also works behind tunnels and custom domains. */
    private static function storageUrl(string $path): string
    {
        return url('storage/' . ltrim($path, '/'));
    }

    private static function absolute(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : url($url);
    }

    private static function imageSize(string $path): ?array
    {
        return Cache::remember('og-size:' . md5($path), 86400, function () use ($path) {
            try {
                $info = @getimagesize(Storage::disk('public')->path($path));

                return $info ? [$info[0], $info[1]] : null;
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    private static function jsonScript(array $data): string
    {
        // the JSON flags make sure nothing in a post can close the script tag early
        return "\n  " . '<script type="application/ld+json">'
            . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
            . '</script>';
    }

    private static function jsonLd(array $m): string
    {
        if ($m['type'] !== 'article') {
            return '';
        }

        $out = static::jsonScript(array_filter([
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            'headline'         => Str::limit($m['title'], 110, ''),
            'description'      => $m['description'],
            'image'            => ! empty($m['image']['url']) ? [$m['image']['url']] : null,
            'datePublished'    => $m['published']?->toIso8601String(),
            'dateModified'     => ($m['modified'] ?? $m['published'])?->toIso8601String(),
            'mainEntityOfPage' => $m['url'],
            'articleSection'   => $m['section'],
            'keywords'         => $m['tags'] ? implode(', ', (array) $m['tags']) : null,
            'author'           => ! empty($m['author']) ? ['@type' => 'Person', 'name' => $m['author']] : null,
            'publisher'        => ['@type' => 'Organization', 'name' => $m['site']],
        ]));

        if (count($m['breadcrumbs']) >= 2) {
            $out .= static::jsonScript([
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => collect($m['breadcrumbs'])->values()->map(fn ($c, $i) => [
                    '@type'    => 'ListItem',
                    'position' => $i + 1,
                    'name'     => $c['name'],
                    'item'     => $c['url'],
                ])->all(),
            ]);
        }

        return $out;
    }
}