<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 40)->nullable();
        });
        $users = DB::table('users')->join('roles', 'users.role_id', '=', 'roles.id')
            ->select('users.id', 'roles.nombre')->get();
        foreach ($users as $user) {
            DB::table('users')->where('id', $user->id)->update(['role' => $user->nombre]);
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 40)->default('vendedor')->nullable(false)->change();
        });
    }
};
