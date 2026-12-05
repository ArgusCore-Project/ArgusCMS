<?php

namespace Modules\Forums\Models;

use Illuminate\Database\Eloquent\Model;

class Board extends Model
{
    protected $table = 'forum_boards';

    protected $fillable = ['name', 'description', 'group', 'team_only', 'sort'];

    protected function casts(): array
    {
        return ['team_only' => 'boolean'];
    }

    public function topics()
    {
        return $this->hasMany(Topic::class);
    }
}
