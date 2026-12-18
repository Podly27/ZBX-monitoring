<?php

(new CWidgetFormView($data))
    ->addField(new CWidgetFieldTextAreaView($data['fields']['html']))
    ->addField(new CWidgetFieldColorView($data['fields']['background_color']))
    ->addField(new CWidgetFieldColorView($data['fields']['text_color']))
    ->addField(new CWidgetFieldIntegerBoxView($data['fields']['margin_top']))
    ->addField(new CWidgetFieldIntegerBoxView($data['fields']['margin_right']))
    ->addField(new CWidgetFieldIntegerBoxView($data['fields']['margin_bottom']))
    ->addField(new CWidgetFieldIntegerBoxView($data['fields']['margin_left']))
    ->includeJsFile('widget.edit.js.php')
    ->addJavaScript('widget_colors_init();')
    ->show();
