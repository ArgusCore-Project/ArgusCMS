<?php

namespace App\Models;

use App\Support\Markdown;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;

/** A page the owner writes. In its text, {realmlist}, {site} and {discord} are replaced by the settings' values. */
class Page extends Model
{
    protected $fillable = ['slug', 'title', 'body', 'in_menu', 'published', 'sort'];

    protected function casts(): array
    {
        return ['in_menu' => 'boolean', 'published' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function html()
    {
        $text = strtr((string) $this->body, [
            '{realmlist}' => (string) (Settings::get('site.realmlist') ?: parse_url(config('app.url'), PHP_URL_HOST)),
            '{site}'      => (string) Settings::get('site.name'),
            '{discord}'   => (string) Settings::get('site.discord'),
        ]);
        return Markdown::html($text);
    }
}
