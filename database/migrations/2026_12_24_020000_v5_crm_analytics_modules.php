<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v5 growth layer (agent C): CRM pipeline/tasks/campaigns/automations,
 * privacy-first analytics, courses, restaurant tables, calendar booking,
 * consultation requests and AI content drafts.
 *
 * Idempotent (hasTable/hasColumn guards) like the v3/v4 migrations, so it can
 * run on installs that partially applied it. Default lead stages and a few
 * ready-made (disabled) automation rules are seeded here so a fresh install
 * has a usable pipeline without a separate seeder run.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- CRM: pipeline stages + lead.stage_id ----------
        if (!Schema::hasTable('lead_stages')) {
            Schema::create('lead_stages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                $t->string('slug')->index();
                $t->string('color', 20)->nullable();
                $t->unsignedInteger('sort_order')->default(0);
                // open|won|lost — terminal stages close the lead.
                $t->string('kind')->default('open')->index();
                $t->boolean('is_default')->default(false);
                $t->boolean('is_active')->default(true)->index();
                $t->timestamps();
                $t->unique(['site_id', 'slug']);
            });
        }
        if (Schema::hasTable('leads') && !Schema::hasColumn('leads', 'stage_id')) {
            Schema::table('leads', function (Blueprint $t) {
                $t->foreignId('stage_id')->nullable()->after('status')
                    ->constrained('lead_stages')->nullOnDelete();
            });
        }
        $this->seedLeadStages();

        // ---------- CRM: follow-up tasks / reminders ----------
        if (!Schema::hasTable('lead_tasks')) {
            Schema::create('lead_tasks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('lead_id')->nullable()->constrained('leads')->cascadeOnDelete();
                $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $t->string('title');
                $t->text('description')->nullable();
                // call|email|meeting|follow_up|other
                $t->string('type')->default('follow_up')->index();
                // low|normal|high|urgent
                $t->string('priority')->default('normal')->index();
                $t->timestamp('due_at')->nullable()->index();
                $t->timestamp('remind_at')->nullable()->index();
                $t->timestamp('completed_at')->nullable()->index();
                $t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['assigned_to', 'completed_at', 'due_at']);
            });
        }

        // ---------- CRM: email campaigns ----------
        if (!Schema::hasTable('email_campaigns')) {
            Schema::create('email_campaigns', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                $t->string('subject');
                $t->longText('body');
                // Segment: {audience: subscribers|leads|both, tags: [], lead_status: null|string, lead_type: null|string}
                $t->json('segment')->nullable();
                // draft|queued|sending|sent|failed|cancelled
                $t->string('status')->default('draft')->index();
                $t->unsignedInteger('recipients_count')->default(0);
                $t->unsignedInteger('sent_count')->default(0);
                $t->unsignedInteger('failed_count')->default(0);
                $t->timestamp('scheduled_at')->nullable()->index();
                $t->timestamp('sent_at')->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('email_campaign_recipients')) {
            Schema::create('email_campaign_recipients', function (Blueprint $t) {
                $t->id();
                $t->foreignId('campaign_id')->constrained('email_campaigns')->cascadeOnDelete();
                $t->string('email')->index();
                $t->string('name')->nullable();
                // subscriber|lead
                $t->string('source')->default('subscriber');
                $t->unsignedBigInteger('source_id')->nullable();
                // Per-recipient unsubscribe token (also unsubscribes the source).
                $t->string('token', 64)->unique();
                // pending|sent|failed|skipped
                $t->string('status')->default('pending')->index();
                $t->text('error')->nullable();
                $t->timestamp('sent_at')->nullable();
                $t->timestamps();
                $t->unique(['campaign_id', 'email']);
            });
        }

        // ---------- CRM: automations ----------
        if (!Schema::hasTable('automation_rules')) {
            Schema::create('automation_rules', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                // lead.created|cart.abandoned|order.paid|booking.upcoming
                $t->string('event')->index();
                // Safe, limited action set (see AutomationRunner::ACTIONS).
                $t->string('action')->index();
                $t->json('action_config')->nullable();
                $t->json('conditions')->nullable();
                $t->boolean('is_active')->default(false)->index();
                $t->unsignedInteger('run_count')->default(0);
                $t->timestamp('last_run_at')->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('automation_logs')) {
            Schema::create('automation_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('rule_id')->nullable()->constrained('automation_rules')->nullOnDelete();
                $t->string('event')->index();
                $t->string('action')->nullable();
                // success|failed|skipped
                $t->string('status')->default('success')->index();
                $t->string('subject_type')->nullable();
                $t->unsignedBigInteger('subject_id')->nullable();
                $t->text('message')->nullable();
                $t->json('context')->nullable();
                $t->timestamps();
                $t->index(['subject_type', 'subject_id']);
            });
        }
        $this->seedAutomationRules();

        // ---------- Privacy-first analytics (no raw IP, no tracking cookie) ----------
        if (!Schema::hasTable('page_views')) {
            Schema::create('page_views', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('path', 500)->index();
                // Daily-rotating anonymous hash (date + ip + ua + app key salt);
                // cannot be reversed to an IP and changes every day.
                $t->string('visitor_hash', 64)->index();
                // Referrer host only, never the full URL/query.
                $t->string('referrer_host')->nullable()->index();
                $t->string('locale', 10)->nullable();
                // desktop|mobile|tablet|bot|unknown (coarse, from UA)
                $t->string('device')->default('unknown')->index();
                $t->timestamp('viewed_at')->index();
                $t->timestamps();
                $t->index(['site_id', 'viewed_at']);
            });
        }

        // ---------- Courses ----------
        if (!Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('title');
                $t->string('slug')->unique();
                $t->text('excerpt')->nullable();
                $t->longText('description')->nullable();
                $t->string('instructor')->nullable();
                $t->string('level')->default('beginner');
                $t->unsignedInteger('price')->default(0); // toman; 0 = free
                $t->unsignedSmallInteger('pass_score')->default(70); // quiz percent
                $t->boolean('is_published')->default(false)->index();
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('lessons')) {
            Schema::create('lessons', function (Blueprint $t) {
                $t->id();
                $t->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $t->string('title');
                $t->string('slug')->index();
                $t->longText('body')->nullable();
                $t->string('video_url', 500)->nullable();
                $t->unsignedInteger('duration_minutes')->nullable();
                $t->boolean('is_preview')->default(false);
                $t->boolean('is_published')->default(true)->index();
                $t->unsignedInteger('sort_order')->default(0);
                // Simple quiz: [{question, options:[...], correct: index}]
                $t->json('quiz')->nullable();
                $t->timestamps();
                $t->unique(['course_id', 'slug']);
            });
        }
        if (!Schema::hasTable('course_enrollments')) {
            Schema::create('course_enrollments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('name');
                $t->string('email')->index();
                $t->string('phone', 40)->nullable();
                // Unguessable token = the student's access link (no account needed).
                $t->string('access_token', 64)->unique();
                $t->json('completed_lessons')->nullable(); // [lesson_id, ...]
                $t->unsignedSmallInteger('progress_percent')->default(0);
                $t->timestamp('completed_at')->nullable();
                $t->string('certificate_code', 32)->nullable()->unique();
                $t->timestamps();
                $t->unique(['course_id', 'email']);
            });
        }
        if (!Schema::hasTable('quiz_attempts')) {
            Schema::create('quiz_attempts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('enrollment_id')->constrained('course_enrollments')->cascadeOnDelete();
                $t->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $t->json('answers')->nullable();
                $t->unsignedSmallInteger('score_percent')->default(0);
                $t->boolean('passed')->default(false)->index();
                $t->timestamps();
            });
        }

        // ---------- Restaurant menu + table ordering ----------
        if (!Schema::hasTable('restaurant_tables')) {
            Schema::create('restaurant_tables', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                $t->string('code', 32)->unique(); // printed on the table / in the QR link
                $t->unsignedSmallInteger('seats')->nullable();
                $t->boolean('is_active')->default(true)->index();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('restaurant_menu_items')) {
            Schema::create('restaurant_menu_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('title');
                $t->string('category')->default('اصلی')->index();
                $t->text('description')->nullable();
                $t->unsignedInteger('price')->default(0); // toman
                $t->boolean('is_available')->default(true)->index();
                $t->boolean('is_featured')->default(false);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('table_orders')) {
            Schema::create('table_orders', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('restaurant_table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
                $t->string('number', 32)->unique();
                $t->string('customer_name')->nullable();
                $t->string('phone', 40)->nullable();
                // new|preparing|ready|served|cancelled
                $t->string('status')->default('new')->index();
                $t->unsignedInteger('total')->default(0);
                $t->text('note')->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('table_order_items')) {
            Schema::create('table_order_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('table_order_id')->constrained('table_orders')->cascadeOnDelete();
                $t->foreignId('menu_item_id')->nullable()->constrained('restaurant_menu_items')->nullOnDelete();
                $t->string('title'); // snapshot
                $t->unsignedInteger('price')->default(0); // snapshot, toman
                $t->unsignedSmallInteger('quantity')->default(1);
                $t->text('note')->nullable();
                $t->timestamps();
            });
        }

        // ---------- Calendar booking ----------
        if (!Schema::hasTable('booking_providers')) {
            Schema::create('booking_providers', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                $t->string('title')->nullable(); // e.g. پزشک / مشاور / آرایشگر
                $t->text('bio')->nullable();
                $t->boolean('is_active')->default(true)->index();
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('booking_services')) {
            Schema::create('booking_services', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('provider_id')->nullable()->constrained('booking_providers')->nullOnDelete();
                $t->string('title');
                $t->text('description')->nullable();
                $t->unsignedInteger('duration_minutes')->default(30);
                $t->unsignedInteger('price')->default(0); // toman
                // How many bookings may share one slot (group classes etc.).
                $t->unsignedSmallInteger('capacity')->default(1);
                // Weekly availability: {"sat":[["09:00","13:00"]], ...} keys sat..fri
                $t->json('availability')->nullable();
                $t->boolean('is_active')->default(true)->index();
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('calendar_bookings')) {
            Schema::create('calendar_bookings', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('booking_service_id')->constrained('booking_services')->cascadeOnDelete();
                $t->foreignId('provider_id')->nullable()->constrained('booking_providers')->nullOnDelete();
                $t->string('name');
                $t->string('phone', 40)->index();
                $t->string('email')->nullable();
                $t->date('date')->index();
                $t->string('start_time', 5); // HH:MM
                $t->string('end_time', 5);
                // pending|confirmed|cancelled|done|no_show
                $t->string('status')->default('pending')->index();
                $t->string('cancel_token', 64)->unique();
                $t->text('note')->nullable();
                $t->text('admin_note')->nullable();
                $t->timestamps();
                $t->index(['booking_service_id', 'date', 'start_time', 'status'], 'calendar_bookings_slot_idx');
            });
        }

        // ---------- Consultation requests (portfolio companion) ----------
        if (!Schema::hasTable('consultation_requests')) {
            Schema::create('consultation_requests', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                $t->string('phone', 40);
                $t->string('email')->nullable();
                $t->string('topic')->nullable();
                $t->string('preferred_time')->nullable();
                $t->text('message')->nullable();
                // Optional link to the portfolio item the visitor came from.
                $t->unsignedBigInteger('showcase_item_id')->nullable()->index();
                // new|contacted|scheduled|done|cancelled
                $t->string('status')->default('new')->index();
                $t->text('admin_note')->nullable();
                $t->timestamps();
            });
        }

        // ---------- AI content drafts (human approval required) ----------
        if (!Schema::hasTable('ai_drafts')) {
            Schema::create('ai_drafts', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                // article|product_description|seo_meta
                $t->string('type')->index();
                $t->string('title')->nullable();
                $t->longText('body')->nullable();
                $t->string('meta_title')->nullable();
                $t->text('meta_description')->nullable();
                $t->text('prompt')->nullable();
                $t->string('model')->nullable();
                // pending|approved|rejected|applied
                $t->string('status')->default('pending')->index();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('reviewed_at')->nullable();
                // Where an approved draft was applied (article/product id), if anywhere.
                $t->string('applied_type')->nullable();
                $t->unsignedBigInteger('applied_id')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'stage_id')) {
            Schema::table('leads', function (Blueprint $t) {
                $t->dropConstrainedForeignId('stage_id');
            });
        }
        foreach ([
            'ai_drafts', 'consultation_requests', 'calendar_bookings',
            'booking_services', 'booking_providers', 'table_order_items',
            'table_orders', 'restaurant_menu_items', 'restaurant_tables',
            'quiz_attempts', 'course_enrollments', 'lessons', 'courses',
            'page_views', 'automation_logs', 'automation_rules',
            'email_campaign_recipients', 'email_campaigns', 'lead_tasks',
            'lead_stages',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function seedLeadStages(): void
    {
        if (!Schema::hasTable('lead_stages') || DB::table('lead_stages')->exists()) return;
        $now = now();
        $stages = [
            ['name' => 'جدید', 'slug' => 'new', 'color' => 'warning', 'kind' => 'open', 'is_default' => true],
            ['name' => 'تماس گرفته شد', 'slug' => 'contacted', 'color' => 'info', 'kind' => 'open', 'is_default' => false],
            ['name' => 'واجد شرایط', 'slug' => 'qualified', 'color' => 'primary', 'kind' => 'open', 'is_default' => false],
            ['name' => 'پیشنهاد ارسال شد', 'slug' => 'proposal', 'color' => 'primary', 'kind' => 'open', 'is_default' => false],
            ['name' => 'تبدیل شد', 'slug' => 'won', 'color' => 'success', 'kind' => 'won', 'is_default' => false],
            ['name' => 'از دست رفت', 'slug' => 'lost', 'color' => 'danger', 'kind' => 'lost', 'is_default' => false],
        ];
        foreach ($stages as $i => $stage) {
            DB::table('lead_stages')->insert($stage + [
                'site_id' => null, 'sort_order' => $i, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        // Backfill existing leads onto the stage matching their status.
        if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'stage_id')) {
            foreach (DB::table('lead_stages')->get() as $stage) {
                DB::table('leads')->whereNull('stage_id')->where('status', $stage->slug)
                    ->update(['stage_id' => $stage->id]);
            }
            $default = DB::table('lead_stages')->where('is_default', true)->value('id');
            if ($default) DB::table('leads')->whereNull('stage_id')->update(['stage_id' => $default]);
        }
    }

    private function seedAutomationRules(): void
    {
        if (!Schema::hasTable('automation_rules') || DB::table('automation_rules')->exists()) return;
        $now = now();
        $rules = [
            [
                'name' => 'لید جدید ← وظیفه پیگیری فردا', 'event' => 'lead.created',
                'action' => 'create_task',
                'action_config' => ['title' => 'پیگیری لید جدید: {{ name }}', 'due_in_days' => 1, 'priority' => 'high'],
            ],
            [
                'name' => 'سبد رهاشده ← ایمیل یادآوری', 'event' => 'cart.abandoned',
                'action' => 'send_email',
                'action_config' => [
                    'subject' => 'سبد خرید شما منتظر است',
                    'body' => "سلام {{ name }} عزیز،\nچند قلم کالا در سبد خرید شما باقی مانده است. برای تکمیل خرید به سایت برگردید.\n{{ site_name }}",
                ],
            ],
            [
                'name' => 'سفارش پرداخت‌شده ← برچسب مشتری', 'event' => 'order.paid',
                'action' => 'tag_lead', 'action_config' => ['tag' => 'مشتری'],
            ],
            [
                'name' => 'رزرو نزدیک ← وظیفه یادآوری', 'event' => 'booking.upcoming',
                'action' => 'create_task',
                'action_config' => ['title' => 'یادآوری رزرو: {{ name }}', 'due_in_days' => 0, 'priority' => 'normal'],
            ],
        ];
        foreach ($rules as $rule) {
            DB::table('automation_rules')->insert([
                'site_id' => null, 'name' => $rule['name'], 'event' => $rule['event'],
                'action' => $rule['action'],
                'action_config' => json_encode($rule['action_config'], JSON_UNESCAPED_UNICODE),
                'conditions' => null, 'is_active' => false, // ready-made but OFF until admin enables
                'run_count' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
};
