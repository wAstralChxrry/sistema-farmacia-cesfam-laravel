<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Guarda la acción, su responsable y la entidad afectada cuando se conoce.
     *
     * @param  array<string, mixed>  $details
     */
    public function record(string $eventKey, ?User $subject = null, array $details = [], ?User $actor = null, ?string $entity = null, ?int $entityId = null): void
    {
        $request = request();
        $authenticatedUser = Auth::user();
        $agent = $request->userAgent();
        $details['navegador'] = match (true) {
            ! $agent => null,
            str_contains($agent, 'Edg/') => 'Microsoft Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/'), str_contains($agent, 'CriOS/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Otro o desconocido',
        };

        AuditEvent::query()->create([
            'actor_user_id' => $actor?->getKey() ?? ($authenticatedUser instanceof User ? $authenticatedUser->getKey() : null),
            'subject_user_id' => $subject?->getKey(),
            'event_key' => $eventKey,
            'route_name' => $request->route()?->getName(),
            'path' => $request->path(),
            'ip_address' => $request->ip(),
            'details' => $details,
            'entidad' => $entity ?? ($subject !== null ? 'usuarios' : null),
            'entidad_id' => $entityId ?? $subject?->getKey(),
        ]);
    }
}
