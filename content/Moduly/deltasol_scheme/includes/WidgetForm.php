<?php
namespace Modules\DeltaSolScheme\Includes;
use Zabbix\Widgets\{CWidgetForm,CWidgetField};
use Zabbix\Widgets\Fields\{CWidgetFieldMultiSelectHost,CWidgetFieldMultiSelectOverrideHost,CWidgetFieldSelect,CWidgetFieldIntegerBox};
class WidgetForm extends CWidgetForm {
 public function addFields(): self {
  $modes=[0=>'Automaticky podle regulátoru'];foreach(Systems::NAMES as $id=>$name)$modes[$id]='Arr'.$id.' · '.$name;
  return $this->addField($this->isTemplateDashboard()?null:(new CWidgetFieldMultiSelectHost('hostid','Host DeltaSol'))->setMultiple(false)->setFlags(CWidgetField::FLAG_NOT_EMPTY|CWidgetField::FLAG_LABEL_ASTERISK))
   ->addField((new CWidgetFieldSelect('system_mode','Zapojení podle manuálu',$modes))->setDefault(0))
   ->addField((new CWidgetFieldIntegerBox('stale_after','Maximální stáří dat (s)',30,86400))->setDefault(180))
   ->addField(new CWidgetFieldMultiSelectOverrideHost());
 }
}
