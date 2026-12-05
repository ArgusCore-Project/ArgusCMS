<?php

namespace Modules\VoteShop\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ShopItem extends Model
{
    protected $table = 'shop_items';

    protected $fillable = ['name', 'description', 'cost', 'item_id', 'count', 'active', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
