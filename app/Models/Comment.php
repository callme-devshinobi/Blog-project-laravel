<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $fillable = [
        'post_id', 'blog_id', 'parent_id', 'user_id', 'author_name', 'author_email',
        'body', 'status', 'ip_hash', 'body_hash', 'approved_at',
    ];

    // never leaves the server by accident
    protected $hidden = ['author_email', 'ip_hash'];

    protected $casts = ['approved_at' => 'datetime'];

    public function post()    { return $this->belongsTo(Post::class); }
    public function blog()    { return $this->belongsTo(Blog::class); }
    public function user()    { return $this->belongsTo(User::class); }
    public function parent()  { return $this->belongsTo(Comment::class, 'parent_id'); }
    public function replies() { return $this->hasMany(Comment::class, 'parent_id'); }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->author_name));

        return mb_strtoupper(collect($parts)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) ?: '?';
    }
}