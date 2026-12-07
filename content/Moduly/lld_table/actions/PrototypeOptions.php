<?php
namespace Modules\LldTable\Actions;
use API;
use CController;
use CControllerResponseData;
class PrototypeOptions extends CController {
 protected function init(): void { $this->disableCsrfValidation(); }
 protected function checkPermissions(): bool { return $this->getUserType() >= USER_TYPE_ZABBIX_USER; }
 protected function checkInput(): bool { return $this->validateInput(['templateid'=>'db hosts.hostid']); }
 protected function doAction(): void {
  $templateid=$this->getInput('templateid','');
  if ($templateid==='') {
   $rows=API::Template()->get(['output'=>['templateid','name'],'sortfield'=>'name']);
   $result=['templates'=>$rows];
  }
  else {
   $templates=API::Template()->get(['templateids'=>[$templateid],'output'=>['templateid']]);
   $result=['items'=>[], 'triggers'=>[]];
   if ($templates) {
    $result['items']=API::ItemPrototype()->get(['hostids'=>[$templateid], 'output'=>['itemid','name','key_'], 'selectDiscoveryRule'=>['itemid','name','key_'], 'sortfield'=>'name']);
    $result['triggers']=API::TriggerPrototype()->get(['hostids'=>[$templateid], 'output'=>['triggerid','description','priority'], 'selectDiscoveryRule'=>['itemid','name','key_'], 'sortfield'=>'description']);
   }
  }
  $this->setResponse((new CControllerResponseData(['main_block'=>json_encode($result,JSON_THROW_ON_ERROR)]))->disableView());
 }
}
