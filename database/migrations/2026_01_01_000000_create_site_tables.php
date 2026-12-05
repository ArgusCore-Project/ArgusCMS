<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 120)->primary();
            $table->longText('value')->nullable();                   // JSON
        });

        // The game's realms as the site shows them, each with the way to its characters database and console
        Schema::create('realms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('driver', 40)->default('arguscore');
            $table->unsignedInteger('game_id')->default(1);          // the realm's id on the game server (realmlist.id)
            $table->string('address')->default('127.0.0.1');         // where players connect, and where "online" is checked
            $table->unsignedInteger('port')->default(8085);
            $table->json('characters')->nullable();                  // host, port, database, username
            $table->text('characters_password')->nullable();         // encrypted
            $table->json('soap')->nullable();                        // host, port, username
            $table->text('soap_password')->nullable();               // encrypted
            $table->string('kind', 40)->default('Normal');           // a word shown next to the name: Normal, PvP, RP...
            $table->boolean('visible')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('excerpt', 400)->nullable();
            $table->longText('body')->nullable();                    // Markdown
            $table->string('cover')->nullable();                     // a picture on the public disk
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('pinned')->default(false);
            $table->timestamp('published_at')->nullable()->index();  // empty: a draft
            $table->timestamps();
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('hidden_at')->nullable();              // hidden by staff
            $table->timestamps();
        });

        // Pages the owner writes: how to connect, rules...
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('body')->nullable();                    // Markdown
            $table->boolean('in_menu')->default(false);
            $table->boolean('published')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pages', 'comments', 'posts', 'realms', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
