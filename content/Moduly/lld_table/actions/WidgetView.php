<?php
namespace Modules\LldTable\Actions;
use API;
use Manager;
use CControllerDashboardWidgetView;
use CControllerResponseData;
class WidgetView extends CControllerDashboardWidgetView {
 protected function doAction(): void {
  $data=['name'=>$this->getInput('name', $this->widget->getDefaultName()), 'user'=>['debug_mode'=>$this->getDebugMode()], 'columns'=>[], 'rows'=>[], 'message'=>'', 'triggers'=>[],'trigger_mode'=>(int)($this->fields_values['triggers']??1),'inactive_mode'=>(int)($this->fields_values['inactive']??0),'inactive_rows'=>[]];
  $hostids=$this->fields_values['hostid'] ?? [];
  if (!$hostids) { $data['message']=_('Select a host.'); }
  else {
   $patterns=[]; $auto=[]; $selected=[]; $source=(int)($this->fields_values['source']??0);
   if ($source===2) {
    $data['trigger_mode']=0;
    try { $selected=$this->selectedColumns($hostids); }
    catch (\RuntimeException $e) { $data['message']=$e->getMessage(); }
   }
   if ((int)($this->fields_values['source']??0)===1) {
    $rule=trim($this->fields_values['rule']??''); $macro=trim($this->fields_values['macro']??'{#MAC}');
    if ($rule==='' || !preg_match('/^\{#[A-Z0-9_.]+\}$/',$macro)) $data['message']=_('Enter the discovery rule key and identity LLD macro.');
    else {
     $rules=API::DiscoveryRule()->get(['hostids'=>$hostids,'output'=>['itemid'],'filter'=>['key_'=>$rule]]);
     if (!$rules) $data['message']=_('Discovery rule was not found or is inaccessible.');
     else {
      $protos=API::ItemPrototype()->get(['discoveryids'=>array_column($rules,'itemid'),'output'=>['itemid','name','key_'],'sortfield'=>'name']);
      foreach ($protos as $proto) {
       if (substr_count($proto['key_'],$macro)!==1 || preg_match('/\{#[A-Z0-9_.]+\}/',str_replace($macro,'',$proto['key_']))) continue;
       $auto[]=['key'=>str_replace($macro,'{#ID}',$proto['key_']), 'label'=>trim(preg_replace('/\{#[A-Z0-9_.]+\}/','', $proto['name']), ' :'), 'id'=>$proto['itemid']];
       if (count($auto)===6) break;
      }
      if (!$auto) $data['message']=_('No compatible item prototypes found for the identity macro.');
     }
    }
   }
   $order=array_values(array_unique(array_filter(array_map('intval',explode(',', $this->fields_values['column_order']??'')), static function($x){return $x>=1 && $x<=6;})));
   foreach (range(1,6) as $n) if (!in_array($n,$order,true)) $order[]=$n;
   foreach ($order as $i) {
    if ($data['message']) break;
    $spec=$source===2 ? ($selected[$i]??null) : ($auto[$i-1]??null);
    $key=$spec!==null ? $spec['key'] : (($source===1 || $source===2) ? '' : trim($this->fields_values['key'.$i] ?? ''));
    if ($key==='') continue;
    if (substr_count($key,'{#ID}')!==1) { $data['message']=_('Each key pattern must contain {#ID} exactly once.'); break; }
    $min=trim($this->fields_values['min'.$i] ?? ''); $max=trim($this->fields_values['max'.$i] ?? '');
    if (($min!=='' && !is_numeric($min)) || ($max!=='' && !is_numeric($max)) || ($min!=='' && $max!=='' && (float)$min >= (float)$max)) { $data['message']=_('Invalid column minimum or maximum.'); break; }
    $thresholds=[]; $raw=trim($this->fields_values['thresholds'.$i] ?? '');
    if ($raw!=='') foreach (explode(',',$raw) as $part) {
     if (!preg_match('/^\s*([+-]?(?:\d+(?:\.\d*)?|\.\d+))\s*:\s*#?([a-fA-F0-9]{6})\s*$/', $part, $m)) { $data['message']=_('Invalid threshold. Use value:HEX, for example -75:E65660,-65:81C784.'); break 2; }
     $thresholds[]=['value'=>(float)$m[1], 'color'=>strtoupper($m[2])];
    }
    usort($thresholds, static function($a,$b){return $a['value'] <=> $b['value'];});
    $patterns[]= '~^'.str_replace(preg_quote('{#ID}','~'), '(.+?)', preg_quote($key,'~')).'$~u';
    $data['columns'][]=['number'=>$i,'prototype'=>$spec['id']??null,'type'=>$spec['type']??'item','trigger_prototype'=>$spec['triggerid']??null,'label'=>trim($this->fields_values['label'.$i] ?? '') ?: ($spec['label']??$key), 'display'=>(int)($this->fields_values['display'.$i]??0), 'aggregate'=>(int)($this->fields_values['aggregate'.$i]??0), 'decimals'=>(int)($this->fields_values['decimals'.$i]??2), 'min'=>$min, 'max'=>$max, 'color'=>$this->fields_values['color'.$i]??'4C9BDD', 'thresholds'=>$thresholds];
   }
   if (!$patterns && !$data['message']) $data['message']=_('Configure at least one key pattern.');
   if (!$data['message']) {
    $modern=version_compare(ZABBIX_VERSION,'8.0.0','>=');
    $itemDiscoveryParameter=$modern ? 'selectDiscoveryData' : 'selectItemDiscovery';
    $itemDiscoveryField=$modern ? 'discoveryData' : 'itemDiscovery';
    $triggerDiscoveryParameter=$modern ? 'selectDiscoveryData' : 'selectTriggerDiscovery';
    $triggerDiscoveryField=$modern ? 'discoveryData' : 'triggerDiscovery';
    $items=API::Item()->get(['hostids'=>$hostids, 'output'=>['itemid','name','key_','lastvalue','lastclock','units','flags','status','value_type'], 'filter'=>['flags'=>4], $itemDiscoveryParameter=>['parent_itemid','status']]);
    foreach ($items as $item) foreach ($patterns as $n=>$pattern) {
     if (($data['columns'][$n]['prototype']===null || ($item[$itemDiscoveryField]['parent_itemid']??null)===$data['columns'][$n]['prototype']) && preg_match($pattern, $item['key_'], $m)) {
      $id=$m[1];
      if (!isset($data['rows'][$id])) $data['rows'][$id]=array_fill(0,count($patterns),null);
      $data['rows'][$id][$n]=$item; if ($source!==2) break;
     }
    }
    // A row is inactive only when every matched item is disabled or lost by LLD.
    foreach ($data['rows'] as $rowid=>$row) {
     $active=false;
     foreach ($row as $item) if ($item!==null && (int)($item['status']??0)===0 && (int)($item[$itemDiscoveryField]['status']??0)===0) { $active=true; break; }
     if (!$active) {
      if ($data['inactive_mode']===1) unset($data['rows'][$rowid]);
      else $data['inactive_rows'][$rowid]=true;
     }
    }
    $from=time()-3600*(int)($this->fields_values['hours']??24); $to=time();
    foreach ($data['columns'] as $n=>$column) {
     $needed=[];
     foreach ($data['rows'] as $row) if ($row[$n]!==null) { $item=$row[$n]; $item['source']='history'; $needed[$item['itemid']]=$item; }
     if (!$needed || $column['type']==='trigger') continue;
     $agg=$column['aggregate'] ? (Manager::History()->getAggregatedValues($needed,$column['aggregate'],$from,$to) ?? []) : [];
     $numeric=array_filter($needed, static function($item){return in_array((int)$item['value_type'], [ITEM_VALUE_TYPE_FLOAT,ITEM_VALUE_TYPE_UINT64], true);});
     $graphs=$column['display']===3 && $numeric ? Manager::History()->getGraphAggregationByWidth($numeric,$from,$to,80) : [];
     foreach ($data['rows'] as &$row) if ($row[$n]!==null) {
      $id=$row[$n]['itemid'];
      if ($column['aggregate']) { $row[$n]['lastclock']=isset($agg[$id]['value']) ? 1 : 0; $row[$n]['lastvalue']=$agg[$id]['value']??''; if ($column['aggregate']===4) $row[$n]['units']=''; }
      if (isset($graphs[$id]['data'])) { $points=$graphs[$id]['data']; usort($points,static function($a,$b){return $a['clock'] <=> $b['clock'];}); $row[$n]['points']=$points; }
     } unset($row);
    }
    if ($source===2) {
     $anchor_rows=[]; $triggerids=[];
     foreach ($data['columns'] as $n=>$col) if ($col['type']==='trigger') {
      $triggerids[$col['trigger_prototype']]=true;
      foreach ($data['rows'] as $rowid=>$row) if ($row[$n]!==null) $anchor_rows[$row[$n]['itemid']][]=[$rowid,$n];
     }
     if ($anchor_rows) {
      $triggers=API::Trigger()->get(['itemids'=>array_keys($anchor_rows),'output'=>['triggerid','description','priority','value','status'], 'selectItems'=>['itemid'],$triggerDiscoveryParameter=>['parent_triggerid'],'filter'=>['status'=>0,'flags'=>4],'expandDescription'=>true]);
      foreach ($triggers as $trigger) {
       $parent=$trigger[$triggerDiscoveryField]['parent_triggerid']??null;
       if (!isset($triggerids[$parent])) continue;
       foreach ($trigger['items'] as $item) foreach ($anchor_rows[$item['itemid']]??[] as $ref) {
        [$rowid,$n]=$ref;
        if ($data['columns'][$n]['trigger_prototype']===$parent) $data['rows'][$rowid][$n]['trigger']=$trigger;
       }
      }
     }
    }
    $sort=(int)($this->fields_values['sort']??0); $index=null;
    foreach ($data['columns'] as $n=>$col) if ($col['number']===$sort) $index=$n;
    $direction=(int)($this->fields_values['direction']??0) ? -1 : 1;
    uksort($data['rows'], function($a,$b) use (&$data,$index,$direction) {
     if ($index!==null) {
      $x=$data['rows'][$a][$index]; $y=$data['rows'][$b][$index];
      if ($data['columns'][$index]['type']==='trigger') {
       $x=isset($x['trigger']) ? ['lastclock'=>1,'lastvalue'=>((int)$x['trigger']['value'] ? (int)$x['trigger']['priority']+1 : 0)] : null;
       $y=isset($y['trigger']) ? ['lastclock'=>1,'lastvalue'=>((int)$y['trigger']['value'] ? (int)$y['trigger']['priority']+1 : 0)] : null;
      }
      $x=($x!==null && (int)$x['lastclock']!==0) ? $x['lastvalue'] : null; $y=($y!==null && (int)$y['lastclock']!==0) ? $y['lastvalue'] : null;
      if ($x===null || $y===null) { if ($x!==$y) return $x===null ? 1 : -1; }
      elseif ($x!==$y) { $c=is_numeric($x)&&is_numeric($y) ? (float)$x<=>(float)$y : strnatcasecmp((string)$x,(string)$y); if ($c) return $direction*$c; }
     }
     return $direction*strnatcasecmp((string)$a,(string)$b);
    });
    $data['rows']=array_slice($data['rows'],0,(int)($this->fields_values['limit'] ?? 100),true);
    if ($data['trigger_mode'] && $source!==2) {
     $item_rows=[];
     foreach ($data['rows'] as $rowid=>$row) foreach ($row as $item) if ($item!==null) $item_rows[$item['itemid']]=$rowid;
     if ($item_rows) {
      $options=['itemids'=>array_keys($item_rows),'output'=>['triggerid','description','priority','value','status'], 'selectItems'=>['itemid'], 'filter'=>['status'=>0], 'expandDescription'=>true];
      if ($data['trigger_mode']===2) $options['filter']['value']=1;
      foreach (API::Trigger()->get($options) as $trigger) {
       $associated=[]; foreach ($trigger['items'] as $item) if (isset($item_rows[$item['itemid']])) $associated[$item_rows[$item['itemid']]]=true;
       foreach ($associated as $rowid=>$_) $data['triggers'][$rowid][]=$trigger;
      }
     }
    }
   }
  }
  $this->setResponse(new CControllerResponseData($data));
 }
 private function selectedColumns(array $hostids): array {
  $templateid=trim($this->fields_values['selected_template']??'');
  if (!preg_match('/^[0-9]+$/',$templateid) || !API::Template()->get(['templateids'=>[$templateid],'output'=>['templateid']])) throw new \RuntimeException(_('Select an accessible template.'));
  $selected=[];
  foreach (range(1,6) as $i) {
   $value=trim($this->fields_values['selection'.$i]??'');
   if ($value==='') continue;
   if (!preg_match('/^(item|trigger):([0-9]+)$/',$value,$m)) throw new \RuntimeException(_('Invalid column prototype.'));
   $selected[$i]=['kind'=>$m[1],'id'=>$m[2]];
  }
  if (!$selected) throw new \RuntimeException(_('Select at least one item or trigger prototype.'));
  $templateItems=API::ItemPrototype()->get(['hostids'=>[$templateid],'output'=>['itemid','name','key_'],'selectDiscoveryRule'=>['itemid','key_'],'preservekeys'=>true]);
  $templateTriggers=API::TriggerPrototype()->get(['hostids'=>[$templateid],'output'=>['triggerid','description'],'selectItems'=>['itemid','name','key_'],'selectDiscoveryRule'=>['itemid','key_'],'preservekeys'=>true]);
  $hostItems=API::ItemPrototype()->get(['hostids'=>$hostids,'output'=>['itemid','name','key_','templateid'],'selectDiscoveryRule'=>['itemid','key_']]);
  $hostTriggers=API::TriggerPrototype()->get(['hostids'=>$hostids,'output'=>['triggerid','description','templateid'],'selectItems'=>['itemid','name','key_'],'selectDiscoveryRule'=>['itemid','key_']]);
  $result=[]; $rule=null; $macro=null;
  foreach ($selected as $i=>$sel) {
   $isTrigger=$sel['kind']==='trigger';
   $source=$isTrigger ? ($templateTriggers[$sel['id']]??null) : ($templateItems[$sel['id']]??null);
   if (!$source) throw new \RuntimeException(_('A selected prototype is inaccessible or does not belong to the template.'));
   $ruleid=$source['discoveryRule']['itemid']??null;
   if (!$ruleid || ($rule!==null && $rule!==$ruleid)) throw new \RuntimeException(_('Select prototypes from the same discovery rule.'));
   $rule=$ruleid; $hostSource=null;
   foreach ($isTrigger ? $hostTriggers : $hostItems as $candidate) {
    if ($this->isDescendant($candidate,$sel['id'],$isTrigger)) { $hostSource=$candidate; break; }
   }
   if (!$hostSource) throw new \RuntimeException(_('The selected host does not have the selected template prototype.'));
   $anchor=$isTrigger ? null : $hostSource;
   if ($isTrigger) foreach ($hostSource['items'] as $item) {
    foreach ($hostItems as $hostItem) if ($hostItem['itemid']===$item['itemid']) { $anchor=$hostItem; break 2; }
   }
   if (!$anchor || !preg_match_all('/\{#[A-Z0-9_.]+\}/',$anchor['key_'],$matches) || count($matches[0])!==1) throw new \RuntimeException(_('The prototype key must contain exactly one LLD identity macro.'));
   $identity=$matches[0][0];
   if ($macro!==null && $macro!==$identity) throw new \RuntimeException(_('Selected prototype keys must use the same LLD identity macro.'));
   $macro=$identity;
   $result[$i]=['key'=>str_replace($identity,'{#ID}',$anchor['key_']),'id'=>$anchor['itemid'],'type'=>$sel['kind'],'triggerid'=>$isTrigger ? $hostSource['triggerid'] : null,'label'=>trim(preg_replace('/\{#[A-Z0-9_.]+\}/','', $isTrigger ? $source['description'] : $source['name']),' :')];
  }
  return $result;
 }
 private function isDescendant(array $prototype,string $ancestor,bool $trigger): bool {
  $id=$prototype['templateid']??'0'; $seen=[];
  while ($id && $id!=='0' && !isset($seen[$id])) {
   if ($id===$ancestor) return true;
   $seen[$id]=true;
   $rows=$trigger ? API::TriggerPrototype()->get(['triggerids'=>[$id],'output'=>['triggerid','templateid']]) : API::ItemPrototype()->get(['itemids'=>[$id],'output'=>['itemid','templateid']]);
   $id=$rows[0]['templateid']??'0';
  }
  return false;
 }

}
