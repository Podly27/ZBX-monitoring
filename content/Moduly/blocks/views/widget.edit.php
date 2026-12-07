<?php
$form = new CWidgetFormView($data);
foreach ($data['fields'] as $field) {
    $class = $field::DEFAULT_VIEW;
    if ($class !== null) {
        $view = new $class($field);
        $name = $field->getName();
        if (in_array($name, ['groupids', 'show_current_group', 'show_empty_groups'], true)) {
            $view->addRowClass('blocks-mode-group');
        }
        elseif ($name === 'block_label' || strpos($name, 'filter_') === 0) {
            $view->addRowClass('blocks-mode-filter');
        }
        $form->addField($view);
    }
}
$form->includeJsFile('widget.edit.js.php');
if (method_exists($form, 'initFormJs')) {
    $form->initFormJs('widget_form.init();');
}
else {
    // Zabbix 7.0 initializes the base dialog itself and has no CWidgetForm JS class.
    $form->addJavaScript('widget_form.init();');
}
$form->show();
