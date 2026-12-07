<?php
namespace Modules\DeltaSolScheme\Includes;
final class Systems {
 public const NAMES=[
  1=>'Standardní solární systém',2=>'Přenos tepla do druhého zásobníku',
  3=>'Solární systém s dohřevem',4=>'Vrstvený zásobník s ventilem',
  5=>'Dva zásobníky s ventilem',6=>'Dva zásobníky se dvěma čerpadly',
  7=>'Dvě kolektorová pole',8=>'Dohřev kotlem na pevná paliva',9=>'Předehřev zpátečky kotle'
 ];
 public static function sensors(int $mode): array {
  $s=[1=>'Kolektor',2=>'Zásobník dole',3=>'Zásobník nahoře',4=>'Volitelné čidlo / TRF'];
  if ($mode===2) $s=[1=>'Kolektor',2=>'Zásobník 1 dole',3=>'Zásobník 1 nahoře',4=>'Zásobník 2'];
  if (in_array($mode,[5,6],true)) $s=[1=>'Kolektor',2=>'Zásobník 1',3=>'Zásobník 2',4=>'Volitelné čidlo / TRF'];
  if ($mode===7) $s=[1=>'Kolektor 1',2=>'Zásobník',3=>'Kolektor 2',4=>'Pomocné čidlo'];
  if ($mode===8) $s[4]='Kotel na pevná paliva';
  if ($mode===9) $s[4]='Zpátečka topného okruhu';
  return $s;
 }
 public static function valve(int $mode): bool {return in_array($mode,[4,5,9],true);}
 public static function relayLabels(int $mode): array {
  return [1=>$mode===7?'Čerpadlo kolektoru 1':'Solární čerpadlo',2=>[
   1=>'Nepoužito ve schématu',2=>'Čerpadlo přenosu tepla',3=>'Dohřev',4=>'Třícestný ventil',
   5=>'Třícestný ventil',6=>'Čerpadlo zásobníku 2',7=>'Čerpadlo kolektoru 2',
   8=>'Čerpadlo kotle',9=>'Třícestný ventil'][$mode]];
 }
 public static function number(array $m,string $key): ?float {
  $v=$m[$key]??null;return is_numeric($v)&&is_finite((float)$v)?(float)$v:null;
 }
 public static function packet(string $json,int $clock,int $now,int $limit): array {
  $p=json_decode($json,true);$m=is_array($p)?($p['metrics']??null):null;
  $ts=is_array($p)&&is_string($p['ts']??null)?strtotime($p['ts']):false;
  if (!is_array($m)||$ts===false) return ['metrics'=>[],'stamp'=>null,'fresh'=>false,'reported'=>null];
  $reported=self::number($m,'system');
  return ['metrics'=>$m,'stamp'=>$ts,'fresh'=>$clock<=$now+5&&$now-$clock<=$limit&&$ts<=$now+5&&$now-$ts<=$limit,
   'reported'=>$reported!==null&&$reported==floor($reported)&&isset(self::NAMES[(int)$reported])?(int)$reported:null];
 }
 public static function active(array $m,int $relay,int $mode,bool $fresh): ?bool {
  if (!$fresh) return null;
  // Valves and auxiliary heat are relay outputs; percentage speed is not a valve position.
  if ($relay===2&&(self::valve($mode)||$mode===3)) {
   $mask=self::number($m,'relais_mask');return $mask!==null?(((int)$mask & 2)!==0):null;
  }
  $speed=self::number($m,'pump_speed_'.$relay);
  return $speed!==null&&$speed>=0&&$speed<=100?$speed>0:null;
 }
}
