<?php

namespace Modules\VoteShop\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PointEntry extends Model
{
    protected $table = 'point_entries';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'amount', 'reason'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
