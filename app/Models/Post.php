<?php

namespace App\Models;

use App\Support\Markdown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A news post. Without published_at it is a draft. */
class Post extends Model
{
    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'cover', 'author_id', 'pinned', 'published_at'];

    protected function casts(): array
    {
        return ['pinned' => 'boolean', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Post $post) => $post->author_id ??= auth()->id());
        static::saving(function (Post $post) {
            if (blank($post->slug)) {
                $base = Str::slug($post->title) ?: 'post';
                $slug = $base;
                for ($n = 2; static::where('slug', $slug)->whereKeyNot($post->getKey())->exists(); $n++) {
                    $slug = $base.'-'.$n;
                }
                $post->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeNewest($query)
    {
        return $query->orderByDesc('pinned')->orderByDesc('published_at');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function html()
    {
        return Markdown::html($this->body);
    }

    public function summary(int $limit = 180): string
    {
        return filled($this->excerpt) ? $this->excerpt : Markdown::plain($this->body, $limit);
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? Storage::disk('public')->url($this->cover) : null;
    }
}
