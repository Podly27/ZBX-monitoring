<?php
namespace Modules\TemperatureGraph\Includes {
function getUserGraphTheme(){return ['gridcolor'=>'CCD5D9','textcolor'=>'1F2C33','nonworktimecolor'=>'EBEBEB'];}
}
namespace {
$argv[1]='temperature_graph';
require __DIR__.'/../../tests/edit.php';
require $ui.'/include/graphs.inc.php';require $ui.'/include/items.inc.php';
chdir($ui);
class CWebUser { public static $data=['theme'=>'blue-theme']; }

$options=['displaying'=>['show_working_time'=>false,'show_percentile_left'=>false,'percentile_left_value'=>null,'show_percentile_right'=>false,'percentile_right_value'=>null],
 'time_period'=>['time_from'=>1000000000,'time_to'=>1000003600],
 'axes'=>['show_left_y_axis'=>false,'left_y_min'=>-20,'left_y_max'=>40,'left_y_units'=>'°C','left_y_scale'=>0,'left_y_unsigned'=>false,'show_right_y_axis'=>false,'right_y_min'=>-20,'right_y_max'=>40,'right_y_units'=>'°C','right_y_scale'=>0,'right_y_unsigned'=>false,'show_x_axis'=>false]];
$graph=(new Modules\TemperatureGraph\Includes\TemperatureSvgGraph($options))->setTemperatureScale([[-10,'#1565FF'],[15,'#20AD50'],[35,'#EF3038']])->setSize(600,300);
$metric=['itemid'=>'123','itemids'=>['123'],'name'=>'Temp','data_set'=>0,'hosts'=>[['name'=>'Test']],'units'=>'°C','points'=>[1000000000=>['min'=>1,'avg'=>2,'max'=>3],1000003600=>['min'=>5,'avg'=>10,'max'=>15]],'options'=>['axisy'=>0,'approximation'=>APPROXIMATION_AVG,'timeshift'=>0,'missingdatafunc'=>0,'type'=>0,'stacked'=>0,'fill'=>5,'width'=>1,'color'=>'#FF0000','transparency'=>0,'invert_values'=>0]];
$html=(string)$graph->addMetrics([$metric])->addSimpleTriggers([])->addProblems([])->draw();
if (!str_contains($html,'linearGradient') || !str_contains($html,'url(#temperature_left_')) throw new Exception('Missing temperature gradient in full graph');
echo "PASS full graph draw\n";

}
