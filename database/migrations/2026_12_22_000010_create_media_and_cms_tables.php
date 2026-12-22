<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMediaAndCmsTables extends Migration
{
    public function up()
    {
        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime_type', 100)->index();
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            // Resized WebP copies: {"480": "media/...-480.webp", ...}
            $table->json('variants')->nullable();
            $table->char('sha1', 40)->index();
            $table->string('title')->nullable();
            $table->string('alt')->nullable();
            $table->string('caption', 500)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location', 50)->unique();
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('label');
            $table->string('url', 500);
            $table->string('style', 20)->default('link');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['menu_id', 'position']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // Card heading with its own line breaks, e.g. "Interior\nDesign"
            $table->string('card_heading')->nullable();
            $table->string('icon', 20)->nullable();
            $table->string('summary', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('featured_image', 500)->nullable();
            $table->string('image_alt')->nullable();
            $table->json('gallery')->nullable();
            $table->json('benefits')->nullable();
            $table->json('process')->nullable();
            $table->json('faqs')->nullable();
            $table->string('cta_heading')->nullable();
            $table->string('cta_text', 500)->nullable();
            $table->unsignedInteger('position')->default(0)->index();
            $table->boolean('is_featured')->default(true);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            // default | home | landing (service + location pages)
            $table->string('template', 30)->default('default');
            $table->string('excerpt', 500)->nullable();
            $table->string('featured_image', 500)->nullable();
            $table->string('image_alt')->nullable();
            $table->string('location')->nullable();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('name');
            $table->json('content')->nullable();
            // Saved but unpublished edits; null means nothing is pending.
            $table->json('draft_content')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->index(['page_id', 'position']);
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('photo', 500)->nullable();
            $table->text('biography')->nullable();
            $table->string('qualification')->nullable();
            $table->string('experience')->nullable();
            $table->json('social_links')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach (['team_members', 'page_sections', 'pages', 'services', 'menu_items', 'menus', 'settings', 'media', 'media_folders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
