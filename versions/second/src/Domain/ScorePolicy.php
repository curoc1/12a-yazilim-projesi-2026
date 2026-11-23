<?php
declare(strict_types=1);

namespace STS\Domain;

final class ScorePolicy
{
    public static function illustrative(float $workplace, float $school, float $workplaceWeight, float $schoolWeight): float
    {
        Validate::score($workplace);
        Validate::score($school);
        if (!is_finite($workplaceWeight) || !is_finite($schoolWeight)
            || $workplaceWeight < 0 || $schoolWeight < 0
            || abs($workplaceWeight + $schoolWeight - 1.0) > 0.000001) {
            throw new Problem('Örnek puan ağırlıkları pozitif olmalı ve toplamı 1 olmalıdır.');
        }
        return round($workplace * $workplaceWeight + $school * $schoolWeight, 2);
    }

    /** Transparent record-based signals, never a prediction or an official threshold. */
    public static function indicators(array $attendance, array $evaluations): array
    {
        $result = ['days_present' => 0, 'days_absent' => 0, 'days_excused' => 0, 'days_late' => 0];
        foreach ($attendance as $row) {
            $key = 'days_' . $row['status'];
            if (empty($row['archived_at']) && array_key_exists($key, $result)) {
                ++$result[$key];
            }
        }
        $signals = [];
        if ($result['days_absent'] > 0) {
            $signals[] = $result['days_absent'] . ' gün devamsızlık kaydı';
        }
        foreach ($evaluations as $row) {
            if (in_array($row['kind'], ['workplace', 'teacher'], true) && (float) $row['score'] < 50) {
                $signals[] = ($row['kind'] === 'teacher' ? 'Öğretmen' : 'İşletme') . ' puanı 50 altında';
            }
        }
        $result['risk_signal'] = $signals === [] ? 'Kayıtlı uyarı yok' : implode('; ', $signals);
        $result['requires_human_review'] = $signals !== [];
        return $result;
    }
}
