<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('rut', 10)->unique()->after('id');
            $table->string('phone', 30)->after('name');
            $table->string('role', 40)->default('vendedor')->after('phone');
            $table->boolean('is_active')->default(true)->after('role')->index();
            $table->string('email')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['rut']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['rut', 'phone', 'role', 'is_active']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
