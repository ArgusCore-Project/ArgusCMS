<?php

namespace Modules\VoteShop\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class VoteSite extends Model
{
    protected $table = 'vote_sites';

    protected $fillable = ['name', 'url', 'points', 'hours', 'active', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
