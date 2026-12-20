<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Arman v7 industry modules: real estate, clinic, learning, kitchen, industrial. Every change is guarded (hasTable/hasColumn) so the migration is
 * safe on partially migrated installs and re-runnable after a failure.
 * No foreign-key constraints: matches the existing schema style
 * (unsignedBigInteger + index), so table creation order never matters. */
return new class extends Migration
{
    public function up(): void
    {
        $this->create('properties', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('agent_id')->nullable()->index();
            $t->string('title', 190);
            $t->string('slug', 191)->index();
            $t->longText('description')->nullable();
            $t->string('deal_type', 10)->default('sale')->index();
            $t->string('property_type', 20)->default('apartment')->index();
            $t->unsignedBigInteger('price')->nullable();
            $t->unsignedBigInteger('deposit')->nullable();
            $t->unsignedBigInteger('monthly_rent')->nullable();
            $t->string('city', 120)->nullable()->index();
            $t->string('district', 120)->nullable();
            $t->string('address', 500)->nullable();
            $t->unsignedInteger('area')->nullable();
            $t->unsignedInteger('rooms')->nullable();
            $t->unsignedInteger('bathrooms')->nullable();
            $t->integer('floor')->nullable();
            $t->unsignedInteger('year_built')->nullable();
            $t->json('features')->nullable();
            $t->json('media_ids')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->boolean('is_featured')->default(false)->index();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['site_id', 'slug'], 'properties_site_slug_unique');
            $t->index(['site_id', 'status', 'city'], 'properties_site_status_city_idx');
            $t->index(['deal_type', 'property_type', 'price'], 'properties_filter_idx');
        });

        $this->create('property_viewing_requests', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('property_id')->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('name', 190);
            $t->string('phone', 40);
            $t->string('email', 190)->nullable();
            $t->timestamp('preferred_at')->nullable();
            $t->string('status', 20)->default('new')->index();
            $t->text('note')->nullable();
            $t->string('ip_address', 64)->nullable();
            $t->timestamps();
            $t->index(['property_id', 'status'], 'property_viewings_property_status_idx');
        });

        $this->create('doctors', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('name', 190);
            $t->string('slug', 191)->index();
            $t->string('specialty', 190)->nullable()->index();
            $t->text('bio')->nullable();
            $t->unsignedBigInteger('visit_fee')->nullable();
            $t->json('schedule')->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['site_id', 'slug'], 'doctors_site_slug_unique');
        });

        $this->create('clinic_appointments', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('doctor_id')->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('patient_name', 190);
            $t->string('patient_phone', 40);
            $t->string('patient_email', 190)->nullable();
            $t->timestamp('starts_at')->index();
            $t->timestamp('ends_at')->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->string('reason', 500)->nullable();
            $t->text('note')->nullable();
            $t->string('cancel_token', 64)->nullable()->unique();
            $t->timestamps();
            // Overlap checks scan one doctor's active window.
            $t->index(['doctor_id', 'status', 'starts_at'], 'clinic_appts_doctor_window_idx');
        });

        $this->create('medical_records', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('doctor_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('patient_name', 190);
            $t->string('patient_phone', 40)->nullable()->index();
            $t->string('title', 190)->nullable();
            $t->longText('diagnosis')->nullable();
            $t->longText('prescription')->nullable();
            $t->longText('notes')->nullable();
            $t->timestamp('visited_at')->nullable()->index();
            $t->json('attachments')->nullable();
            $t->timestamps();
        });

        $this->create('learning_paths', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('title', 190);
            $t->string('slug', 191)->index();
            $t->text('description')->nullable();
            $t->json('course_ids')->nullable();
            $t->string('level', 20)->default('all');
            $t->boolean('is_published')->default(false)->index();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['site_id', 'slug'], 'learning_paths_site_slug_unique');
        });

        $this->create('assignments', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('course_id')->nullable()->index();
            $t->unsignedBigInteger('learning_path_id')->nullable()->index();
            $t->string('title', 190);
            $t->longText('description')->nullable();
            $t->timestamp('due_at')->nullable()->index();
            $t->unsignedInteger('max_score')->default(20);
            $t->boolean('is_published')->default(false)->index();
            $t->timestamps();
        });

        $this->create('assignment_submissions', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('assignment_id')->index();
            $t->unsignedBigInteger('user_id')->index();
            $t->longText('body')->nullable();
            $t->string('file_path', 500)->nullable();
            $t->string('status', 20)->default('submitted')->index();
            $t->decimal('score', 6, 2)->nullable();
            $t->text('feedback')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamp('graded_at')->nullable();
            $t->unsignedBigInteger('graded_by')->nullable()->index();
            $t->timestamps();
            $t->unique(['assignment_id', 'user_id'], 'assignment_submissions_unique');
        });

        $this->create('kitchen_tickets', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            // One ticket per table order: creation from an order is idempotent.
            $t->unsignedBigInteger('table_order_id')->nullable()->unique();
            $t->string('number', 40)->nullable()->index();
            $t->string('station', 20)->default('kitchen')->index();
            $t->string('status', 20)->default('queued')->index();
            $t->json('items_snapshot')->nullable();
            $t->integer('priority')->default(0);
            $t->string('note', 500)->nullable();
            $t->timestamp('queued_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('ready_at')->nullable();
            $t->timestamp('served_at')->nullable();
            $t->timestamps();
            $t->index(['site_id', 'status', 'station'], 'kitchen_tickets_board_idx');
        });

        $this->create('warehouses', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('name', 190);
            $t->string('code', 60)->nullable()->index();
            $t->string('city', 120)->nullable();
            $t->string('address', 500)->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->unique(['site_id', 'code'], 'warehouses_site_code_unique');
        });

        $this->create('suppliers', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('name', 190);
            $t->string('contact_name', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email', 190)->nullable();
            $t->string('address', 500)->nullable();
            $t->string('economic_code', 60)->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });

        $this->create('purchase_requests', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('warehouse_id')->nullable()->index();
            $t->unsignedBigInteger('supplier_id')->nullable()->index();
            $t->unsignedBigInteger('requested_by')->nullable()->index();
            $t->unsignedBigInteger('approved_by')->nullable()->index();
            $t->string('title', 190);
            $t->json('items')->nullable();
            $t->unsignedBigInteger('estimated_total')->default(0);
            $t->string('status', 20)->default('draft')->index();
            $t->date('needed_at')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->index(['site_id', 'status'], 'purchase_requests_site_status_idx');
        });

        $this->create('spare_parts', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('warehouse_id')->nullable()->index();
            $t->unsignedBigInteger('product_id')->nullable()->index();
            $t->string('sku', 120)->nullable()->index();
            $t->string('name', 190);
            $t->string('unit', 40)->default('عدد');
            $t->integer('quantity')->default(0);
            $t->integer('min_quantity')->default(0);
            $t->unsignedBigInteger('cost_price')->nullable();
            $t->unsignedBigInteger('sale_price')->nullable();
            $t->string('location', 120)->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->unique(['site_id', 'sku'], 'spare_parts_site_sku_unique');
            $t->index(['warehouse_id', 'is_active'], 'spare_parts_warehouse_idx');
        });
    }

    public function down(): void
    {
        foreach (['spare_parts', 'purchase_requests', 'suppliers', 'warehouses',
                  'kitchen_tickets', 'assignment_submissions', 'assignments',
                  'learning_paths', 'medical_records', 'clinic_appointments',
                  'doctors', 'property_viewing_requests', 'properties'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function create(string $table, callable $callback): void
    {
        if (!Schema::hasTable($table)) Schema::create($table, $callback);
    }
    private function addColumns(string $table, callable $callback): void
    {
        if (Schema::hasTable($table)) Schema::table($table, $callback);
    }
    private function dropColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) return;
        $existing = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
        if ($existing) {
            try { Schema::table($table, fn (Blueprint $t) => $t->dropColumn($existing)); } catch (Throwable) {}
        }
    }
};
