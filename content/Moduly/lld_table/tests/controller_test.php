<?php
error_reporting(E_ALL);
set_error_handler(function($errno,$message,$file,$line){throw new ErrorException($message,0,$errno,$file,$line);});
define('ZABBIX_VERSION',getenv('TEST_ZABBIX_VERSION') ?: '7.0.0');
define('ITEM_VALUE_TYPE_FLOAT',0); define('ITEM_VALUE_TYPE_UINT64',3);
class CControllerDashboardWidgetView {
 public $fields_values=[]; public $widget; public $result;
 function __construct(){ $this->widget=new class {function getDefaultName(){return 'Test';}}; }
 function getInput($k,$d){return $d;} function getDebugMode(){return 0;} function setResponse($v){$this->result=$v->data;}
}
class CControllerResponseData {public $data; function __construct($data){$this->data=$data;}}
class API {
 static function DiscoveryRule(){return new class {function get($x){return [['itemid'=>'10']];}};}
 static function ItemPrototype(){return new class {function get($x){return [['itemid'=>'20','name'=>'RSSI {#NAME}','key_'=>'rssi["{#MAC}"]'],['itemid'=>'21','name'=>'IP {#NAME}','key_'=>'ip["{#MAC}"]']];}};}
 static function Item(){return new class {function get($x){$modern=version_compare(ZABBIX_VERSION,'8.0.0','>='); $field=$modern?'discoveryData':'itemDiscovery'; $param=$modern?'selectDiscoveryData':'selectItemDiscovery'; if (!isset($x[$param])) throw new Exception('wrong item discovery parameter'); return [
 ['itemid'=>'1','key_'=>'rssi["a"]','lastvalue'=>'-60','lastclock'=>'1','units'=>'dBm','value_type'=>'0',$field=>['parent_itemid'=>'20']],
 ['itemid'=>'2','key_'=>'ip["a"]','lastvalue'=>'1.2.3.4','lastclock'=>'1','units'=>'','value_type'=>'1',$field=>['parent_itemid'=>'21']],
 ['itemid'=>'3','key_'=>'rssi["b"]','lastvalue'=>'-80','lastclock'=>'1','units'=>'dBm','value_type'=>'0',$field=>['parent_itemid'=>'20']],
 ['itemid'=>'5','key_'=>'rssi["lost"]','lastvalue'=>'-90','lastclock'=>'1','units'=>'dBm','value_type'=>'0','status'=>'0',$field=>['parent_itemid'=>'20','status'=>'1']],
 ['itemid'=>'6','key_'=>'rssi["disabled"]','lastvalue'=>'-90','lastclock'=>'1','units'=>'dBm','value_type'=>'0','status'=>'1',$field=>['parent_itemid'=>'20','status'=>'0']],
 ['itemid'=>'7','key_'=>'rssi["mixed"]','lastvalue'=>'-90','lastclock'=>'1','units'=>'dBm','value_type'=>'0','status'=>'1',$field=>['parent_itemid'=>'20','status'=>'0']],
 ['itemid'=>'8','key_'=>'ip["mixed"]','lastvalue'=>'1.2.3.4','lastclock'=>'1','units'=>'','value_type'=>'1','status'=>'0',$field=>['parent_itemid'=>'21','status'=>'0']],
 ['itemid'=>'4','key_'=>'rssi["wrong"]','lastvalue'=>'-50','lastclock'=>'1','units'=>'dBm','value_type'=>'0',$field=>['parent_itemid'=>'999']]
 ];}};}
 static function Trigger(){return new class {function get($x){$modern=version_compare(ZABBIX_VERSION,'8.0.0','>='); if (isset($x['selectDiscoveryData']) || isset($x['selectTriggerDiscovery'])) { $param=$modern?'selectDiscoveryData':'selectTriggerDiscovery'; if (!isset($x[$param])) throw new Exception('wrong trigger discovery parameter'); } $field=$modern?'discoveryData':'triggerDiscovery'; return [['triggerid'=>'100','description'=>'Weak signal','priority'=>'4','value'=>'1','items'=>[['itemid'=>'3']]]];}};}
}
class Manager {static function History(){return new class {
 function getAggregatedValues($items,$function,$from,$to){return ['1'=>['value'=>'-62'],'3'=>['value'=>'-82']];}
 function getGraphAggregationByWidth($items,$from,$to,$width){return ['1'=>['data'=>[['clock'=>1,'avg'=>-60],['clock'=>2,'avg'=>-61]]]];}
};}}
require __DIR__.'/../actions/WidgetView.php';
class TestView extends \Modules\LldTable\Actions\WidgetView {function run(){ $this->doAction(); return $this->result; }}
function check($condition,$message){if (!$condition) throw new Exception($message);}
$v=new TestView(); $v->fields_values=['hostid'=>['1'],'source'=>1,'rule'=>'rule','macro'=>'{#MAC}','sort'=>1,'direction'=>0,'display1'=>3,'aggregate1'=>3,'triggers'=>1,'inactive'=>1]; $data=$v->run();
check($data['message']==='', 'unexpected error'); check(count($data['rows'])===3,'rows and prototype matching');
check(array_keys($data['rows'])===['b','a','mixed'],'numeric sorting and aggregation');
check($data['rows']['a'][0]['lastvalue']==='-62','aggregate value'); check(count($data['rows']['a'][0]['points'])===2,'sparkline points');
check($data['triggers']['b'][0]['priority']==='4','trigger association');
check(!isset($data['rows']['lost']) && !isset($data['rows']['disabled']),'hide lost and disabled rows');
check(isset($data['rows']['mixed']),'mixed row remains active');
$vgray=new TestView();$vgray->fields_values=['hostid'=>['1'],'source'=>1,'rule'=>'rule','macro'=>'{#MAC}'];$gray=$vgray->run();
check(isset($gray['inactive_rows']['lost']) && isset($gray['inactive_rows']['disabled']),'default marks inactive rows');
check(!isset($gray['inactive_rows']['mixed']),'mixed row not marked inactive');
$vnormal=new TestView();$vnormal->fields_values=['hostid'=>['1'],'source'=>1,'rule'=>'rule','macro'=>'{#MAC}','inactive'=>2];$normal=$vnormal->run();
check(isset($normal['rows']['lost']) && $normal['inactive_mode']===2,'normal mode retains inactive rows');
$v2=new TestView();$v2->fields_values=['hostid'=>['1'],'key1'=>'x[{#ID}]','thresholds1'=>'bad'];check($v2->run()['message']!=='','invalid thresholds rejected');
echo "Controller tests passed\n";
