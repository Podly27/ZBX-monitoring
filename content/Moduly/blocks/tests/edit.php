<?php
// Exercise the real edit view, including the older 7.0 initialization path.
// No database is needed: only public message-display settings are stubbed.
class CSettingsHelper {
    public const SHOW_TECHNICAL_ERRORS = 'show_technical_errors';
    public static function getPublic($key) { return 1; }
}
class APP {
    public static function View() {
        return new class {
            public function getDirectory() { return __DIR__.'/../views'; }
        };
    }
}
require __DIR__.'/runtime.php';
$form = (new Modules\Blocks\Includes\WidgetForm([]))->addFields();
$data = ['type' => 'blocks', 'name' => '', 'known_types' => ['blocks' => 'Severity Blocks'],
    'deprecated_types' => [], 'view_mode' => ZBX_WIDGET_VIEW_MODE_NORMAL,
    'fields' => $form->getFields(), 'unique_id' => null, 'is_new' => true,
    'url' => 'https://www.zabbix.com/', 'user' => ['debug_mode' => 0]];
ob_start();
require __DIR__.'/../views/widget.edit.php';
$output = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
$script = ($output['script_inline'] ?? '').$output['body'];
foreach (['blocks-mode-group', 'blocks-mode-filter', 'widget_form.init();', 'window.widget_form'] as $expected) {
    if (strpos($script, $expected) === false) { throw new Exception('Missing edit output: '.$expected); }
}
if (!method_exists(CWidgetFormView::class, 'initFormJs')
        && strpos($script, 'ZABBIX.Dashboard.initWidgetPropertiesForm();') === false) {
    throw new Exception('Missing legacy base dialog initialization');
}
echo "Real edit view and version-specific dialog initialization: OK\n";
