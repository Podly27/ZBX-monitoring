<?php
namespace Modules\LldTable\Includes;
use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\{CWidgetFieldMultiSelectHost,CWidgetFieldTextBox,CWidgetFieldIntegerBox,CWidgetFieldSelect,CWidgetFieldColor};
class WidgetForm extends CWidgetForm {
 public function addFields(): self {
  $this->addField((new CWidgetFieldMultiSelectHost('hostid', _('Host')))->setMultiple(false));
  $this->addField((new CWidgetFieldSelect('source', _('Column source'), [0=>_('Manual key patterns'),1=>_('Item prototypes from discovery rule'),2=>_('Selected template prototypes')]))->setDefault(2));
  $this->addField(new CWidgetFieldTextBox('selected_template', _('Template')));
  $this->addField(new CWidgetFieldTextBox('column_order', _('Column order')));
  $this->addField(new CWidgetFieldTextBox('rule', _('Discovery rule key (automatic source)')));
  $this->addField((new CWidgetFieldTextBox('macro', _('Row identity LLD macro (automatic source)')))->setDefault('{#MAC}'));
  $this->addField((new CWidgetFieldSelect('triggers', _('Show related triggers'), [0=>_('No'),1=>_('All'),2=>_('Problems only')]))->setDefault(1));
  $this->addField((new CWidgetFieldSelect('inactive', _('Inactive discovered rows'), [0=>_('Show grayed out'),1=>_('Hide'),2=>_('Show normally')]))->setDefault(0));
  $this->addField((new CWidgetFieldIntegerBox('limit', _('Maximum rows'), 1, 1000))->setDefault(100));
  $this->addField((new CWidgetFieldSelect('sort', _('Sort by'), [0=>_('Discovery identity'),1=>_('Column 1'),2=>_('Column 2'),3=>_('Column 3'),4=>_('Column 4'),5=>_('Column 5'),6=>_('Column 6')]))->setDefault(0));
  $this->addField((new CWidgetFieldSelect('direction', _('Sort order'), [0=>_('Ascending'),1=>_('Descending')]))->setDefault(0));
  $this->addField((new CWidgetFieldIntegerBox('hours', _('History period (hours)'), 1, 720))->setDefault(24));
  for ($i=1; $i<=6; $i++) {
   $this->addField(new CWidgetFieldTextBox('selection'.$i, _('Data')));
   $this->addField(new CWidgetFieldTextBox('label'.$i, _('Name')));
   $this->addField(new CWidgetFieldTextBox('key'.$i, _('Item key pattern ({#ID})')));
   $this->addField((new CWidgetFieldSelect('display'.$i, _('Display'), [0=>_('Value'),1=>_('Bar'),2=>_('Indicators'),3=>_('Sparkline')]))->setDefault(0));
   $this->addField((new CWidgetFieldSelect('aggregate'.$i, _('Aggregation function'), [0=>_('Last value'),1=>_('Minimum'),2=>_('Maximum'),3=>_('Average'),4=>_('Count'),5=>_('Sum'),6=>_('First'),7=>_('Last in period')]))->setDefault(0));
   $this->addField((new CWidgetFieldIntegerBox('decimals'.$i, _('Decimal places'), 0, 6))->setDefault(2));
   $this->addField(new CWidgetFieldTextBox('min'.$i, _('Minimum (optional)')));
   $this->addField(new CWidgetFieldTextBox('max'.$i, _('Maximum (optional)')));
   $this->addField((new CWidgetFieldColor('color'.$i, _('Base color')))->setDefault('4C9BDD'));
   $this->addField(new CWidgetFieldTextBox('thresholds'.$i, _('Thresholds')));
  }
  return $this;
 }
}
