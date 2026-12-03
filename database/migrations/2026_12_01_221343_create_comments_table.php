<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('comments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('post_id')->constrained()->cascadeOnDelete();
        $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
        $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->string('author_name', 60);
        $table->string('author_email')->nullable();
        $table->text('body');
        $table->string('status', 12)->default('pending');   // pending | approved | spam
        $table->string('ip_hash', 64)->nullable();          // a fingerprint, never the real address
        $table->string('body_hash', 40)->nullable();        // spots repeated comments
        $table->timestamp('approved_at')->nullable();
        $table->timestamps();

        $table->index(['post_id', 'status', 'created_at']);
        $table->index(['blog_id', 'status']);
    });

    Schema::table('blogs', function (Blueprint $table) {
        if (! Schema::hasColumn('blogs', 'comments_mode')) {
            $table->string('comments_mode', 12)->default('moderated');   // open | moderated | off
        }
    });
}

public function down(): void
{
    Schema::table('blogs', function (Blueprint $table) {
        $table->dropColumn('comments_mode');
    });

    Schema::dropIfExists('comments');
}
};
