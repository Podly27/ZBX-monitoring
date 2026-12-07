<?php
use Modules\WindRose\Includes\WindRoseRenderer;
$view = new CWidgetView($data);
if ($data['error'] !== null) {
    $view->addItem((new CTableInfo())->setNoDataMessage($data['error']));
}
else {
    $rose = $data['rose'];
    $legend = (new CDiv())->addClass('wind-rose-legend');
    for ($band=0; $band<=count($data['boundaries']); $band++) {
        $swatch = (new CSpan(''))->addClass('wind-rose-swatch')
            ->setAttribute('style', 'background:'.WindRoseRenderer::COLORS[$band]);
        $legend->addItem(new CDiv([$swatch,new CSpan(WindRoseRenderer::range($data['boundaries'],$band))]));
    }
    $legend->addItem(new CDiv(_('Calm').': '.round($rose['calm']/$rose['total']*100,1).'%'));
    if (($data['display_mode'] ?? 1) === 1) $legend->addItem(new CDiv('Stopa: '.count($rose['samples'] ?? []).' posledních měření'));
    $chart = (new CDiv())->addClass('wind-rose-plot')->addItem(new CObject(WindRoseRenderer::svg($rose,$data['boundaries'],$data['display_mode'] ?? 1,$data['max_speed'] ?? 0,$data['fade_minutes'] ?? 60,$data['reference_time'] ?? time())));
    $view->addItem((new CDiv([$chart,$legend]))->addClass('wind-rose-layout'));
    $view->addItem((new CDiv($data['period'].' · '._('Samples').': '.$rose['total']
        .' · '._('Unmatched').': '.$rose['unmatched'].' · '._('Invalid').': '.$rose['invalid']))->addClass('wind-rose-footer'));
}
$view->show();
