<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'blog_id',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'body',
        'featured_image',
        'image_alt',
        'tags',
        'read_time',
        'status',
        'published_at',
    ];

    // Turn the JSON text in the database into a PHP array, and the timestamp into a date object
    protected $casts = [
        'tags'         => 'array',
        'published_at' => 'datetime',
    ];
    // $post->image_url  =>  the featured image, or a placeholder if there isn't one
  // $post->image_url  =>  a full web address for the featured image
protected function imageUrl(): Attribute
{
    return Attribute::make(
        get: function () {
            if (! $this->featured_image) {
                return 'https://picsum.photos/seed/' . $this->id . '/800/450';   // placeholder
            }

            // The seeded posts store a full web address already
            if (Str::startsWith($this->featured_image, ['http://', 'https://'])) {
                return $this->featured_image;
            }

            // Uploaded files live in storage/app/public
            return asset('storage/' . $this->featured_image);
        },
    );
}
protected $with = ['blog'];   // always load the blog, so links need no extra queries

public function getUrlAttribute(): string
{
    // on the blogger's own custom domain, use a short relative link
    if (app()->bound('customDomainBlog') && app('customDomainBlog')->id === $this->blog_id) {
        return '/post/' . $this->slug;
    }

    return route('blog.post', [$this->blog, $this->slug]);
}
    // A post belongs to one category
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function blog()
{
    return $this->belongsTo(Blog::class);
}

    // A post belongs to one user (the author)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    // Lets you write Post::published() to get only live posts
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
                     ->where('published_at', '<=', now());
    }

    public function scopeSearch($query, string $term)
{
    // every word must appear somewhere (title, excerpt, body or tags)
    $words = collect(preg_split('/\s+/', trim($term)))
        ->map(fn ($w) => str_replace(['%', '_'], '', $w))   // keep wildcards out
        ->filter()
        ->take(5);

    foreach ($words as $word) {
        $like = '%' . $word . '%';

        $query->where(function ($q) use ($like) {
            $q->where('title', 'like', $like)
              ->orWhere('excerpt', 'like', $like)
              ->orWhere('body', 'like', $like)
              ->orWhere('tags', 'like', $like);
        });
    }

    // posts with the whole phrase in the title come first
    $phrase = '%' . str_replace(['%', '_'], '', trim($term)) . '%';

    return $query->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', [$phrase]);
}

/** The full public address of the post, the one to share. */
public function getShareUrlAttribute(): string
{
    return $this->blog
        ? $this->blog->public_base . '/post/' . $this->slug
        : url('/post/' . $this->id);
}

/** Published posts whose blog is not suspended: what the public may see. */
public function scopeVisible($query)
{
    return $query->published()
        ->whereHas('blog', fn ($b) => $b->whereNull('suspended_at'));
}

public function comments()
{
    return $this->hasMany(Comment::class);
}
}