<?php

// Keep user HTML inside an opaque-origin frame, away from the Zabbix document.
// CTag escapes srcdoc as an attribute; the browser decodes it only inside the frame.
// Only validated hex colors may enter the generated CSS. Empty background stays transparent.
$background = preg_match('/^[0-9a-f]{6}$/i', $data['background_color'] ?? '')
    ? '#'.$data['background_color'] : 'transparent';
$text = preg_match('/^[0-9a-f]{6}$/i', $data['text_color'] ?? '')
    ? '#'.$data['text_color'] : '#000000';

$margins = [];
foreach (['top', 'right', 'bottom', 'left'] as $side) {
    $margins[] = max(0, min(500, (int) ($data['margin_'.$side] ?? 12))).'px';
}

$document = '<!doctype html><html><head><meta charset="utf-8">'
    .'<meta name="viewport" content="width=device-width, initial-scale=1">'
    .'<base target="_blank">'
    .'<style>html{color-scheme:light;background:transparent}body{background:'.$background.';color:'.$text.';margin:'.implode(' ', $margins).';font:14px/1.5 sans-serif;'
    .'overflow-wrap:anywhere}img{max-width:100%;height:auto}table{border-collapse:collapse}'
    .'td,th{padding:4px 8px}pre{white-space:pre-wrap}</style>'
    .'</head><body>'.$data['html'].'</body></html>';

$frame = (new CIFrame(null, '100%', '100%', 'auto', null))
    ->setAttribute('title', $data['name'])
    ->setAttribute('sandbox', 'allow-popups allow-popups-to-escape-sandbox')
    ->setAttribute('referrerpolicy', 'no-referrer')
    ->setAttribute('srcdoc', $document)
    ->addClass('html-text-frame');

(new CWidgetView($data))->addItem($frame)->show();
