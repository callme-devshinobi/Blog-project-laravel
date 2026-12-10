<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = [
        'name', 'slug', 'version', 'author', 'description', 'preview',
        'is_enabled', 'is_pro', 'is_default',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_pro'     => 'boolean',
        'is_default' => 'boolean',
    ];

    public function scopeEnabled(Builder $q): Builder
    {
        return $q->where('is_enabled', true);
    }

    public function directory(): string
    {
        return storage_path('app/themes/' . $this->slug);
    }

    /** Relative (host-independent) URL so it also works on custom domains. */
    public function assetUrl(string $path): string
    {
        return route('theme.asset', ['slug' => $this->slug, 'path' => $path], false);
    }

    public function cssUrl(): string
    {
        return $this->assetUrl('theme.css') . '?v=' . ($this->updated_at?->timestamp ?? 1);
    }

    public function previewUrl(): ?string
    {
        return $this->preview ? $this->assetUrl($this->preview) . '?v=' . ($this->updated_at?->timestamp ?? 1) : null;
    }
}
