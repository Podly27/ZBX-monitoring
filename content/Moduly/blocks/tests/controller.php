<?php
require __DIR__.'/../includes/Hierarchy.php';
require __DIR__.'/../includes/HostFilter.php';
function getSubGroups($groups) { API::HostGroup(); return array_merge($groups, ['99']); }
class CControllerResponseData { public function __construct(public array $data) {} }
class CControllerDashboardWidgetView {
    public $fields_values = ['groupids' => ['1'], 'show_suppressed' => 0];
    public $widget;
    public $input = [];
    public $response;
    public function __construct() { $this->widget = new class { public function getDefaultName() { return 'Blocks'; } }; }
    protected function getInput($key, $default) { return $this->input[$key] ?? $default; }
    protected function getDebugMode() { return false; }
    protected function setResponse($response) { $this->response = $response->data; }
}
class API {
    public static $empty_ids = [];
    public static $selected_service;
    public static $host_failure = false;
    public static $matched_hosts = [['hostid' => '7']];
    public static $last_host_options;
    public static $trigger_calls = 0;
    public static $last_trigger_options;
    public static $last_problem_options;
    static function Host() { API::$selected_service = 'host'; return new class {
        function get($o) {
            if (API::$selected_service !== 'host') { throw new Exception('Shared wrapper changed during argument evaluation'); }
            if (API::$host_failure) { return false; }
            if (!empty($o['countOutput'])) { return array_diff($o['groupids'], API::$empty_ids) ? '1' : '0'; }
            API::$last_host_options = $o;
            return API::$matched_hosts;
        }
    }; }
    static function HostGroup() { API::$selected_service = 'hostgroup'; return new class {
        function get($o) {
            $groups = [['groupid'=>'1','name'=>'Site'], ['groupid'=>'2','name'=>'Site/Child/Leaf']];
            return isset($o['groupids']) ? [$groups[0]] : $groups;
        }
    }; }
    static function Trigger() { return new class {
        function get($o) {
            if (isset($o['selectHosts'])) { return ['8'=>['triggerid'=>'8', 'hosts'=>[['name'=>'Test host']]]]; }
            API::$trigger_calls++; API::$last_trigger_options = $o;
            if (($o['monitored'] ?? null) !== true) { throw new Exception('Missing monitored filter'); }
            return [['triggerid'=>'8']];
        }
    }; }
    static function Problem() { return new class {
        function get($o) {
            if ($o['recent'] !== false || $o['suppressed'] !== false) { throw new Exception('Problem filter'); }
            if (!isset($o['objectids'])) { throw new Exception('Missing trigger filter'); }
            if (isset($o['sortfield']) && $o['sortfield'] !== 'eventid') { throw new Exception('Invalid API sort'); }
            API::$last_problem_options = $o;
            if (isset($o['tags']) && $o['tags'][0]['value'] === 'Healthy app') { return !empty($o['countOutput']) ? '0' : []; }
            $severity = $o['severities'][0];
            $count = $severity === 5 ? 1 : ($severity === 0 ? 2 : 0);
            if (!empty($o['countOutput'])) { return (string)$count; }
            return $count ? [['eventid'=>'42','objectid'=>'8','severity'=>(string)$severity,'clock'=>'1','name'=>'Test']] : [];
        }
    }; }
}
require __DIR__.'/../actions/WidgetView.php';
class TestController extends Modules\Blocks\Actions\WidgetView { public function run() { $this->doAction(); return $this->response; } }
function verify($ok) { if (!$ok) { throw new Exception('Controller assertion failed'); } }
$c = new TestController;
$d = $c->run();
verify(!$d['leaf'] && count($d['tiles']) === 2);
verify($d['tiles'][0]['severity'] === 5 && $d['tiles'][0]['count'] === 3);
verify($d['tiles'][1]['direct'] === true);
$c->input = ['blocks_path'=>'Site/Child/Leaf']; $d = $c->run();
verify($d['leaf'] && $d['total'] === 3 && count($d['crumbs']) === 3);
verify($d['problems'][0]['hosts'] === 'Test host');
$c->input = ['blocks_path'=>'Other/Secret']; $d = $c->run();
verify($d['path'] === 'Site');
$c->input = ['blocks_path'=>'Site','blocks_direct'=>1]; $d = $c->run();
verify($d['leaf'] && $d['direct']);
$c->fields_values['groupids'] = []; $d = $c->run();
verify($d['error'] !== null);
$c = new TestController;
$c->fields_values['show_current_group'] = 0;
$d = $c->run(); verify(count($d['tiles']) === 1 && !$d['tiles'][0]['direct']);
$c->input = ['blocks_path'=>'Site','blocks_direct'=>1];
$d = $c->run(); verify(!$d['direct'] && !$d['leaf']);
$c->input = []; $c->fields_values['show_empty_groups'] = 0;
API::$empty_ids = ['2']; $d = $c->run(); verify(count($d['tiles']) === 0);
$c->fields_values['show_current_group'] = 1; $d = $c->run();
verify(count($d['tiles']) === 1 && $d['tiles'][0]['direct']);
API::$empty_ids = ['1','2']; $d = $c->run(); verify(count($d['tiles']) === 0);
$c->fields_values['show_empty_groups'] = 1; $d = $c->run(); verify(count($d['tiles']) === 2);
API::$empty_ids = []; $c->fields_values['show_empty_groups'] = 0;
$d = $c->run(); verify(count($d['tiles']) === 2); // Virtual parent has hosts in descendants.
$c = new TestController;
$c->fields_values = ['mode'=>1, 'block_label'=>'IP block', 'filter_ip'=>'192.0.2.10', 'filter_status'=>0, 'filter_groupids'=>['1']];
$d = $c->run(); verify($d['error'] === null && count($d['tiles']) === 1);
verify($d['tiles'][0]['label'] === 'IP block' && $d['tiles'][0]['severity'] === 5);
verify(API::$last_host_options['search']['ip'] === '192.0.2.10');
verify(API::$last_host_options['filter']['status'] === 0);
verify(API::$last_trigger_options['hostids'] === ['7']);
$c->input = ['blocks_path'=>'@filter']; $d = $c->run();
verify($d['leaf'] && $d['total'] === 3 && $d['problems'][0]['hosts'] === 'Test host');
verify($d['crumbs'][0]['path'] === '');
$c->input = []; API::$matched_hosts = []; $calls = API::$trigger_calls; $d = $c->run();
verify($d['tiles'][0]['count'] === 0 && $d['tiles'][0]['severity'] === -1);
verify(API::$trigger_calls === $calls);
$c->fields_values['title_show'] = 0; $c->fields_values['count_position'] = 8;
$c->fields_values['severity_size'] = 200; $d = $c->run();
verify(!$d['layout']['title']['show'] && $d['layout']['count']['position'] === 8 && $d['layout']['severity']['size'] === 120);
$o = Modules\Blocks\Includes\HostFilter::options(['filter_groupids'=>['1'], 'filter_templateids'=>['12'],
    'filter_dns'=>'switch', 'filter_port'=>'161', 'filter_monitored_by'=>0,
    'filter_tags'=>[['tag'=>'role','operator'=>0,'value'=>'network']], 'filter_evaltype'=>2]);
verify($o['groupids'] === ['1','99'] && $o['templateids'] === ['12']);
verify($o['search']['dns'] === 'switch' && $o['filter']['port'] === '161');
verify($o['proxyids'] === 0 && $o['proxy_groupids'] === 0 && $o['inheritedTags']);
verify($o['evaltype'] === 2 && $o['tags'][0]['tag'] === 'role');
$o = Modules\Blocks\Includes\HostFilter::options(['filter_monitored_by'=>1,'filter_proxyids'=>['9']]);
verify($o['proxyids'] === ['9']);
$o = Modules\Blocks\Includes\HostFilter::options(['filter_monitored_by'=>2]);
verify($o['filter']['monitored_by'] === 2);
API::$host_failure = true; $d = $c->run();
verify($d['error'] !== null && $d['tiles'] === []);
echo "Controller and host filter: 32 checks passed\n";

API::$host_failure = false; API::$matched_hosts = [['hostid'=>'7']];
$c = new TestController;
$c->fields_values = ['mode'=>1, 'block_label'=>'App', 'filter_name'=>'Aplikace',
    'problem_tags'=>[['tag'=>'application','operator'=>1,'value'=>'Broken app']]];
$d = $c->run();
verify($d['tiles'][0]['count'] === 3 && $d['tiles'][0]['severity'] === 5);
verify(API::$last_problem_options['tags'] === $c->fields_values['problem_tags']);
verify(API::$last_problem_options['evaltype'] === 0);
$c->fields_values['problem_tags'][0]['value'] = 'Healthy app';
$d = $c->run(); verify($d['tiles'][0]['count'] === 0 && $d['tiles'][0]['severity'] === -1);
$c->input = ['blocks_path'=>'@filter']; $d = $c->run();
verify($d['leaf'] && $d['total'] === 0 && $d['problems'] === []);
unset($c->fields_values['problem_tags']); $d = $c->run();
verify($d['total'] === 3 && !isset(API::$last_problem_options['tags']));
echo "Problem tag isolation, drilldown, backward compatibility: OK\n";
