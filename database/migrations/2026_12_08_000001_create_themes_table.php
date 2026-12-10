<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('version', 20)->default('1.0.0');
            $t->string('author')->nullable();
            $t->text('description')->nullable();
            $t->string('preview')->nullable();        // path inside the package, e.g. preview.png
            $t->boolean('is_enabled')->default(true);  // bloggers can pick it
            $t->boolean('is_pro')->default(false);     // Pro bloggers only
            $t->boolean('is_default')->default(false); // used by the main site + blogs with no choice
            $t->timestamps();
        });

        Schema::table('blogs', function (Blueprint $t) {
            // null = follow site default, 0 = classic (no theme), >0 = themes.id
            $t->unsignedBigInteger('theme_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('blogs', fn (Blueprint $t) => $t->dropColumn('theme_id'));
        Schema::dropIfExists('themes');
    }
};
