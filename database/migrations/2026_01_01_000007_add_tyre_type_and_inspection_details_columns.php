<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tyres', function (Blueprint $table) {
            $table->string('tyre_type', 20)->default('Original')->after('brand');
        });

        DB::table('tyres')
            ->where('lifecycle_stage', 'retread')
            ->update(['tyre_type' => 'Retread']);

        Schema::table('inspections', function (Blueprint $table) {
            $table->string('status', 20)->default('done')->change();
            $table->string('fleet_name', 150)->nullable()->after('fleet_id');
            $table->string('inspection_time', 20)->nullable()->after('inspection_date');
            $table->string('inspector_name', 120)->nullable()->after('inspector_id');
            $table->string('speed_kmh', 30)->nullable()->after('odometer_km');
            $table->string('location', 120)->nullable()->after('speed_kmh');
            $table->unsignedTinyInteger('overall_score')->nullable()->after('avg_rtd_mm');
            $table->unsignedSmallInteger('recommended_psi')->default(100)->after('overall_score');
            $table->json('work_done')->nullable()->after('notes');
            $table->json('observations_summary')->nullable()->after('work_done');
            $table->json('recommendations_summary')->nullable()->after('observations_summary');
            $table->foreignId('approved_by')->nullable()->after('recommendations_summary')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        Schema::table('inspection_items', function (Blueprint $table) {
            $table->string('brand', 80)->nullable()->after('slot_position');
            $table->string('tyre_type', 20)->nullable()->after('brand');
            $table->string('damage_type', 80)->nullable()->after('issue_type');
            $table->string('image_path', 255)->nullable()->after('damage_type');
            $table->json('observations')->nullable()->after('remarks');
            $table->json('recommendations')->nullable()->after('observations');
            $table->json('work_done')->nullable()->after('recommendations');
        });
    }

    public function down(): void
    {
        Schema::table('inspection_items', function (Blueprint $table) {
            $table->dropColumn([
                'brand',
                'tyre_type',
                'damage_type',
                'image_path',
                'observations',
                'recommendations',
                'work_done',
            ]);
        });

        Schema::table('inspections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'fleet_name',
                'inspection_time',
                'inspector_name',
                'speed_kmh',
                'location',
                'overall_score',
                'recommended_psi',
                'work_done',
                'observations_summary',
                'recommendations_summary',
                'approved_at',
            ]);
        });

        Schema::table('tyres', function (Blueprint $table) {
            $table->dropColumn('tyre_type');
        });
    }
};
