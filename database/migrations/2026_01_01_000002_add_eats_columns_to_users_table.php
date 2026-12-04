<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained('roles')->nullOnDelete();
            $table->foreignId('fleet_id')->nullable()->after('role_id')->constrained('fleets')->nullOnDelete();
            $table->string('branch')->nullable()->after('fleet_id');
            $table->string('avatar_url')->nullable()->after('branch');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('avatar_url');

            $table->index(['role_id', 'fleet_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropConstrainedForeignId('fleet_id');
            $table->dropColumn(['branch', 'avatar_url', 'status']);
        });
    }
};
