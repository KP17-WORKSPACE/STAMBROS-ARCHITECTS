<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSeoAndCareersTables extends Migration
{
    public function up()
    {
        Schema::create('seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type');
            $table->unsignedBigInteger('seoable_id');
            $table->string('title')->nullable();
            $table->string('description', 500)->nullable();
            $table->string('focus_keyword')->nullable();
            $table->string('related_keywords', 1000)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('is_indexable')->default(true);
            $table->boolean('is_followable')->default(true);
            $table->string('og_title')->nullable();
            $table->string('og_description', 500)->nullable();
            $table->string('og_image', 500)->nullable();
            $table->string('schema_type', 40)->nullable();
            $table->timestamps();
            $table->unique(['seoable_type', 'seoable_id']);
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 500)->unique();
            // Null only for 410 (gone).
            $table->string('to_url', 1000)->nullable();
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('hits')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('keyword_targets', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('keyword_group')->nullable();
            $table->string('search_intent', 30)->default('informational');
            $table->string('related_keywords', 1000)->nullable();
            $table->string('target_url', 500)->nullable();
            $table->string('content_type', 30)->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('status', 30)->default('planned');
            $table->foreignId('author_id')->nullable()->constrained()->nullOnDelete();
            $table->date('target_date')->nullable();
            $table->text('research_notes')->nullable();
            $table->text('performance_notes')->nullable();
            $table->timestamps();
            $table->index(['keyword', 'search_intent']);
        });

        Schema::create('seo_audit_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('queued');
            $table->unsignedInteger('pages_checked')->default(0);
            $table->unsignedInteger('issues_found')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seo_audit_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seo_audit_run_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50)->index();
            $table->string('severity', 10);
            $table->string('url', 1000);
            $table->string('details', 1000)->nullable();
            $table->string('recommendation', 1000)->nullable();
            $table->string('resolution', 20)->default('open');
            $table->timestamps();
        });

        Schema::create('job_openings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('department')->nullable();
            $table->longText('description')->nullable();
            $table->string('experience')->nullable();
            $table->string('employment_type', 30)->nullable();
            $table->string('location')->nullable();
            $table->date('deadline')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_opening_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->text('cover_letter')->nullable();
            // Path on the private disk.
            $table->string('resume_path')->nullable();
            $table->string('resume_name')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        // Delivery log of outgoing email and WhatsApp messages.
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->string('template', 100);
            $table->string('recipient');
            $table->nullableMorphs('related');
            $table->string('status', 20)->default('queued')->index();
            $table->string('provider_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach (['message_logs', 'job_applications', 'job_openings', 'seo_audit_issues', 'seo_audit_runs', 'keyword_targets', 'redirects', 'seo_metadata'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
