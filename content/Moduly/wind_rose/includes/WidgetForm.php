<?php
namespace Modules\WindRose\Includes;
use CWidgetsData;
use Zabbix\Widgets\{CWidgetForm, CWidgetField};
use Zabbix\Widgets\Fields\{CWidgetFieldMultiSelectItem, CWidgetFieldTimePeriod, CWidgetFieldSelect, CWidgetFieldTextBox, CWidgetFieldIntegerBox};

class WidgetForm extends CWidgetForm {
    public function addFields(): self {
        return $this
            ->addField((new CWidgetFieldMultiSelectItem('speed_item', _('Wind speed item')))->setMultiple(false)->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK))
            ->addField((new CWidgetFieldMultiSelectItem('direction_item', _('Wind direction item (degrees)')))->setMultiple(false)->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK))
            ->addField((new CWidgetFieldTimePeriod('time_period', _('Time period')))->setDefault([
                CWidgetField::FOREIGN_REFERENCE_KEY => CWidgetField::createTypedReference(CWidgetField::REFERENCE_DASHBOARD, CWidgetsData::DATA_TYPE_TIME_PERIOD)
            ])->setDefaultPeriod(['from'=>'now-24h', 'to'=>'now'])->setFlags(CWidgetField::FLAG_NOT_EMPTY))
            ->addField((new CWidgetFieldSelect('speed_unit', _('Input speed unit'), [0=>'m/s', 1=>'km/h', 2=>'knots']))->setDefault(0))
            ->addField((new CWidgetFieldSelect('display_mode', _('Display mode'), [1=>_('Speed with fading history'),0=>_('Frequency (%)')]))->setDefault(1))
            ->addField((new CWidgetFieldSelect('range_mode', _('Speed range'), [0=>_('Automatic'),1=>_('Fixed maximum')]))->setDefault(0))
            ->addField((new CWidgetFieldTextBox('max_speed', _('Speed at outer edge (m/s)')))->setDefault('30'))
            ->addField((new CWidgetFieldIntegerBox('fade_minutes', _('Fading half-life (minutes)'), 1, 10080))->setDefault(60))
            ->addField((new CWidgetFieldSelect('sectors', _('Direction sectors'), [8=>'8', 16=>'16']))->setDefault(16))
            ->addField((new CWidgetFieldTextBox('bands', _('Speed boundaries (m/s, comma separated)')))->setDefault('4,6,10,15,20,25'))
            ->addField((new CWidgetFieldTextBox('calm', _('Calm threshold (m/s)')))->setDefault('0.5'))
            ->addField((new CWidgetFieldIntegerBox('tolerance', _('Maximum time difference (seconds)'), 0, 3600))->setDefault(60));
    }
    public function validate(bool $strict = false): array {
        $errors = parent::validate($strict);
        if ($errors) { return $errors; }
        try { WindRoseData::boundaries($this->getFieldValue('bands')); }
        catch (\InvalidArgumentException $e) { $errors[] = $e->getMessage(); }
        $max = $this->getFieldValue('max_speed');
        if (!is_numeric($max) || !is_finite((float)$max) || (float)$max <= 0 || (float)$max > 1000) {
            $errors[] = _('Outer-edge speed must be greater than 0 and at most 1000 m/s.');
        }
        $calm = $this->getFieldValue('calm');
        if (!is_numeric($calm) || !is_finite((float)$calm) || (float)$calm < 0 || (float)$calm > 1000) {
            $errors[] = _('Calm threshold must be a number between 0 and 1000.');
        }
        if ($this->getFieldValue('speed_item') === $this->getFieldValue('direction_item')) {
            $errors[] = _('Select different items for speed and direction.');
        }
        return $errors;
    }
}
