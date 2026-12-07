<?php declare(strict_types = 0);
namespace Modules\Blocks\Includes;
use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\{CWidgetFieldMultiSelectGroup, CWidgetFieldCheckBox,
    CWidgetFieldTextBox, CWidgetFieldSelect, CWidgetFieldIntegerBox, CWidgetFieldTags};
class WidgetForm extends CWidgetForm {
    public function addFields(): self {
        $this->addField((new CWidgetFieldSelect('display_mode', 'Legenda barev', [0 => 'Nezobrazovat', 1 => 'Zobrazit samostatný blok OK až Disaster']))->setDefault(0))
            ->addField(new CWidgetFieldTextBox('tile_layout', 'Rozložení bloků (JSON; prázdné = automaticky)'))
            ->addField((new CWidgetFieldSelect('mode', 'Režim', [0 => 'Skupiny – procházení hierarchie', 1 => 'Filtr hostů – jeden blok']))->setDefault(0))
            ->addField((new CWidgetFieldMultiSelectGroup('groupids', 'Hlavní skupina hostů (skupinový režim)'))->setMultiple(false))
            ->addField((new CWidgetFieldCheckBox('show_current_group', 'Zobrazit dlaždici přímo v této skupině'))->setDefault(1))
            ->addField((new CWidgetFieldCheckBox('show_empty_groups', 'Zobrazit prázdné skupiny hostů'))->setDefault(1))
            ->addField(new CWidgetFieldTextBox('block_label', 'Popis bloku (filtrový režim)'))
            ->addField(new CWidgetFieldMultiSelectGroup('filter_groupids', 'Filtr: skupiny hostů'))
            ->addField(new Selector('filter_templateids', 'Filtr: šablony', 'templates'))
            ->addField(new CWidgetFieldTextBox('filter_name', 'Filtr: název hosta'))
            ->addField(new CWidgetFieldTextBox('filter_dns', 'Filtr: DNS'))
            ->addField(new CWidgetFieldTextBox('filter_ip', 'Filtr: IP'))
            ->addField(new CWidgetFieldTextBox('filter_port', 'Filtr: port'))
            ->addField((new CWidgetFieldSelect('filter_status', 'Filtr: stav hosta', [-1 => 'Libovolný', 0 => 'Povolený', 1 => 'Zakázaný']))->setDefault(-1))
            ->addField((new CWidgetFieldSelect('filter_monitored_by', 'Filtr: monitorován přes', [-1 => 'Libovolně', 0 => 'Server', 1 => 'Proxy', 2 => 'Skupinu proxy']))->setDefault(-1))
            ->addField(new Selector('filter_proxyids', 'Filtr: proxy', 'proxies'))
            ->addField(new Selector('filter_proxy_groupids', 'Filtr: skupiny proxy', 'proxy_groups'))
            ->addField((new CWidgetFieldSelect('filter_evaltype', 'Filtr: spojení tagů hostů', [0 => 'And/Or', 2 => 'Or']))->setDefault(0))
            ->addField(new CWidgetFieldTags('filter_tags', 'Filtr: tagy hostů'))
            ->addField(new CWidgetFieldTags('problem_tags', 'Filtr: tagy problémů'))
            ->addField(new CWidgetFieldCheckBox('show_suppressed', 'Zahrnout potlačené problémy'));
        $positions = [0 => 'Nahoře vlevo', 1 => 'Nahoře uprostřed', 2 => 'Nahoře vpravo',
            3 => 'Uprostřed vlevo', 4 => 'Uprostřed', 5 => 'Uprostřed vpravo',
            6 => 'Dole vlevo', 7 => 'Dole uprostřed', 8 => 'Dole vpravo'];
        foreach (['title' => ['Skupina / popis', 0, 17], 'count' => ['Počet problémů', 3, 30], 'severity' => ['Závažnost', 6, 14]] as $key => [$label, $position, $size]) {
            $this->addField((new CWidgetFieldCheckBox($key.'_show', $label.': zobrazit'))->setDefault(1))
                ->addField((new CWidgetFieldSelect($key.'_position', $label.': umístění', $positions))->setDefault($position))
                ->addField((new CWidgetFieldIntegerBox($key.'_size', $label.': velikost písma (px)', 8, 120))->setDefault($size));
        }
        return $this;
    }
    public function validate(bool $strict = false): array {
        $errors = parent::validate($strict);
        if ($strict && (int) $this->getFieldValue('mode') === 0 && count($this->getFieldValue('groupids')) !== 1) {
            $errors[] = 'Ve skupinovém režimu vyberte jednu hlavní skupinu hostů.';
        }
        return $errors;
    }
}
