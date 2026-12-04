<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->string('task_type', 40)->change();
            $table->string('title')->nullable()->change();
            $table->date('due_date')->nullable()->change();
            $table->string('status', 30)->default('on_track')->change();

            $table->unsignedBigInteger('last_done_km')->default(0)->after('task_type');
            $table->date('last_done_date')->nullable()->after('last_done_km');
            $table->unsignedBigInteger('interval_km')->default(10000)->after('last_done_date');
            $table->dateTime('scheduled_at')->nullable()->after('due_date');
            $table->text('notes')->nullable()->after('status');
        });

        Schema::table('maintenance_histories', function (Blueprint $table) {
            $table->string('summary')->nullable()->change();
            $table->string('technician_name', 120)->nullable()->after('performed_by');
            $table->text('notes')->nullable()->after('summary');
            $table->unsignedBigInteger('next_due_km')->nullable()->after('odometer_km');
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->string('category', 40)->default('rtd_critical')->change();
        });

        DB::table('system_settings')->updateOrInsert(
            ['key' => 'due_soon_km_buffer'],
            [
                'value' => '2000',
                'group' => 'thresholds',
                'label' => 'Maintenance Due Soon Buffer (KM)',
                'description' => 'Remaining KM threshold before due KM at which a maintenance task is marked Due Soon.',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        Schema::table('maintenance_histories', function (Blueprint $table) {
            $table->dropColumn(['technician_name', 'notes', 'next_due_km']);
        });

        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->dropColumn(['last_done_km', 'last_done_date', 'interval_km', 'scheduled_at', 'notes']);
        });
    }
};
