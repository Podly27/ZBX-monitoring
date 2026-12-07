<?php

namespace Modules\HtmlText\Includes;

use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\CWidgetFieldTextArea;
use Zabbix\Widgets\Fields\CWidgetFieldColor;

class WidgetForm extends CWidgetForm {
    public function addFields(): self {
        return $this->addField(
            (new CWidgetFieldTextArea('html', _('HTML')))
                ->setDefault('<h2>Monitoring</h2><p>Vlastní <strong>HTML text</strong>.</p>')
        )
        ->addField((new CWidgetFieldColor('background_color', 'Barva pozadí'))->allowInherited())
        ->addField((new CWidgetFieldColor('text_color', 'Barva textu'))->setDefault('000000'));
    }
}
