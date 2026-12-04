<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('email');
            }
        });

        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'created_by')) {
                $table->string('created_by', 120)->default('Admin')->after('description');
            }
            if (! Schema::hasColumn('roles', 'status')) {
                $table->string('status', 20)->default('active')->after('permissions');
            }
        });

        $defaults = [
            [
                'key' => 'recommended_psi',
                'value' => '95',
                'group' => 'thresholds',
                'label' => 'Recommended PSI',
                'description' => 'Target operating tyre pressure used as benchmark across inspections and reports.',
            ],
            [
                'key' => 'company_tagline',
                'value' => 'Solutions For Extra Miles',
                'group' => 'general',
                'label' => 'Company Tagline',
                'description' => 'Subtitle shown under the logo on Vehicle Inspection Reports.',
            ],
            [
                'key' => 'company_phone',
                'value' => '+91 98421 00100',
                'group' => 'general',
                'label' => 'Company Phone',
                'description' => 'Contact number displayed on printable reports.',
            ],
            [
                'key' => 'company_email',
                'value' => 'support@ats-tyres.in',
                'group' => 'general',
                'label' => 'Company Email',
                'description' => 'Support email displayed on printable reports.',
            ],
            [
                'key' => 'company_address',
                'value' => 'Madurai & Chennai Operations Hub, Tamil Nadu',
                'group' => 'general',
                'label' => 'Company Address',
                'description' => 'Headquarters / hub address displayed on Vehicle Inspection Report header.',
            ],
        ];

        foreach ($defaults as $setting) {
            DB::table('system_settings')->updateOrInsert(
                ['key' => $setting['key']],
                array_merge($setting, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropColumn('phone');
            }
        });

        Schema::table('roles', function (Blueprint $table) {
            $cols = array_filter(['created_by', 'status'], fn (string $c) => Schema::hasColumn('roles', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
