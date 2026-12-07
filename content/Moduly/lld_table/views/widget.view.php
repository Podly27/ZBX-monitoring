<?php
$view=new CWidgetView($data);
if ($data['message'] !== '') $view->addItem(new CDiv($data['message']));
else {
 $labels=[];
 foreach ($data['columns'] as $col) {
  $header=new CColHeader($col['label']);
  if (($col['type']??'item')!=='trigger' && in_array($col['display'],[1,2],true)) $header->setColSpan(2);
  $labels[]=$header;
 }
 if ($data['trigger_mode']) $labels[]=_('Triggers');
 $table=(new CTableInfo())->setHeader(array_merge([_('Discovery identity')],$labels));
 $ranges=[];
 foreach ($data['columns'] as $n=>$col) {
  $values=[];
  foreach ($data['rows'] as $row) if ($row[$n]!==null && (int)$row[$n]['lastclock']!==0 && is_numeric($row[$n]['lastvalue'])) $values[]=(float)$row[$n]['lastvalue'];
  $lo=$col['min']!=='' ? (float)$col['min'] : ($values ? min(0,min($values)) : 0);
  $hi=$col['max']!=='' ? (float)$col['max'] : ($values ? max(0,max($values)) : 1);
  if ($lo >= $hi) { if ($col['min']!=='') $hi=$lo+1; else $lo=$hi-1; }
  $ranges[$n]=[$lo,$hi];
 }
 foreach ($data['rows'] as $id=>$row) {
  $cells=[$id];
  foreach ($row as $n=>$item) {
   $col=$data['columns'][$n];
   if (($col['type']??'item')==='trigger') {
    $trigger=$item['trigger']??null;
    if ($trigger===null) { $cells[]='—'; continue; }
    $priority=max(0,min(5,(int)$trigger['priority'])); $problem=(int)$trigger['value']===1;
    $colors=['97AAB3','7499FF','FFC859','FFA059','E97659','E45959'];
    $severities=[_('Not classified'),_('Information'),_('Warning'),_('Average'),_('High'),_('Disaster')];
    $text=$problem ? _('Problem').' · '.$severities[$priority] : _('OK');
    $badge=(new CSpan($text))->addClass('lld-trigger')->setTitle($trigger['description']);
    if ($problem) $badge->addStyle('background-color:#'.$colors[$priority].';color:#17212a;');
    else $badge->addClass('lld-trigger-ok');
    $cells[]=$badge; continue;
   }
   if ($item===null || (int)$item['lastclock']===0) { $empty=new CCol('—'); if (in_array($col['display'],[1,2],true)) $empty->setColSpan(2); $cells[]=$empty; continue; }
   $raw=$item['lastvalue'];
   $numeric=is_numeric($raw) && (in_array((int)$item['value_type'],[ITEM_VALUE_TYPE_FLOAT,ITEM_VALUE_TYPE_UINT64],true) || $col['aggregate']===4);
   $formatted=$numeric ? number_format((float)$raw,$col['decimals'],'.',' ') : (string)$raw;
   if ($item['units']!=='') $formatted.=' '.$item['units'];
   if (!$numeric) { $cell=new CCol($formatted); if (in_array($col['display'],[1,2],true)) $cell->setColSpan(2); $cells[]=$cell; continue; }
   $color=preg_match('/^[a-fA-F0-9]{6}$/',$col['color']) ? $col['color'] : '4C9BDD';
   foreach ($col['thresholds'] as $threshold) if ((float)$raw >= $threshold['value']) $color=$threshold['color'];
   [$lo,$hi]=$ranges[$n];
   if (in_array($col['display'],[1,2],true)) {
    $base=preg_match('/^[a-fA-F0-9]{6}$/',$col['color']) ? $col['color'] : '97AAB3';
    $gauge=(new CBarGauge())->setValue($raw)->setAttribute('fill','#'.$base)
     ->setAttribute('min',$lo)->setAttribute('max',$hi)->addClass('lld-gauge');
    if ($col['display']===1) $gauge->setAttribute('solid',1);
    foreach ($col['thresholds'] as $threshold) $gauge->addThreshold($threshold['value'],'#'.$threshold['color']);
    $cells[]=new CCol($gauge);
    $cells[]=(new CCol((new CDiv($formatted))->addClass(ZBX_STYLE_NOWRAP)))->addStyle('width: 0;');
   }
   elseif ($col['display']===3) {
    $points=$item['points']??[]; $coords=[];
    if (count($points)>1) {
     $clocks=array_column($points,'clock'); $vals=array_map('floatval',array_column($points,'avg'));
     $x0=min($clocks); $xrange=max(1,max($clocks)-$x0); $y0=min($vals); $yrange=max(0.000000001,max($vals)-$y0);
     foreach ($points as $point) $coords[]=round(100*((int)$point['clock']-$x0)/$xrange,2).','.round(26-24*((float)$point['avg']-$y0)/$yrange,2);
    }
    $svg='<svg class="lld-spark" viewBox="0 0 100 28" preserveAspectRatio="none" aria-hidden="true"><polyline points="'.implode(' ',$coords).'" fill="none" stroke="#'.$color.'" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>';
    $cells[]=(new CDiv([new CObject($svg),new CSpan($formatted)]))->addClass('lld-spark-cell');
   }
   else {
    $cell=new CCol($formatted);
    if ($col['thresholds']) $cell->setAttribute('bgcolor','#'.$color);
    $cells[]=$cell;
   }
  }
  if ($data['trigger_mode']) {
   $badges=[]; $colors=['97AAB3','7499FF','FFC859','FFA059','E97659','E45959'];
   $severities=[_('Not classified'),_('Information'),_('Warning'),_('Average'),_('High'),_('Disaster')];
   foreach ($data['triggers'][$id]??[] as $trigger) {
    $priority=max(0,min(5,(int)$trigger['priority'])); $problem=(int)$trigger['value']===1;
    $label=($problem ? _('Problem') : _('OK')).' · '.$severities[$priority].' · '.$trigger['description'];
    $badge=(new CSpan($label))->addClass('lld-trigger');
    if ($problem) $badge->addStyle('background-color:#'.$colors[$priority].';color:#17212a;');
    else $badge->addClass('lld-trigger-ok');
    $badges[]=$badge;
   }
   $cells[]=$badges ? (new CDiv($badges))->addClass('lld-trigger-list') : '—';
  }
  $inactive=($data['inactive_mode']??0)===0 && isset($data['inactive_rows'][$id]);
  $table->addRow($cells,$inactive ? 'lld-row-inactive' : null);
 }
 $view->addItem($table);
}
$view->show();
