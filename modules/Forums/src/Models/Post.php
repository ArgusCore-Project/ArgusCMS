<?php

namespace Modules\Forums\Models;

use App\Models\User;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $table = 'forum_posts';

    protected $fillable = ['topic_id', 'user_id', 'body', 'hidden_at'];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
    }

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function html()
    {
        return Markdown::userHtml($this->body);
    }
}
