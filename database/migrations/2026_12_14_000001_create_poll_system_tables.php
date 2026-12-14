<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('login', 64)->unique();
            $table->string('name', 120);
            $table->string('role', 20)->index();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('title_key', 255)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('admins')->restrictOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('shuffle_options')->default(false);
            $table->boolean('is_imported')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'status', 'created_at']);
        });

        Schema::create('poll_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('type', 20);
            $table->string('text', 255);
            $table->boolean('required')->default(true);
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->unsignedTinyInteger('min_choices')->nullable();
            $table->unsignedTinyInteger('max_choices')->nullable();
            $table->unique(['poll_id', 'position']);
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('poll_questions')->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('text', 128);
            $table->unique(['question_id', 'position']);
        });

        Schema::table('poll_questions', function (Blueprint $table) {
            $table->foreignId('depends_on_question_id')->nullable()->constrained('poll_questions')->nullOnDelete();
            $table->foreignId('depends_on_option_id')->nullable()->constrained('poll_options')->nullOnDelete();
        });

        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('admins')->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name', 64);
            $table->unsignedInteger('limit')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('opens_count')->default(0);
            $table->unsignedBigInteger('click_count')->default(0);
            $table->unsignedBigInteger('start_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['poll_id', 'is_active', 'expires_at']);
        });

        Schema::create('poll_link_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('short_link_id')->constrained()->cascadeOnDelete();
            $table->char('browser_hash', 64);
            $table->timestamp('last_visited_at');
            $table->unique(['short_link_id', 'browser_hash']);
        });

        Schema::create('poll_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->restrictOnDelete();
            $table->foreignId('short_link_id')->constrained()->restrictOnDelete();
            $table->char('browser_hash', 64);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('completed_at')->nullable()->index();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_suspicious')->default(false)->index();
            $table->boolean('is_excluded')->default(false)->index();
            $table->timestamps();
            $table->unique(['short_link_id', 'browser_hash']);
            $table->index(['poll_id', 'completed_at', 'is_excluded']);
        });

        Schema::create('poll_response_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained('poll_responses')->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('poll_questions')->nullOnDelete();
            $table->string('question_text_snapshot', 255);
            $table->string('question_type_snapshot', 20);
            $table->unsignedTinyInteger('scale_value')->nullable();
            $table->text('text_value')->nullable();
            $table->timestamps();
            $table->unique(['response_id', 'question_id']);
            $table->index(['question_id', 'scale_value']);
        });

        Schema::create('poll_response_answer_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_id')->constrained('poll_response_answers')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('poll_options')->nullOnDelete();
            $table->string('option_text_snapshot', 128);
            $table->unique(['answer_id', 'option_id']);
            $table->index(['option_id', 'answer_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('action', 64);
            $table->string('entity_type', 120);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('poll_response_answer_options');
        Schema::dropIfExists('poll_response_answers');
        Schema::dropIfExists('poll_responses');
        Schema::dropIfExists('poll_link_visitors');
        Schema::dropIfExists('short_links');
        Schema::table('poll_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('depends_on_option_id');
            $table->dropConstrainedForeignId('depends_on_question_id');
        });
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('poll_questions');
        Schema::dropIfExists('polls');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('admins');
    }
};
