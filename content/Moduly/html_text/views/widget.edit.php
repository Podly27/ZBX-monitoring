<?php

(new CWidgetFormView($data))
    ->addField(new CWidgetFieldTextAreaView($data['fields']['html']))
    ->addField(new CWidgetFieldColorView($data['fields']['background_color']))
    ->addField(new CWidgetFieldColorView($data['fields']['text_color']))
    ->includeJsFile('widget.edit.js.php')
    ->addJavaScript('widget_colors_init();')
    ->show();
