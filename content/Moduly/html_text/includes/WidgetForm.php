<?php

namespace Modules\HtmlText\Includes;

use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\CWidgetFieldTextArea;
use Zabbix\Widgets\Fields\CWidgetFieldColor;
use Zabbix\Widgets\Fields\CWidgetFieldIntegerBox;

class WidgetForm extends CWidgetForm {
    public function addFields(): self {
        return $this->addField(
            (new CWidgetFieldTextArea('html', _('HTML')))
                ->setDefault('<h2>Monitoring</h2><p>Vlastní <strong>HTML text</strong>.</p>')
        )
        ->addField((new CWidgetFieldColor('background_color', 'Barva pozadí'))->allowInherited())
        ->addField((new CWidgetFieldColor('text_color', 'Barva textu'))->setDefault('000000'))
        ->addField((new CWidgetFieldIntegerBox('margin_top', 'Okraj nahoře (px)', 0, 500))->setDefault(12))
        ->addField((new CWidgetFieldIntegerBox('margin_right', 'Okraj vpravo (px)', 0, 500))->setDefault(12))
        ->addField((new CWidgetFieldIntegerBox('margin_bottom', 'Okraj dole (px)', 0, 500))->setDefault(12))
        ->addField((new CWidgetFieldIntegerBox('margin_left', 'Okraj vlevo (px)', 0, 500))->setDefault(12));
    }
}
