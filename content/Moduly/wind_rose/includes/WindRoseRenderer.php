<?php
namespace Modules\WindRose\Includes;

class WindRoseRenderer {
    public const COLORS = ['#3D78B6','#29BE3D','#D7D928','#E56A2E','#BA4160','#853AA0','#3434EF','#61204F'];
    public static function automaticMaximum(array $samples): float {
        $peak = 0.0;
        foreach ($samples as $sample) $peak = max($peak, (float)$sample['speed']);
        // Four readable ticks with headroom, including sub-metre speeds.
        $target = max(0.1, $peak * 1.1) / 4;
        $power = pow(10, floor(log10($target)));
        foreach ([1, 2, 2.5, 5, 10] as $factor) {
            $step = $factor * $power;
            if ($step >= $target) return $step * 4;
        }
        return $target * 4;
    }
    public static function opacity(float $sample_time, int $reference_time, int $half_life_minutes): float {
        $age = max(0, $reference_time - $sample_time);
        return max(0.03, 0.9 * pow(0.5, $age / (max(1,$half_life_minutes) * 60)));
    }
    public static function labels(int $sectors): array {
        return $sectors === 8 ? ['N','NE','E','SE','S','SW','W','NW']
            : ['N','NNE','NE','ENE','E','ESE','SE','SSE','S','SSW','SW','WSW','W','WNW','NW','NNW'];
    }
    private static function point(float $radius, float $angle): string {
        $rad = deg2rad($angle-90);
        return sprintf('%.3F %.3F', 300+$radius*cos($rad), 300+$radius*sin($rad));
    }
    private static function band(float $inner, float $outer, float $start, float $end): string {
        if ($inner <= 0) {
            return 'M 300 300 L '.self::point($outer,$start).' A '.$outer.' '.$outer.' 0 0 1 '.self::point($outer,$end).' Z';
        }
        return 'M '.self::point($inner,$start).' L '.self::point($outer,$start)
            .' A '.$outer.' '.$outer.' 0 0 1 '.self::point($outer,$end)
            .' L '.self::point($inner,$end).' A '.$inner.' '.$inner.' 0 0 0 '.self::point($inner,$start).' Z';
    }
    public static function range(array $boundaries, int $band): string {
        if ($band === count($boundaries)) { return '≥ '.end($boundaries).' m/s'; }
        return ($band ? $boundaries[$band-1] : 0).'–'.$boundaries[$band].' m/s';
    }
    public static function svg(array $rose, array $boundaries, int $mode = 0, float $max_speed = 30,
            int $fade_minutes = 60, ?int $reference_time = null): string {
        $sectors = count($rose['counts']);
        $labels = self::labels($sectors);
        $total = max(1,$rose['total']);
        $largest = max(array_map('array_sum',$rose['counts'])) / $total * 100;
        $step = max(1,ceil($largest/4));
        $maximum = $step*4;
        if ($mode === 1) { $maximum = $max_speed > 0 ? $max_speed : self::automaticMaximum($rose['samples'] ?? []); $step = $maximum/4; }
        $reference_time = $reference_time ?? time();
        $svg = '<svg class="wind-rose-chart" viewBox="0 0 600 600" role="img" aria-label="Wind direction frequency by speed">';
        $svg .= '<title>'.($mode === 1 ? 'Wind speed by direction; older samples fade' : 'Wind rose — frequency by direction, speed in m/s').'</title>';
        for ($i=1;$i<=4;$i++) {
            $radius = $i*59;
            $svg .= '<circle class="wind-rose-grid" cx="300" cy="300" r="'.$radius.'"/>';
        }
        for ($sector=0;$sector<$sectors;$sector++) {
            $angle = $sector*360/$sectors;
            $svg .= '<path class="wind-rose-grid" d="M 300 300 L '.self::point(236,$angle).'"/>';
            [$x,$y] = explode(' ',self::point(267,$angle));
            $svg .= '<text class="wind-rose-compass" x="'.$x.'" y="'.$y.'">'.$labels[$sector].'</text>';
        }
        if ($mode === 1) {
            // Use disjoint rings: repeated samples must not accumulate opacity.
            $by_sector = [];
            foreach ($rose['samples'] ?? [] as $sample) $by_sector[$sample['sector']][] = $sample;
            foreach ($by_sector as $sector => $samples) {
                $edges = [0.0];
                foreach ($samples as $sample) $edges[] = min($maximum, max(0,$sample['speed']));
                $edges = array_values(array_unique($edges, SORT_REGULAR));
                sort($edges, SORT_NUMERIC);
                for ($index=1; $index<count($edges); $index++) {
                    $selected = null;
                    foreach ($samples as $sample) {
                        if ($sample['speed'] >= $edges[$index]
                                && ($selected === null || $sample['time'] >= $selected['time'])) $selected = $sample;
                    }
                    if ($selected === null) continue;
                    $inner = 236*$edges[$index-1]/$maximum;
                    $outer = 236*$edges[$index]/$maximum;
                    $angle = $sector*360/$sectors;
                    $half = 360/$sectors*0.38;
                    $opacity = self::opacity($selected['time'], $reference_time, $fade_minutes);
                    $title = $labels[$sector].' · '.round($selected['speed'],2).' m/s · '.gmdate('Y-m-d H:i:s', (int)$selected['time']).' UTC';
                    $svg .= '<path class="wind-rose-speed-sample" fill="'.self::COLORS[$selected['band']]
                        .'" fill-opacity="'.sprintf('%.4F',$opacity).'" d="'.self::band($inner,$outer,$angle-$half,$angle+$half).'">'
                        .'<title>'.htmlspecialchars($title,ENT_QUOTES,'UTF-8').'</title></path>';
                }
            }
        }
        else {
        foreach ($rose['counts'] as $sector=>$bins) {
            $cumulative = 0;
            foreach ($bins as $bin=>$count) {
                if (!$count) { continue; }
                $inner = 236 * ($cumulative/$total*100)/$maximum;
                $cumulative += $count;
                $outer = 236 * ($cumulative/$total*100)/$maximum;
                $angle = $sector*360/$sectors;
                $half = 360/$sectors*0.38;
                $title = $labels[$sector].' · '.self::range($boundaries,$bin).' · '.round($count/$total*100,2).'% · '.$count.' samples';
                $svg .= '<path fill="'.self::COLORS[$bin].'" d="'.self::band($inner,$outer,$angle-$half,$angle+$half).'">'
                    .'<title>'.htmlspecialchars($title,ENT_QUOTES,'UTF-8').'</title></path>';
            }
        }
        }
        for ($i=1;$i<=4;$i++) {
            $svg .= '<text class="wind-rose-scale" x="306" y="'.(300-$i*59-4).'">'.round($step*$i,2).($mode === 1 ? ' m/s' : '%').'</text>';
        }
        return $svg.'</svg>';
    }
}
