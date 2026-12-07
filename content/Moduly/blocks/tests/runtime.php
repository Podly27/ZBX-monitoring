<?php
error_reporting(E_ALL);
set_error_handler(static function($level,$message,$file,$line) { throw new Exception("$message at $file:$line"); });
$root = dirname(__DIR__);
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
    if ($file->getExtension() === 'php') { token_get_all(file_get_contents($file->getPathname()), TOKEN_PARSE); }
}
echo "PHP syntax: OK\n";
$zbx = getenv('ZABBIX_UI_ROOT') ?: dirname($root, 2);
require $zbx.'/include/defines.inc.php';
$DB = ['TYPE' => ZBX_DB_MYSQL];
require $zbx.'/include/func.inc.php';
require $zbx.'/include/classes/core/CAutoloader.php';
$loader = new CAutoloader;
$dirs = [$zbx.'/include/classes', $zbx.'/app/controllers'];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($zbx.'/include/classes'), RecursiveIteratorIterator::SELF_FIRST) as $file) {
    if ($file->isDir()) { $dirs[] = $file->getPathname(); }
}
$loader->addNamespace('', $dirs);
$loader->addNamespace('Zabbix\Widgets', [$zbx.'/include/classes/widgets']);
$loader->addNamespace('Zabbix\Core', [$zbx.'/include/classes/core']);
$loader->addNamespace('Modules\Blocks', [$root]);
$loader->register();
$form = (new Modules\Blocks\Includes\WidgetForm([]))->addFields();
if (count($form->getFields()) !== 30) { throw new Exception('Form fields missing'); }
if ($form->getField('show_current_group')->getDefault() !== 1
    || $form->getField('show_empty_groups')->getDefault() !== 1) { throw new Exception('Compatibility defaults'); }
$form->getField('filter_templateids')->setValue(['123']);
$serialized = []; $form->getField('filter_templateids')->toApi($serialized);
if ($serialized[0]['type'] !== ZBX_WIDGET_FIELD_TYPE_STR || $serialized[0]['value'] !== '123') {
    throw new Exception('Selector serialization failed');
}
foreach ($form->getFields() as $field) {
    $class = $field::DEFAULT_VIEW;
    if ($class !== null) { $view = new $class($field); }
}
echo "Real Zabbix form and field views, selector serialization: OK\n";
class_exists(Modules\Blocks\Actions\WidgetView::class);
echo "Real controller inheritance: OK\n";
$manifest = json_decode(file_get_contents($root.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($manifest['assets'] as $type => $files) {
    foreach ($files as $file) { if (!is_file($root.'/assets/'.$type.'/'.$file)) { throw new Exception('Missing asset'); } }
}
echo "Manifest assets: OK\n";
require __DIR__.'/hierarchy.php';

$form->getField('problem_tags')->setValue([['tag'=>'application','operator'=>1,'value'=>'Domovnik']]);
$fields = []; $form->getField('problem_tags')->toApi($fields);
if (count($fields) !== 3 || !in_array('Domovnik', array_column($fields, 'value'), true)) {
    throw new Exception('Problem tag serialization failed');
}
echo "Application problem tag serialization: OK\n";
