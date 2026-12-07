<?php
$zabbix_ui = getenv('ZABBIX_UI_DIR') ?: '/usr/share/zabbix/ui';
require $zabbix_ui.'/include/defines.inc.php';
$map = [];
foreach ([$zabbix_ui.'/include/classes', dirname(__DIR__)] as $root) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $s = file_get_contents($file->getPathname());
            preg_match('/^namespace\s+([^;]+);/m', $s, $ns);
            if (preg_match('/^(?:(?:abstract|final)\s+)?(?:class|trait|interface)\s+(\w+)/m', $s, $class)) {
                $map[($ns ? $ns[1].'\\' : '').$class[1]] = $file->getPathname();
            }
        }
    }
}
spl_autoload_register(static function($class) use ($map) { if (isset($map[$class])) require $map[$class]; });
use Modules\TemperatureGraph\Includes\TemperatureSvgGraph;
use Modules\TemperatureGraph\Includes\TemperatureMetricsLine;
use Modules\TemperatureGraph\Includes\TemperatureMetricsPoint;
use Modules\TemperatureGraph\Includes\TemperatureMetricsBar;
$ref = new ReflectionClass(TemperatureSvgGraph::class);
$graph = $ref->newInstanceWithoutConstructor();
(new ReflectionMethod(CSvg::class, "__construct"))->invoke($graph);
foreach (['canvas_y'=>10, 'canvas_height'=>600, 'left_y_min'=>-20, 'left_y_max'=>40, 'right_y_min'=>-40, 'right_y_max'=>80] as $name=>$value) {
    $ref->getProperty($name)->setValue($graph, $value);
}
$graph->setTemperatureScale([[-10,'#1565FF'], [15,'#20AD50'], [35,'#EF3038']]);
$paint = $ref->getMethod('temperaturePaint');
$left = $paint->invoke($graph, ['options'=>['axisy'=>GRAPH_YAXIS_SIDE_LEFT]]);
$right = $paint->invoke($graph, ['options'=>['axisy'=>GRAPH_YAXIS_SIDE_RIGHT]]);
assert($left !== $right);
assert($left === $paint->invoke($graph, ['options'=>['axisy'=>GRAPH_YAXIS_SIDE_LEFT]]));
$items = (new ReflectionClass(CObject::class))->getProperty('items')->getValue($graph);
assert(count($items) === 2);
$dom = new DOMDocument();
$dom->loadXML('<svg xmlns="http://www.w3.org/2000/svg">'.implode('', $items).'</svg>');
$gradients = $dom->getElementsByTagName('linearGradient');
assert($gradients->length === 2);
$g = $gradients->item(0);
assert((float)$g->getAttribute('y1') === 510.0);
assert((float)$g->getAttribute('y2') === 60.0);
assert($g->getAttribute('gradientUnits') === 'userSpaceOnUse');
$stops = $g->getElementsByTagName('stop');
assert($stops->length === 3);
assert(abs((float)$stops->item(1)->getAttribute('offset') - 25/45) < 1e-12);
assert($stops->item(0)->getAttribute('stop-color') === '#1565FF');
assert($stops->item(1)->getAttribute('stop-color') === '#20AD50');
assert($stops->item(2)->getAttribute('stop-color') === '#EF3038');
$g = $gradients->item(1);
assert((float)$g->getAttribute('y1') === 460.0);
assert((float)$g->getAttribute('y2') === 235.0);
$metric = ['itemid'=>'123', 'itemids'=>['123'], 'data_set'=>0, 'name'=>'Temperature', 'units'=>'°C', 'options'=>['color'=>'#FF0000', 'type'=>SVG_GRAPH_TYPE_LINE, 'fill'=>5, 'approximation'=>APPROXIMATION_AVG]];
foreach ([TemperatureMetricsLine::class, TemperatureMetricsPoint::class, TemperatureMetricsBar::class] as $class) {
    $renderer = (new $class([], $metric))->setTemperaturePaint($left);
    $styles = $renderer->makeStyles();
    assert(str_contains(json_encode($styles), 'url(#temperature_left_'));
    assert(!str_contains(json_encode($styles), '#FF0000'));
}
echo "PASS: temperature stops, value-to-Y mapping for both axes, per-axis gradient reuse and line/point/bar paint styles.\n";

// Explicit solid colors must stay solid for every rendering primitive, even alongside a gradient.
foreach (['#FFFFFF', '#C132FF'] as $solid) {
    $fixed = $paint->invoke($graph, ['options'=>['axisy'=>GRAPH_YAXIS_SIDE_LEFT,
        'temperature_use_scale'=>false, 'color'=>$solid]]);
    if ($fixed !== $solid) throw new Exception('Explicit dataset color was replaced by a gradient');
    foreach ([TemperatureMetricsLine::class, TemperatureMetricsPoint::class, TemperatureMetricsBar::class] as $class) {
        $renderer = (new $class([], $metric))->setTemperaturePaint($fixed);
        $styles = json_encode($renderer->makeStyles());
        if (!str_contains($styles, $solid) || str_contains($styles, 'url(#')) throw new Exception('Solid primitive styles failed');
    }
}
if ($left !== $paint->invoke($graph, ['options'=>['axisy'=>GRAPH_YAXIS_SIDE_LEFT,'temperature_use_scale'=>true]])) {
    throw new Exception('Solid dataset changed the neighboring gradient');
}
echo "PASS: solid white/purple line, point and bar colors coexist with the temperature gradient.\n";
