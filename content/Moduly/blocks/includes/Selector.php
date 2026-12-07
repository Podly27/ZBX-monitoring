<?php declare(strict_types = 0);
namespace Modules\Blocks\Includes;
/** IDs stored as strings so templates, proxies and proxy groups need no widget FK type. */
class Selector extends \Zabbix\Widgets\Fields\CWidgetFieldMultiSelect {
    public const DEFAULT_VIEW = SelectorView::class;
    public function __construct(string $name, string $label, public string $object) {
        parent::__construct($name, $label);
        $this->setValidationRules(['type' => API_IDS]);
    }
    public function getValuesCaptions(): array {
        $ids = $this->getValue();
        if (!$ids) { return []; }
        [$service, $key] = match ($this->object) {
            'templates' => [\API::Template(), 'templateid'],
            'proxies' => [\API::Proxy(), 'proxyid'],
            'proxy_groups' => [\API::ProxyGroup(), 'proxy_groupid']
        };
        $rows = $service->get(['output' => [$key, 'name'], $key.'s' => $ids]);
        $captions = [];
        foreach ($rows as $row) { $captions[$row[$key]] = ['id' => $row[$key], 'name' => $row['name']]; }
        foreach ($ids as $id) {
            if (!isset($captions[$id])) { $captions[$id] = ['id' => $id, 'name' => _('Inaccessible object'), 'inaccessible' => true]; }
        }
        return array_values($captions);
    }
}
