<?php
$form = new CWidgetFormView($data);
$form->addField(new CWidgetFieldMultiSelectHostView($data['fields']['hostid']));
$form->addField(new CWidgetFieldSelectView($data['fields']['source']));
$form->addField(new CWidgetFieldTextBoxView($data['fields']['selected_template']));
$form->addField(new CWidgetFieldTextBoxView($data['fields']['column_order']));
$form->addField(new CWidgetFieldTextBoxView($data['fields']['rule']));
$form->addField(new CWidgetFieldTextBoxView($data['fields']['macro']));
$form->addField(new CWidgetFieldSelectView($data['fields']['triggers']));
$form->addField(new CWidgetFieldSelectView($data['fields']['inactive']));
$form->addField(new CWidgetFieldIntegerBoxView($data['fields']['limit']));
$form->addField(new CWidgetFieldSelectView($data['fields']['sort']));
$form->addField(new CWidgetFieldSelectView($data['fields']['direction']));
$form->addField(new CWidgetFieldIntegerBoxView($data['fields']['hours']));
for ($i=1; $i<=6; $i++) {
 $group=(new CWidgetFormFieldsetCollapsibleView(_('Column '.$i)))->setId('lld-column-'.$i);
 foreach (['label','selection','key'] as $name) $group->addField(new CWidgetFieldTextBoxView($data['fields'][$name.$i]));
 $group->addField(new CWidgetFieldSelectView($data['fields']['display'.$i]));
 foreach (['min','max'] as $name) $group->addField(new CWidgetFieldTextBoxView($data['fields'][$name.$i]));
 $group->addField(new CWidgetFieldColorView($data['fields']['color'.$i]));
 $group->addField(new CWidgetFieldTextBoxView($data['fields']['thresholds'.$i]));
 $group->addField(new CWidgetFieldIntegerBoxView($data['fields']['decimals'.$i]));
 $group->addField(new CWidgetFieldSelectView($data['fields']['aggregate'.$i]));
 $form->addFieldset($group);
}
$form->addItem([new CLabel(_('Columns')),new CFormField((new CButton('lld-add', _('Add column')))->setAttribute('type','button')->setId('lld-add'))]);
$form->includeJsFile('widget.edit.js.php')->initFormJs('lld_widget_form.init();')->show();
