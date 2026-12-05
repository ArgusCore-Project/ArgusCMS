<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vote_sites', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('url', 500);                            // the server's voting page on the toplist
            $table->unsignedInteger('points')->default(1);
            $table->unsignedInteger('hours')->default(12);         // how long until the same player can vote there again
            $table->boolean('active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vote_site_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['vote_site_id', 'user_id', 'created_at']);
        });

        // Every change of a player's points; the balance is the sum
        Schema::create('point_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->string('reason');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('shop_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('cost');
            $table->unsignedInteger('item_id');                    // the game's item
            $table->unsignedInteger('count')->default(1);
            $table->boolean('active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 120);
            $table->unsignedInteger('cost');
            $table->unsignedBigInteger('realm_id');
            $table->string('character', 24);
            $table->string('status', 20);                          // delivered, failed
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['shop_orders', 'shop_items', 'point_entries', 'votes', 'vote_sites'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
