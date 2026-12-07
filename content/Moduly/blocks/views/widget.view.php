<?php
$wrap = (new CDiv())->addClass('blocks-wrap');
if (!$data['leaf'] && $data['error'] === null) {
    $wrap->addClass('blocks-wrap-tiles');
    if ($data['filter_mode']) { $wrap->addClass('blocks-wrap-single'); }
}
$labels = [-1 => 'OK'];
for ($severity = 0; $severity <= 5; $severity++) {
    $labels[$severity] = CSeverityHelper::getName($severity);
}
// Use the same severity classes and configured colors as the Zabbix frontend.
$severityStyle = static function(int $severity): string {
    return $severity >= 0 ? 'background-color:#'.CSeverityHelper::getColor($severity) : '';
};
$button = static function($label, $path, $direct = false) {
    return (new CTag('button', true, $label))->setAttribute('type', 'button')
        ->setAttribute('data-blocks-path', $path)->setAttribute('data-blocks-direct', $direct ? '1' : '0');
};
if ($data['error'] !== null) { $wrap->addItem(new CDiv($data['error'])); }
else {
    $nav = (new CDiv())->addClass('blocks-crumbs')->setAttribute('aria-label', 'Cesta skupinami');
    foreach ($data['crumbs'] as $i => $crumb) {
        if ($i) { $nav->addItem(new CSpan(' › ')); }
        $nav->addItem($button($crumb['label'], $crumb['path']));
    }
    if ($data['direct']) { $nav->addItem(new CSpan(' › Přímo v této skupině')); }
    if ($data['crumbs']) { $wrap->addItem($nav); }
    if (!$data['leaf']) {
        $grid = (new CDiv())->addClass('blocks-grid'.($data['filter_mode'] ? ' blocks-single' : ''));
        foreach ($data['tiles'] as $tile) {
            $cells = array_fill(0, 9, []);
            $values = ['title' => $tile['label'], 'count' => (string) $tile['count'], 'severity' => $labels[$tile['severity']]];
            foreach ($values as $key => $value) {
                $layout = $data['layout'][$key];
                if ($layout['show']) {
                    $cells[$layout['position']][] = (new CSpan($value))->addClass('blocks-'.$key)
                        ->setAttribute('style', 'font-size:'.$layout['size'].'px');
                }
            }
            $content = [];
            foreach ($cells as $position => $items) {
                if (!$items) { continue; }
                $row = intdiv($position, 3);
                $occupied = count(array_filter(array_slice($cells, $row * 3, 3)));
                // A lone field can use the entire row while keeping its alignment.
                $column = $occupied === 1 ? '1 / -1' : (string) ($position % 3 + 1);
                $content[] = (new CDiv($items))->addClass('blocks-cell blocks-position-'.$position)
                    ->setAttribute('style', 'grid-row:'.($row + 1).';grid-column:'.$column);
            }
            $grid->addItem((new CDiv([
                $button($content, $tile['path'], $tile['direct'])
                ->addClass('blocks-tile blocks-severity-'.$tile['severity'])
                ->addClass(CSeverityHelper::getStyle((int) $tile['severity']))
                ->setAttribute('style', $severityStyle((int) $tile['severity']))
                ->setAttribute('aria-label', $tile['label'].' — '.$tile['count'].' — '.$labels[$tile['severity']])
                ->setAttribute('title', $tile['label'].' — '.$tile['count'].' problémů — '.$labels[$tile['severity']])
            ]))->addClass('blocks-item')
                ->setAttribute('data-layout-key', $tile['path'].'|'.(int) $tile['direct']));
        }
        if (!empty($data['display_mode'])) {
            $summary = (new CDiv())->addClass('blocks-summary')->setAttribute('aria-label', 'Legenda závažností');
            foreach ([-1, 1, 2, 3, 4, 5] as $level) {
                $summary->addItem((new CDiv(new CSpan($labels[$level])))
                    ->addClass('blocks-summary-cell '.CSeverityHelper::getStyle($level))
                    ->setAttribute('style', $severityStyle($level)));
            }
            $grid->addItem((new CDiv([
                (new CDiv($summary))->addClass('blocks-legend')
            ]))->addClass('blocks-item blocks-item-legend')->setAttribute('data-layout-key', '@legend'));
        }
        $wrap->addItem(($data['tiles'] || !empty($data['display_mode'])) ? $grid : new CDiv('Žádné skupiny k zobrazení při aktuálním nastavení.'));
    }
    else {
        $table = (new CTableInfo())->setHeader(['Závažnost', 'Čas vzniku', 'Host', 'Problém'])
            ->setNoDataMessage('OK');
        foreach ($data['problems'] as $problem) {
            $url = (new CUrl('tr_events.php'))->setArgument('triggerid', $problem['objectid'])
                ->setArgument('eventid', $problem['eventid'])->getUrl();
            $table->addRow([
                (new CSpan($labels[(int) $problem['severity']]))->addClass('blocks-badge blocks-severity-'.$problem['severity'])
                    ->addClass(CSeverityHelper::getStyle((int) $problem['severity']))
                    ->setAttribute('style', $severityStyle((int) $problem['severity'])),
                zbx_date2str(DATE_TIME_FORMAT_SECONDS, $problem['clock']), $problem['hosts'],
                new CLink($problem['name'], $url)
            ]);
        }
        $wrap->addItem(new CDiv('Aktuálních problémů: '.$data['total']));
        if ($data['total'] > 100) { $wrap->addItem(new CDiv('Zobrazeno prvních 100 podle závažnosti a času.')); }
        $wrap->addItem($table);
    }
}
(new CWidgetView($data))->addItem($wrap)->show();
