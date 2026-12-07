<?php
class CSeverityHelper {
    public static string $color = '123ABC';
    static function getName(int $severity): string { return 'Custom <severity '.$severity.'>'; }
    static function getColor(int $severity): string { return self::$color; }
    static function getStyle(int $severity): string { return $severity < 0 ? 'normal-bg' : 'system-severity-'.$severity; }
}
class CWidgetView {
    public static string $html = '';
    public function __construct($data) {}
    public function addItem($item) { self::$html = (string) $item; return $this; }
    public function show() {}
}
require __DIR__.'/runtime.php';
require $zbx.'/include/gettextwrapper.inc.php';
require $zbx.'/include/translateDefines.inc.php';
$data = ['error'=>null, 'crumbs'=>[], 'direct'=>false, 'filter_mode'=>true, 'leaf'=>false,
    'tiles'=>[['path'=>'@filter','label'=>'Block <test>','direct'=>false,'count'=>4,'severity'=>5]],
    'layout'=>['title'=>['show'=>true,'position'=>2,'size'=>25],
        'count'=>['show'=>false,'position'=>4,'size'=>40], 'severity'=>['show'=>true,'position'=>8,'size'=>18]]];
require __DIR__.'/../views/widget.view.php';
$html = CWidgetView::$html;
foreach (['blocks-wrap-single','blocks-single','Block &lt;test&gt;', 'Custom &lt;severity 5&gt;', 'font-size:25px',
    'font-size:18px', 'blocks-position-8', 'data-blocks-path="@filter"'] as $expected) {
    if (strpos($html, $expected) === false) { throw new Exception('Missing render output: '.$expected); }
}
if (strpos($html, 'class="blocks-count"') !== false) { throw new Exception('Count should be hidden'); }
$data['tiles'][0]['severity'] = -1;
require __DIR__.'/../views/widget.view.php';
if (strpos(CWidgetView::$html, '>OK</span>') === false) { throw new Exception('Missing OK'); }
echo "Tile rendering, configured severity labels and escaping: OK\n";

// A lone field in any of the nine positions must have the entire row available.
for ($test_position = 0; $test_position < 9; $test_position++) {
    $data['layout']['title']['position'] = $test_position;
    $data['layout']['severity']['show'] = false;
    require __DIR__.'/../views/widget.view.php';
    $html = CWidgetView::$html;
    $expected = 'grid-row:'.(intdiv($test_position, 3) + 1).';grid-column:1 / -1';
    if (strpos($html, $expected) === false || substr_count($html, 'class="blocks-cell ') !== 1) {
        throw new Exception('Lone field must span the row at position '.$test_position);
    }
}
// Two populated columns retain distinct slots; hidden fields reserve no space.
$data['layout']['title']['position'] = 0;
$data['layout']['severity']['show'] = true;
$data['layout']['severity']['position'] = 2;
require __DIR__.'/../views/widget.view.php';
$html = CWidgetView::$html;
foreach (['grid-row:1;grid-column:1', 'grid-row:1;grid-column:3'] as $expected) {
    if (strpos($html, $expected) === false) { throw new Exception('Missing independent slot: '.$expected); }
}
if (strpos($html, 'grid-column:1 / -1') !== false) { throw new Exception('Shared row must not overlap'); }
// Fields sharing a position remain stacked together in a full-width cell.
$data['layout']['severity']['position'] = 0;
require __DIR__.'/../views/widget.view.php';
$html = CWidgetView::$html;
if (substr_count($html, 'class="blocks-cell ') !== 1 || strpos($html, 'grid-column:1 / -1') === false) {
    throw new Exception('Stacked fields must share one full-width cell');
}
echo "Full-width text in all nine positions, shared rows and stacked fields: OK\n";

// Every severity, tiles and problem badges must use the current system palette.
$data['layout']['severity']['show'] = true;
foreach (['123ABC', 'EEDDAA'] as $test_color) {
    CSeverityHelper::$color = $test_color;
    for ($test_severity = 0; $test_severity <= 5; $test_severity++) {
        $data['leaf'] = false;
        $data['tiles'][0]['severity'] = $test_severity;
        require __DIR__.'/../views/widget.view.php';
        foreach (['background-color:#'.$test_color, 'system-severity-'.$test_severity,
                'Custom &lt;severity '.$test_severity.'&gt;'] as $expected) {
            if (strpos(CWidgetView::$html, $expected) === false) { throw new Exception('Missing system tile appearance: '.$expected); }
        }
        $data['leaf'] = true;
        $data['total'] = 1;
        $data['problems'] = [['eventid'=>'1', 'objectid'=>'2', 'name'=>'Problem',
            'severity'=>$test_severity, 'clock'=>1700000000, 'hosts'=>'Host']];
        require __DIR__.'/../views/widget.view.php';
        foreach (['background-color:#'.$test_color, 'system-severity-'.$test_severity] as $expected) {
            if (strpos(CWidgetView::$html, $expected) === false) { throw new Exception('Missing system badge appearance: '.$expected); }
        }
        if (strpos(CWidgetView::$html, 'blocks-wrap-single') !== false) {
            throw new Exception('Problem list must retain natural scrolling');
        }
    }
}
$data['leaf'] = false;
$data['tiles'][0]['severity'] = -1;
require __DIR__.'/../views/widget.view.php';
if (strpos(CWidgetView::$html, 'normal-bg') === false || strpos(CWidgetView::$html, 'background-color:#') !== false) {
    throw new Exception('OK must use the native normal-bg style, not severity zero');
}
echo "Dynamic system colors and labels for all severities, tiles, badges and OK: OK\n";

$data['filter_mode'] = false;
$data['leaf'] = false;
require __DIR__.'/../views/widget.view.php';
if (strpos(CWidgetView::$html, 'blocks-wrap-tiles') === false || strpos(CWidgetView::$html, 'blocks-wrap-single') !== false) {
    throw new Exception('Group tiles must share the resize layout without forcing a single column');
}
echo "Group resize container: OK\n";

// One movable legend for the entire grid, without counters or problem data.
$data['leaf'] = false;
$data['filter_mode'] = false;
$data['display_mode'] = 1;
$data['tiles'] = [
    ['path'=>'A','label'=>'A','direct'=>false,'count'=>4,'severity'=>5],
    ['path'=>'B','label'=>'B','direct'=>false,'count'=>0,'severity'=>-1]
];
require __DIR__.'/../views/widget.view.php';
$html = CWidgetView::$html;
if (substr_count($html, 'data-layout-key="@legend"') !== 1
    || substr_count($html, 'class="blocks-summary-cell ') !== 6
    || substr_count($html, 'class="blocks-tile ') !== 2) {
    throw new Exception('Expected two regular tiles and one six-cell legend');
}
preg_match('/<div class="blocks-summary".*?<\/div><\/div><\/div>/s', $html, $legend);
if (strpos($legend[0] ?? '', 'blocks-count') !== false) {
    throw new Exception('Legend must not contain counters');
}
echo "Single six-color legend and regular group tiles: OK\n";
