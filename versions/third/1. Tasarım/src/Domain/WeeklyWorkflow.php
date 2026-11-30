<?php
declare(strict_types=1);

namespace STS\Domain;

final class WeeklyWorkflow
{
    public static function transition(string $state, string $action): string
    {
        if (!in_array($action, ['submit', 'approve', 'correction'], true)) {
            throw new Problem('Geçersiz haftalık rapor işlemi.');
        }
        $next = match ([$state, $action]) {
            ['draft', 'submit'], ['correction_requested', 'submit'] => 'submitted',
            ['submitted', 'approve'] => 'approved',
            ['submitted', 'correction'] => 'correction_requested',
            default => null,
        };
        if ($next === null) {
            throw new Problem('Raporun mevcut durumu bu işleme izin vermiyor.', 409);
        }
        return $next;
    }

    public static function editable(string $state): bool
    {
        return in_array($state, ['draft', 'correction_requested'], true);
    }
}
