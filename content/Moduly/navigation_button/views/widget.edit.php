<?php declare(strict_types = 0);
(new CWidgetFormView($data))
    ->addField(new CWidgetFieldUrlView($data['fields']['url']))
    ->addField(new CWidgetFieldColorView($data['fields']['button_color']))
    ->addField(new CWidgetFieldColorView($data['fields']['text_color']))
    ->addField(new CWidgetFieldIntegerBoxView($data['fields']['font_size']))
    ->includeJsFile('widget.edit.js.php')
    ->addJavaScript('widget_colors_init();')
    ->show();
