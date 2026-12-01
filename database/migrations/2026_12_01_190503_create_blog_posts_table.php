<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_posts')) {
            return;
        }

        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120)->default('CareMate Editorial Team');
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 80)->default('Elderly Care')->index();
            $table->text('excerpt');
            $table->longText('content');
            $table->string('cover_image', 500)->nullable();
            $table->string('status', 20)->default('published')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedSmallInteger('reading_time_minutes')->default(4);
            $table->unsignedInteger('views_count')->default(0);
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
