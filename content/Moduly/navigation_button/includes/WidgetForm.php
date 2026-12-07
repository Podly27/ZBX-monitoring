<?php declare(strict_types = 0);
namespace Modules\NavigationButton\Includes;
use Zabbix\Widgets\{CWidgetField, CWidgetForm};
use Zabbix\Widgets\Fields\{CWidgetFieldUrl, CWidgetFieldColor, CWidgetFieldIntegerBox};
class WidgetForm extends CWidgetForm {
    public function addFields(): self {
        return $this->addField(
            (new CWidgetFieldUrl('url', 'URL adresa'))
                ->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
                ->setMaxLength(2048)
        )
        ->addField((new CWidgetFieldColor('button_color', 'Barva tlačítka'))->setDefault('0275B8'))
        ->addField((new CWidgetFieldColor('text_color', 'Barva textu'))->setDefault('FFFFFF'))
        ->addField((new CWidgetFieldIntegerBox('font_size', 'Velikost textu (px)', 8, 96))->setDefault(16));
    }
}
