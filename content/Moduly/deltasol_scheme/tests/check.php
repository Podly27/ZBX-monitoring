<?php
require __DIR__.'/../includes/Systems.php';
require __DIR__.'/../includes/Renderer.php';
use Modules\DeltaSolScheme\Includes\{Systems,Renderer};
$checks=0;
function check($condition,$name){global $checks;if(!$condition)throw new Exception($name);$checks++;}
$now=time();$metrics=['system'=>8,'relais_mask'=>3,'pump_speed_1'=>60,'pump_speed_2'=>45,'error_mask'=>0];
for($n=1;$n<=4;$n++)$metrics['temperature_sensor_'.$n]=[1=>62.4,2=>48.5,3=>51.3,4=>69.2][$n];
$json=json_encode(['ts'=>gmdate('c',$now-4),'metrics'=>$metrics]);
$p=Systems::packet($json,$now-2,$now,180);
check($p['fresh']&&$p['reported']===8,'fresh bundle and reported Arr8');
check(!Systems::packet($json,$now-181,$now,180)['fresh'],'stale collection');
check(!Systems::packet(json_encode(['ts'=>gmdate('c',$now-181),'metrics'=>$metrics]),$now,$now,180)['fresh'],'stale source packet');
check(!Systems::packet(json_encode(['ts'=>gmdate('c',$now+60),'metrics'=>$metrics]),$now,$now,180)['fresh'],'future packet');
check(!Systems::packet('invalid',$now,$now,180)['fresh'],'bad JSON');
check(Systems::packet(json_encode(['ts'=>gmdate('c'),'metrics'=>['system'=>99]]),$now,$now,180)['reported']===null,'unknown system');
check(Systems::active($metrics,2,8,true)===true,'pump control');
check(Systems::active($metrics,2,8,false)===null,'stale never active');
$off=$metrics;$off['pump_speed_2']=100;$off['relais_mask']=0;
check(Systems::active($off,2,5,true)===false,'valve uses relay mask not pump speed');
check(Systems::active([],2,4,true)===null,'missing valve relay is unknown');
check(Systems::sensors(7)[3]==='Kolektor 2','Arr7 S3 diagram mapping');
$svgs=[];foreach(Systems::NAMES as $mode=>$name){
 $svg=Renderer::svg($mode,$p);check(strpos($svg,'Arr'.$mode)!==false,'mode '.$mode);$svgs[$mode]=$svg;
}
check(strpos(Renderer::svg(8,['metrics'=>[],'fresh'=>false]),'neověřeno')!==false,'missing data is unknown');
$bad=$p;$bad['metrics']['temperature_sensor_1']='<script>alert(1)</script>';
check(strpos(Renderer::svg(8,$bad),'<script>')===false,'metrics cannot inject markup');
header('Content-Type: application/json');echo json_encode(['checks'=>$checks,'svgs'=>$svgs]);
