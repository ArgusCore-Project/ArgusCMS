<?php

namespace Modules\Forums\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Topic extends Model
{
    protected $table = 'forum_topics';

    protected $fillable = ['board_id', 'user_id', 'title', 'pinned', 'locked', 'replies', 'last_user_id', 'last_post_at'];

    protected function casts(): array
    {
        return ['pinned' => 'boolean', 'locked' => 'boolean', 'last_post_at' => 'datetime'];
    }

    public function board()
    {
        return $this->belongsTo(Board::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lastUser()
    {
        return $this->belongsTo(User::class, 'last_user_id');
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
