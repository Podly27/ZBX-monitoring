<?php
use Modules\DeltaSolScheme\Includes\{Systems,Renderer};
$view=new CWidgetView($data);
if ($data['error']!==null) $view->addItem((new CTableInfo())->setNoDataMessage($data['error']));
else {
 $p=$data['packet'];$m=$p['metrics'];$mode=$data['mode'];$fresh=$p['fresh'];
 $mask=Systems::number($m,'error_mask');$warning=!$fresh||$mask===null||$mask!=0;
 $status=!$fresh?'Historická / chybějící data':($mask===null?'Stav chyb není známý':($mask!=0?'Chyba regulátoru · maska '.(int)$mask:'Aktuální měření'));
 $head=(new CDiv([(new CSpan('Arr'.$mode))->addClass('ds-mode'),(new CDiv([new CTag('strong',true,Systems::NAMES[$mode]),new CDiv($data['host'].' · '.($data['manual']?'Ručně zvolené zapojení':'Režim z regulátoru'))]))->addClass('ds-title'),(new CSpan($status))->addClass('ds-status '.($warning?'ds-warning':'ds-ok'))]))->addClass('ds-header');
 $body=(new CDiv([$head,(new CDiv(new CObject(Renderer::svg($mode,$p))))->addClass('ds-diagram')]))->addClass('ds-widget');
 if($data['manual']&&$p['reported']!==null&&$p['reported']!==$mode)$body->addItem((new CDiv('Pozor: regulátor hlásí Arr'.$p['reported'].'. Vybrané schéma Arr'.$mode.' mění význam čidel v tomto zobrazení.'))->addClass('ds-mismatch'));
 $sensors=(new CDiv())->addClass('ds-sensors');
 foreach(Systems::sensors($mode) as $n=>$label){
  $v=Systems::number($m,'temperature_sensor_'.$n);$valid=$v!==null&&$v>=-100&&$v<=300;
  $sensors->addItem((new CDiv([new CSpan('S'.$n.' · '.$label),new CTag('strong',true,$valid?number_format($v,1,',','').' °C':'—')]))->addClass('ds-sensor'.($fresh?'':' ds-history')));
 }
 $body->addItem($sensors);
 $relays=Systems::relayLabels($mode);$outputs=[];
 foreach($relays as $n=>$label){if($n===2&&$mode===1)continue;$on=Systems::active($m,$n,$mode,$fresh);$outputs[]='R'.$n.' · '.$label.': '.($on===null?'neověřeno':($on?'aktivní':'neaktivní'));}
 $body->addItem((new CDiv(implode('   ·   ',$outputs)))->addClass('ds-outputs'));
 $stamp=$p['stamp']===null?'Bez platného VBus paketu':date('d.m.Y H:i:s',$p['stamp']).' · stáří '.max(0,$data['now']-$p['stamp']).' s';
 $body->addItem((new CDiv($stamp.' · RESOL DeltaSol BS Plus 1.0 · schéma je pouze přehled, nemění nastavení regulátoru.'))->addClass('ds-footer'));
 $body->addItem((new CDiv('Aktivita čerpadel vychází z hlášeného řízení, nikoli z měření průtoku. Sepnutí ventilu neurčuje jeho fyzickou polohu.'))->addClass('ds-footer'));
 $view->addItem($body);
}
$view->show();
