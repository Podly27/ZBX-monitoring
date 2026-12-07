<?php declare(strict_types = 0);
$item = $data['url'] === null
    ? (new CTableInfo())->setNoDataMessage('Neplatná URL. Použijte HTTP(S) nebo relativní adresu dashboardu.')
    : (new CDiv(
        (new CLink($data['label'], $data['url']))->addClass('navigation-button-link')
            ->setAttribute('style', '--navigation-button-bg:#'.$data['button_color']
                .';--navigation-button-text:#'.$data['text_color']
                .';--navigation-button-font-size:'.$data['font_size'].'px')
    ))->addClass('navigation-button-wrap');
(new CWidgetView($data))->addItem($item)->show();
