<?php
namespace Modules\DeltaSolScheme\Actions;
use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;
use Modules\DeltaSolScheme\Includes\Systems;
class WidgetView extends CControllerDashboardWidgetView {
 protected function doAction(): void {
  $v=$this->fields_values;$now=time();
  $data=['name'=>$this->getInput('name',$this->widget->getDefaultName()),'user'=>['debug_mode'=>$this->getDebugMode()], 'error'=>null];
  $hostids=$v['override_hostid']?:($v['hostid']??[]);
  // Template edit previews can contain an unresolved DASHBOARD._hostid reference.
  $hostids=array_values(array_filter($hostids,static fn($id)=>is_scalar($id)&&ctype_digit((string)$id)&&(string)$id!=='0'));
  if (!$hostids) $data['error']='Vyberte hosta DeltaSol. Na šabloně se data zobrazí až v dashboardu hosta.';
  else {
   $hosts=API::Host()->get(['hostids'=>$hostids,'output'=>['hostid','name'],'limit'=>1]);
   if (!$hosts) $data['error']='Host není dostupný nebo k němu nemáte oprávnění.';
   else {
    $host=$hosts[0];$data['host']=$host['name'];
    $items=API::Item()->get(['hostids'=>[$host['hostid']],'filter'=>['key_'=>'deltasol.latest'],'output'=>['itemid','value_type','status','state','error'],'webitems'=>true]);
    if (!$items) $data['error']='Host nemá přístupnou položku deltasol.latest ze šablony Template DeltaSol BS Plus VBus.';
    else {
     $item=$items[0];
     $rows=API::History()->get(['history'=>(int)$item['value_type'],'itemids'=>[$item['itemid']],'output'=>['clock','value'],'sortfield'=>'clock','sortorder'=>'DESC','time_from'=>$now-86400,'time_till'=>$now,'limit'=>1]);
     $packet=Systems::packet($rows[0]['value']??'',(int)($rows[0]['clock']??0),$now,(int)$v['stale_after']);
     if ((int)$item['status']!==ITEM_STATUS_ACTIVE||(int)$item['state']!==ITEM_STATE_NORMAL)$packet['fresh']=false;
     $mode=(int)$v['system_mode']?:$packet['reported'];
     if (!isset(Systems::NAMES[$mode??0])) $data['error']='Režim regulátoru není známý. Vyberte Arr1–Arr9 v nastavení widgetu.';
     else $data+=['mode'=>$mode,'packet'=>$packet,'manual'=>(int)$v['system_mode']!==0,'now'=>$now];
    }
   }
  }
  $this->setResponse(new CControllerResponseData($data));
 }
}
