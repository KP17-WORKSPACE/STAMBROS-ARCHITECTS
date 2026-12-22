<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePortfolioAndJournalTables extends Migration
{
    public function up()
    {
        Schema::create('portfolio_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Public case studies. The link to an internal project is optional and
        // nothing is copied from it automatically.
        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('portfolio_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('card_label')->nullable();
            $table->string('location')->nullable();
            $table->string('client_name')->nullable();
            $table->boolean('show_client')->default(false);
            $table->decimal('area_sqft', 12, 2)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('project_status')->nullable();
            $table->string('summary', 500)->nullable();
            $table->longText('body')->nullable();
            $table->longText('design_approach')->nullable();
            $table->longText('challenges')->nullable();
            $table->longText('solutions')->nullable();
            $table->string('featured_image', 500)->nullable();
            $table->string('image_alt')->nullable();
            $table->string('before_image', 500)->nullable();
            $table->string('after_image', 500)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->unsignedInteger('position')->default(0)->index();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        Schema::create('portfolio_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('alt')->nullable();
            $table->string('caption', 500)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_project_service', function (Blueprint $table) {
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['portfolio_project_id', 'service_id'], 'portfolio_service_primary');
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('client_designation')->nullable();
            $table->string('photo', 500)->nullable();
            $table->text('content');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->foreignId('portfolio_project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_approved')->default(false);
            $table->timestamps();
        });

        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('designation')->nullable();
            $table->string('photo', 500)->nullable();
            $table->text('biography')->nullable();
            $table->timestamps();
        });

        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('article_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('featured_image', 500)->nullable();
            $table->string('image_alt')->nullable();
            $table->string('image_caption', 500)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->json('faqs')->nullable();
            $table->boolean('show_toc')->default(true);
            $table->unsignedSmallInteger('reading_minutes')->default(1);
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        $pivots = [
            'article_category_pivot' => ['article_id' => 'articles', 'article_category_id' => 'article_categories'],
            'article_tag_pivot' => ['article_id' => 'articles', 'article_tag_id' => 'article_tags'],
            'article_service' => ['article_id' => 'articles', 'service_id' => 'services'],
            'article_portfolio_project' => ['article_id' => 'articles', 'portfolio_project_id' => 'portfolio_projects'],
            'article_related' => ['article_id' => 'articles', 'related_article_id' => 'articles'],
        ];
        foreach ($pivots as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($name, $columns) {
                foreach ($columns as $column => $references) {
                    $table->foreignId($column)->constrained($references)->cascadeOnDelete();
                }
                $table->primary(array_keys($columns), $name . '_primary');
            });
        }
    }

    public function down()
    {
        foreach (['article_related', 'article_portfolio_project', 'article_service', 'article_tag_pivot', 'article_category_pivot', 'articles', 'article_tags', 'article_categories', 'authors', 'testimonials', 'portfolio_project_service', 'portfolio_images', 'portfolio_projects', 'portfolio_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
