<?php

namespace App\Models;

use App\Game\GameManager;
use Illuminate\Database\Eloquent\Model;

/** A realm as the site shows it, with the way to its characters database and its console. */
class Realm extends Model
{
    protected $fillable = ['name', 'driver', 'game_id', 'address', 'port', 'characters', 'characters_password', 'soap', 'soap_password', 'kind', 'visible', 'sort'];

    protected $hidden = ['characters_password', 'soap_password'];

    protected function casts(): array
    {
        return ['characters' => 'array', 'soap' => 'array', 'characters_password' => 'encrypted', 'soap_password' => 'encrypted', 'visible' => 'boolean'];
    }

    public function scopeShown($query)
    {
        return $query->where('visible', true)->orderBy('sort')->orderBy('id');
    }

    public function isOnline(): bool
    {
        return app(GameManager::class)->isOnline($this);
    }

    public function playersOnline(): ?int
    {
        return app(GameManager::class)->onlineCount($this);
    }

    public function characterStore()
    {
        return app(GameManager::class)->driver($this->driver)->characters($this);
    }
}
