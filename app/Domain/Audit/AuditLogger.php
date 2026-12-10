<?php

namespace App\Domain\Audit;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Journal d'audit append-only chaîné par SHA-256 (section 08).
 * Chaque événement inclut le hash du précédent : une modification
 * directe en base casse la chaîne et est détectée par verify().
 */
class AuditLogger
{
    public function record(
        string $action,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        string $outcome = 'success',
        ?string $reason = null,
        ?User $user = null,
    ): AuditEvent {
        $user ??= Auth::user();
        $request = app()->bound('request') ? request() : null;

        return DB::transaction(function () use ($action, $subject, $before, $after, $outcome, $reason, $user, $request) {
            $prev = AuditEvent::query()->orderByDesc('id')->lockForUpdate()->first();

            $event = new AuditEvent([
                'occurred_at' => now('UTC'),
                'user_id' => $user?->id,
                'roles' => $user ? implode(',', $user->roleCodes()) : null,
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'outcome' => $outcome,
                'reason' => $reason,
                'before' => $before,
                'after' => $after,
                'request_id' => $request?->headers->get('X-Request-Id') ?? ($request ? $request->attributes->get('request_id') : null),
                'session_id' => $request && $request->hasSession() ? substr(hash('sha256', $request->session()->getId()), 0, 32) : null,
                'ip' => $request?->ip(),
                'prev_hash' => $prev?->hash,
            ]);
            $event->hash = self::computeHash($event);
            $event->save();

            return $event;
        });
    }

    /** Enregistre un refus (tentatives refusées journalisées). */
    public function denied(string $action, ?Model $subject, string $reason, ?User $user = null): AuditEvent
    {
        return $this->record($action, $subject, outcome: 'denied', reason: $reason, user: $user);
    }

    public static function computeHash(AuditEvent $e): string
    {
        $payload = json_encode([
            $e->prev_hash,
            $e->occurred_at?->format('Y-m-d\TH:i:s.uP'),
            $e->user_id,
            $e->action,
            $e->subject_type,
            $e->subject_id,
            $e->outcome,
            $e->reason,
            $e->before,
            $e->after,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $payload);
    }

    /**
     * Vérifie l'intégrité de la chaîne. Retourne l'id du premier
     * événement incohérent, ou null si la chaîne est intacte.
     */
    public function verify(): ?int
    {
        $prevHash = null;
        foreach (AuditEvent::query()->orderBy('id')->lazy(500) as $event) {
            if ($event->prev_hash !== $prevHash || self::computeHash($event) !== $event->hash) {
                return $event->id;
            }
            $prevHash = $event->hash;
        }

        return null;
    }
}
