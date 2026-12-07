<?php
error_reporting(E_ALL);
set_error_handler(function($errno,$message,$file,$line){throw new ErrorException($message,0,$errno,$file,$line);});
define('ZABBIX_VERSION',getenv('TEST_ZABBIX_VERSION') ?: '7.0.0');
define('ITEM_VALUE_TYPE_FLOAT',0); define('ITEM_VALUE_TYPE_UINT64',3);
class CControllerDashboardWidgetView {public $fields_values=[],$widget,$result;function __construct(){$this->widget=new class {function getDefaultName(){return 'Test';}};} function getInput($k,$d){return $d;} function getDebugMode(){return 0;} function setResponse($v){$this->result=$v->data;}}
class CControllerResponseData {public $data;function __construct($data){$this->data=$data;}}
class API {
 static function Template(){return new class {function get($x){return [['templateid'=>'100']];}};}
 static function ItemPrototype(){return new class {function get($x){
  if (($x['hostids']??[])===['100']) return ['10'=>['itemid'=>'10','name'=>'Signal {#NAME}','key_'=>'sig["{#MAC}"]','discoveryRule'=>['itemid'=>'5']]];
  if (($x['hostids']??[])===['200']) return [['itemid'=>'11','name'=>'Signal {#NAME}','key_'=>'sig["{#MAC}"]','templateid'=>'10','discoveryRule'=>['itemid'=>'6']]];
  return [];
 }};}
 static function TriggerPrototype(){return new class {function get($x){
  if (($x['hostids']??[])===['100']) return ['20'=>['triggerid'=>'20','description'=>'Signal weak','items'=>[['itemid'=>'10','key_'=>'sig["{#MAC}"]']],'discoveryRule'=>['itemid'=>'5']]];
  if (($x['hostids']??[])===['200']) return [['triggerid'=>'21','templateid'=>'20','items'=>[['itemid'=>'11','key_'=>'sig["{#MAC}"]']],'discoveryRule'=>['itemid'=>'6']]];
  return [];
 }};}
 static function Item(){return new class {function get($x){$modern=version_compare(ZABBIX_VERSION,'8.0.0','>='); $field=$modern?'discoveryData':'itemDiscovery'; $param=$modern?'selectDiscoveryData':'selectItemDiscovery'; if (!isset($x[$param])) throw new Exception('wrong item discovery parameter'); return [
  ['itemid'=>'31','key_'=>'sig["a"]','lastvalue'=>'-60','lastclock'=>'1','units'=>'dBm','value_type'=>'0',$field=>['parent_itemid'=>'11']],
  ['itemid'=>'32','key_'=>'sig["b"]','lastvalue'=>'-80','lastclock'=>'1','units'=>'dBm','value_type'=>'0',$field=>['parent_itemid'=>'11']],
  ['itemid'=>'33','key_'=>'sig["c"]','lastvalue'=>'-90','lastclock'=>'1','units'=>'dBm','value_type'=>'0',$field=>['parent_itemid'=>'11']]
 ];}};}
 static function Trigger(){return new class {function get($x){$modern=version_compare(ZABBIX_VERSION,'8.0.0','>='); if (isset($x['selectDiscoveryData']) || isset($x['selectTriggerDiscovery'])) { $param=$modern?'selectDiscoveryData':'selectTriggerDiscovery'; if (!isset($x[$param])) throw new Exception('wrong trigger discovery parameter'); } $field=$modern?'discoveryData':'triggerDiscovery'; return [
 ['triggerid'=>'41','description'=>'Weak signal A','priority'=>'2','value'=>'0',$field=>['parent_triggerid'=>'21'],'items'=>[['itemid'=>'31']]],
 ['triggerid'=>'42','description'=>'Weak signal B','priority'=>'4','value'=>'1',$field=>['parent_triggerid'=>'21'],'items'=>[['itemid'=>'32']]],
 ['triggerid'=>'43','description'=>'Other','priority'=>'5','value'=>'1',$field=>['parent_triggerid'=>'99'],'items'=>[['itemid'=>'33']]]
 ];}};}
}
class Manager {static function History(){return new class {function getAggregatedValues($a,$b,$c,$d){return [];}function getGraphAggregationByWidth($a,$b,$c,$d){return [];}};}}
require __DIR__.'/../actions/WidgetView.php';
class TestSelection extends \Modules\LldTable\Actions\WidgetView {function run(){$this->doAction();return $this->result;}}
function check($condition,$message){if (!$condition) throw new Exception($message);}
$v=new TestSelection();$v->fields_values=['hostid'=>['200'],'source'=>2,'selected_template'=>'100','selection1'=>'item:10','selection2'=>'trigger:20','column_order'=>'2,1','triggers'=>1];$r=$v->run();
check($r['message']==='', 'selection failed');check($r['columns'][0]['type']==='trigger','column order');check($r['columns'][1]['type']==='item','metric order');
check($r['rows']['a'][0]['trigger']['value']==='0','OK trigger association');check($r['rows']['b'][0]['trigger']['priority']==='4','problem severity');
check(!isset($r['rows']['c'][0]['trigger']),'unrelated trigger must not be used');check($r['rows']['a'][1]['lastvalue']==='-60','same anchor may appear in multiple columns');
$v2=new TestSelection();$v2->fields_values=['hostid'=>['200'],'source'=>2,'selected_template'=>'100','selection1'=>'item:999'];check($v2->run()['message']!=='','foreign prototype rejected');
echo "Selection tests passed\n";
