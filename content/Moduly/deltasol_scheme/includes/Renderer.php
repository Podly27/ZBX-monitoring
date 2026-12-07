<?php
namespace Modules\DeltaSolScheme\Includes;
final class Renderer {
 private static function esc($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
 private static function text($x,$y,$text,$class='label',$anchor='start'): string {
  return '<text x="'.$x.'" y="'.$y.'" class="'.$class.'" text-anchor="'.$anchor.'">'.self::esc($text).'</text>';
 }
 private static function path(string $d,string $class): string {return '<path d="'.$d.'" class="'.$class.'"/>';}
 private static function pipe(string $d,string $color,?bool $active): string {
  return self::path($d,'pipe '.($active===true?'on':($active===false?'off':'unknown')).' '.$color);
 }
 private static function tank(int $x,string $name): string {
  $s='<rect x="'.$x.'" y="195" width="130" height="240" rx="38" class="tank"/>';
  $s.=self::path('M'.($x+12).' 315 H'.($x+118).' M'.($x+12).' 265 H'.($x+118),'tank-layer');
  $s.=self::text($x+65,468,$name,'equipment','middle');return $s;
 }
 private static function collector(int $x,string $name): string {
  $s='<path d="M'.$x.' 115 l95 -55 68 70 -95 55 Z" class="collector"/>';
  for($i=1;$i<5;$i++)$s.=self::path('M'.($x+$i*19).' '.(115-$i*11).' l68 70','collector-line');
  return $s.self::text($x+80,35,$name,'equipment','middle');
 }
 private static function source(int $x,string $name,bool $fire): string {
  $s='<rect x="'.$x.'" y="228" width="120" height="170" rx="12" class="boiler"/>';
  $s.=self::path('M'.($x+18).' 250 H'.($x+102).' M'.($x+18).' 265 H'.($x+102),'collector-line');
  if($fire)$s.='<path d="M'.($x+60).' 285 c-30 30 -38 45 -19 60 c30 25 60 -12 30 -33 c5 25 -29 28 -11 -27 Z" class="flame"/>';
  else $s.=self::text($x+60,330,'+','heat','middle');
  return $s.self::text($x+60,468,$name,'equipment','middle');
 }
 private static function sensor(int $x,int $y,int $n,array $m,bool $fresh,string $align='start'): string {
  $v=Systems::number($m,'temperature_sensor_'.$n);
  $valid=$v!==null&&$v>=-100&&$v<=300;
  $label='S'.$n.' · '.($valid?number_format($v,1,',','').' °C':'—');
  $dx=$align==='end'?-12:12;
  return '<circle cx="'.$x.'" cy="'.$y.'" r="5" class="sensor-dot"/>'.self::text($x+$dx,$n===2?$y+20:$y-10,$label,'sensor'.($fresh?'':' historical'),$align);
 }
 private static function relay(int $x,int $y,int $r,int $mode,array $m,bool $fresh): string {
  $on=Systems::active($m,$r,$mode,$fresh);$valve=$r===2&&Systems::valve($mode);
  $class='actuator '.($on===true?'running':($on===false?'stopped':'uncertain'));
  $s='<g class="'.$class.'"><circle cx="'.$x.'" cy="'.$y.'" r="21"/>';
  $s.=$valve?'<path d="M'.($x-12).' '.($y-10).' l24 20 v-20 l-24 20 Z"/>':'<path d="M'.($x-9).' '.($y+10).' l18 -10 -18 -10 Z"/>';
  $s.='</g>';
  $v=Systems::number($m,'pump_speed_'.$r);
  $label='R'.$r.' · ';
  if($on===null)$label.='neověřeno';
  elseif($valve)$label.=$on?'sepnuto':'rozepnuto';
  elseif($mode===3&&$r===2)$label.=$on?'zapnuto':'vypnuto';
  else $label.=number_format($v??0,0,',','').' %';
  return $s.($r===1?self::text($x-32,$y+5,$label,'relay-value','end'):self::text($x,$y+42,$label,'relay-value','middle'));
 }
 public static function svg(int $mode,array $packet): string {
  $m=$packet['metrics'];$fresh=$packet['fresh'];$r1=Systems::active($m,1,$mode,$fresh);$r2=Systems::active($m,2,$mode,$fresh);
  $s='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1100 530" role="img" aria-label="'.self::esc('Arr'.$mode.' · '.Systems::NAMES[$mode]).'">';
  $s.='<title>'.self::esc('Arr'.$mode.' · '.Systems::NAMES[$mode]).'</title>';
  $s.=self::collector(85,$mode===7?'Kolektor 1':'Solární kolektor').self::tank(480,in_array($mode,[2,5,6],true)?'Zásobník 1':'Akumulační zásobník');
  // Primary solar circuit, lower tank heat exchanger.
  $s.=self::pipe('M248 130 H300 V370 H580 L510 387 580 404 H145 V185','hot',$r1);
  $s.=self::pipe('M580 404 H145 V185','cold',$r1);
  $s.=self::relay(145,310,1,$mode,$m,$fresh).self::sensor(248,130,1,$m,$fresh);
  $s.=self::sensor(610,377,2,$m,$fresh);
  if(!in_array($mode,[5,6,7],true))$s.=self::sensor(610,245,3,$m,$fresh);
  if($mode===1){
   $s.=self::text(840,278,'Jeden solární okruh','equipment','middle');
   $s.=self::text(840,308,'R2 se v Arr1 nepoužívá','label','middle');
  }
  elseif(in_array($mode,[2,5,6],true)){
   $s.=self::tank(875,'Zásobník 2');
   if($mode===2){
    $s.=self::pipe('M610 270 H975 L905 290 975 310 H610','hot',$r2);
    $s.=self::pipe('M975 310 H610','cold',$r2);
    $s.=self::relay(755,270,2,$mode,$m,$fresh).self::sensor(1005,377,4,$m,$fresh);
   }
   else {
    $s.=self::pipe('M300 185 H820 V370 H975 L905 387 975 404 H145','hot',$mode===6?$r2:$r1);
    $s.=self::pipe('M975 404 V430 H205 V185 H145','cold',$mode===6?$r2:$r1);
    $s.=self::relay($mode===5?300:205,$mode===5?185:310,2,$mode,$m,$fresh);
    $s.=self::sensor(1005,377,3,$m,$fresh);
   }
  }
  elseif($mode===4){
   $s.=self::pipe('M300 270 H580 L510 287 580 304 H345 V404','hot',$r1);
   $s.=self::pipe('M580 304 H345 V404','cold',$r1);
   $s.=self::relay(300,270,2,$mode,$m,$fresh);
   $s.=self::text(845,280,'Nabíjení dvou vrstev','equipment','middle');
   $s.=self::text(845,310,'R2 přepíná větev výměníku','label','middle');
  }
  elseif($mode===7){
   $s.=self::collector(845,'Kolektor 2');
   $s.=self::pipe('M1008 130 H1030 V370 H580','hot',$r2);
   $s.=self::pipe('M580 404 H865 V185','cold',$r2);
   $s.=self::relay(865,310,2,$mode,$m,$fresh).self::sensor(1008,130,3,$m,$fresh,'end');
  }
  elseif(in_array($mode,[3,8],true)){
   $s.=self::source(875,$mode===8?'Kotel na pevná paliva':'Pomocný dohřev',$mode===8);
   $s.=self::pipe('M875 275 H510 L580 292 510 309 H875','hot',$r2);
   $s.=self::pipe('M510 309 H875','cold',$r2);
   $s.=self::relay(755,309,2,$mode,$m,$fresh);
   if($mode===8)$s.=self::sensor(995,230,4,$m,$fresh,'end');
  }
  elseif($mode===9){
   $s.=self::source(875,'Kotel + topný okruh',false);
   $s.=self::pipe('M875 250 H765 V140 H1025 V360 H995','hot',null);
   $s.=self::pipe('M1025 360 V425 H660 V295 H610 M660 425 V350 H875','cold',null);
   $s.=self::relay(1025,360,2,$mode,$m,$fresh).self::sensor(1025,200,4,$m,$fresh,'end');
   $s.=self::text(895,119,'Topný okruh','label','middle');
  }
  $s.=self::text(55,510,'S = teplotní čidlo     R = výstup regulátoru     Červená / modrá = větve okruhu','legend');
  $s.=self::text(1045,510,'Arr'.$mode,'arr','end');
  return $s.'</svg>';
 }
}
