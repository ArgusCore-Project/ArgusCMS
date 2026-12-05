<?php

namespace Modules\VoteShop\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    protected $table = 'votes';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'vote_site_id', 'ip'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
