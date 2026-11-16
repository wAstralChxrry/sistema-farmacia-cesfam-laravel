<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->index('created_at', 'audit_events_fecha_index');
            $table->index(['event_key', 'created_at'], 'audit_events_tipo_fecha_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->dropIndex('audit_events_fecha_index');
            $table->dropIndex('audit_events_tipo_fecha_index');
        });
    }
};
