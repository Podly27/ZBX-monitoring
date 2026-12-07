<?php
namespace Modules\WindRose\Includes;

class WindRoseData {
    public static function boundaries(string $text): array {
        $parts = explode(',', $text);
        if (count($parts) < 1 || count($parts) > 7) {
            throw new \InvalidArgumentException('Use between 1 and 7 speed boundaries.');
        }
        $result = [];
        $last = 0;
        foreach ($parts as $part) {
            $part = trim($part);
            if (!is_numeric($part) || !is_finite((float)$part) || (float)$part <= $last || (float)$part > 1000) {
                throw new \InvalidArgumentException('Speed boundaries must be increasing positive numbers up to 1000 m/s.');
            }
            $last = (float)$part;
            $result[] = $last;
        }
        return $result;
    }

    private static function time(array $row): float {
        return (float)$row['clock'] + ((float)($row['ns'] ?? 0)) / 1e9;
    }

    public static function aggregate(array $speeds, array $directions, array $boundaries, int $sectors,
            float $factor, float $calm_threshold, int $tolerance): array {
        $valid_directions = [];
        foreach ($directions as $row) {
            if (is_numeric($row['value']) && is_finite((float)$row['value']) && (float)$row['value'] >= 0 && (float)$row['value'] <= 360) {
                $valid_directions[] = ['time'=>self::time($row), 'value'=>fmod((float)$row['value'], 360)];
            }
        }
        usort($valid_directions, static fn($a,$b) => $a['time'] <=> $b['time']);
        usort($speeds, static fn($a,$b) => self::time($a) <=> self::time($b));
        $counts = array_fill(0, $sectors, array_fill(0, count($boundaries)+1, 0));
        $matched = 0; $calm = 0; $unmatched = 0; $invalid = 0; $j = 0;
        $n = count($valid_directions);
        $samples = [];
        foreach ($speeds as $row) {
            if (!is_numeric($row['value']) || !is_finite((float)$row['value']) || (float)$row['value'] < 0) { $invalid++; continue; }
            $speed = (float)$row['value'] * $factor;
            if ($speed <= $calm_threshold) { $calm++; continue; }
            $time = self::time($row);
            while ($j + 1 < $n && $valid_directions[$j+1]['time'] <= $time) { $j++; }
            $best = $n ? $valid_directions[$j] : null;
            if ($j+1 < $n && abs($valid_directions[$j+1]['time']-$time) < abs($best['time']-$time)) { $best=$valid_directions[$j+1]; }
            if ($best === null || abs($best['time']-$time) > $tolerance) { $unmatched++; continue; }
            $sector = ((int)floor(($best['value'] + 180/$sectors) / (360/$sectors))) % $sectors;
            $band = 0;
            while ($band < count($boundaries) && $speed >= $boundaries[$band]) { $band++; }
            $counts[$sector][$band]++; $matched++;
            $samples[] = ['sector'=>$sector,'speed'=>$speed,'time'=>$time,'band'=>$band];
            if (count($samples) > 512) $samples = array_slice($samples, -256);
        }
        return ['samples'=>array_slice($samples, -256), 'counts'=>$counts, 'matched'=>$matched, 'calm'=>$calm, 'unmatched'=>$unmatched, 'invalid'=>$invalid, 'total'=>$matched+$calm];
    }
}
