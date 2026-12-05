<?php

namespace Modules\VoteShop\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ShopOrder extends Model
{
    protected $table = 'shop_orders';

    protected $fillable = ['user_id', 'shop_item_id', 'item_name', 'cost', 'realm_id', 'character', 'status', 'note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
