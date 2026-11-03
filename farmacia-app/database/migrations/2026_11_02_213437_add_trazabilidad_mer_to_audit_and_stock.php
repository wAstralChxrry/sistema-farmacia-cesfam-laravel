<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->string('entidad', 60)->nullable();
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->index(['entidad', 'entidad_id']);
        });
        Schema::table('movimientos_stock', function (Blueprint $table): void {
            $table->string('referencia_tipo', 30)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
        });

        // Only backfill entities explicitly identified by existing event data.
        DB::table('audit_events')->orderBy('id')->chunkById(200, function ($events): void {
            foreach ($events as $event) {
                $details = json_decode($event->details ?? '{}', true);
                $details = is_array($details) ? $details : [];
                $entity = null;
                $entityId = null;
                if (str_starts_with($event->event_key, 'user.') && $event->subject_user_id !== null) {
                    $entity = 'usuarios';
                    $entityId = $event->subject_user_id;
                } elseif (str_starts_with($event->event_key, 'product.') && isset($details['product_id'])) {
                    $entity = 'productos';
                    $entityId = $details['product_id'];
                } elseif (str_starts_with($event->event_key, 'category.') && isset($details['category_id'])) {
                    $entity = 'categorias';
                    $entityId = $details['category_id'];
                } elseif ($event->event_key === 'site.created' && isset($details['site_id'])) {
                    $entity = 'establecimientos';
                    $entityId = $details['site_id'];
                }
                if ($entity !== null && filter_var($entityId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                    DB::table('audit_events')->where('id', $event->id)->update(['entidad' => $entity, 'entidad_id' => $entityId]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_stock', function (Blueprint $table): void {
            $table->dropColumn(['referencia_tipo', 'referencia_id']);
        });
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->dropIndex(['entidad', 'entidad_id']);
            $table->dropColumn(['entidad', 'entidad_id']);
        });
    }
};
