<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('locations')) {
            Schema::create('locations', function (Blueprint $table): void {
                $table->id();
                $table->string('type', 20)->default('city'); // city | airport
                $table->string('city', 100);
                $table->string('country', 100);
                $table->char('country_code', 2);
                $table->string('airport', 150)->nullable();
                $table->char('iata', 3)->nullable()->unique();
                $table->boolean('is_popular')->default(false);
                $table->unsignedInteger('search_count')->default(0);
                $table->timestamps();

                $table->index(['city', 'country']);
                $table->index(['is_popular', 'search_count']);
            });
        }

        if (! Schema::hasTable('offers')) {
            Schema::create('offers', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->nullable()->unique();
                $table->string('category', 20); // flight | hotel | tour | esim
                $table->string('badge', 30)->nullable();
                $table->string('kind', 50)->nullable();
                $table->json('title');
                $table->json('sub')->nullable();
                $table->json('body')->nullable();
                $table->string('image_path')->nullable();
                $table->string('target_screen')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['category', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('featured_destinations')) {
            Schema::create('featured_destinations', function (Blueprint $table): void {
                $table->id();
                $table->string('region', 30); // gulf | europe | asia | islands
                $table->json('name');
                $table->string('country', 100)->nullable();
                $table->char('country_code', 2)->nullable();
                $table->string('city', 100)->nullable();
                $table->json('description')->nullable();
                $table->string('image_path')->nullable();
                $table->boolean('destination_of_month')->default(false);
                $table->boolean('has_visa')->default(false);
                $table->boolean('has_esim')->default(false);
                $table->unsignedBigInteger('from_price_cents')->default(0);
                $table->string('target_screen')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['region', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('legal_pages')) {
            Schema::create('legal_pages', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 40)->unique(); // terms | privacy
                $table->json('title');
                $table->json('sections'); // [{n, heading, paragraph}]
                $table->string('version', 20)->default('1.0');
                $table->timestamp('effective_at')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('faqs')) {
            Schema::create('faqs', function (Blueprint $table): void {
                $table->id();
                $table->string('category', 40)->nullable();
                $table->json('question');
                $table->json('answer');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['category', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table): void {
                $table->id();
                $table->string('reference', 30)->unique();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
                $table->string('subject');
                $table->string('category', 40)->nullable(); // booking | payment | visa | esim | other
                $table->string('status', 20)->default('open'); // open | pending | resolved | closed
                $table->string('priority', 20)->default('normal');
                $table->timestamp('last_reply_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['status', 'last_reply_at']);
            });
        }

        if (! Schema::hasTable('support_ticket_messages')) {
            Schema::create('support_ticket_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('sender_type', 20)->default('customer'); // customer | staff | system
                $table->text('body');
                $table->boolean('is_internal')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['support_ticket_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('notification_preferences')) {
            Schema::create('notification_preferences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->json('preferences');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('saved_searches')) {
            Schema::create('saved_searches', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20); // destinations | hotels | esim | visa | tours
                $table->string('query', 150);
                $table->json('filters')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'type', 'query']);
                $table->index(['user_id', 'last_used_at']);
            });
        }

        if (! Schema::hasTable('search_events')) {
            Schema::create('search_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('query', 150);
                $table->string('type', 20)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['query', 'created_at']);
            });
        }

        if (! Schema::hasTable('visa_application_messages')) {
            Schema::create('visa_application_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('visa_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('sender_type', 20)->default('company'); // company | customer | platform
                $table->text('body');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['visa_application_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'visa_application_messages', 'search_events', 'saved_searches',
            'notification_preferences', 'support_ticket_messages', 'support_tickets',
            'faqs', 'legal_pages', 'featured_destinations', 'offers', 'locations',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
