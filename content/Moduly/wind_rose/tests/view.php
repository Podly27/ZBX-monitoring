<?php
$ui = getenv('ZABBIX_UI_DIR') ?: '/usr/share/zabbix/ui';
require $ui.'/include/defines.inc.php';
$map=[];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ui.'/include/classes/html')) as $file) {
    if ($file->isFile() && $file->getExtension()==='php') $map[$file->getBasename('.php')]=$file->getPathname();
}
spl_autoload_register(static function($class) use ($map) { if (isset($map[$class])) require $map[$class]; });
function get_and_clear_messages() { return []; }
$module=getenv('WIND_ROSE_DIR') ?: dirname(__DIR__);
require $module.'/includes/WindRoseData.php';
require $module.'/includes/WindRoseRenderer.php';
use Modules\WindRose\Includes\WindRoseData;
$data=['name'=>'Test','user'=>['debug_mode'=>0], 'error'=>null,'boundaries'=>[4,6,10,15,20,25], 'period'=>'now-1h → now'];
$data['rose']=WindRoseData::aggregate([['clock'=>1,'value'=>8]],[['clock'=>1,'value'=>90]],$data['boundaries'],16,1,0.5,0);
ob_start();
require $module.'/views/widget.view.php';
$output=json_decode(ob_get_clean(),true,512,JSON_THROW_ON_ERROR);
$dom=new DOMDocument();
@$dom->loadHTML('<?xml encoding="UTF-8">'.$output['body']);
assert($dom->getElementsByTagName('svg')->length === 1);
assert($dom->getElementsByTagName('circle')->length === 4);
assert($dom->getElementsByTagName('path')->length > 16);
assert(!str_contains($output['body'],'&lt;svg'));
echo "PASS: full widget view renders actual SVG elements through Zabbix HTML classes.\n";
