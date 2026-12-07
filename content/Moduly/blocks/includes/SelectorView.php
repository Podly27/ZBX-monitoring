<?php declare(strict_types = 0);
namespace Modules\Blocks\Includes;
class SelectorView extends \CWidgetFieldMultiSelectView {
    protected function getObjectName(): string { return $this->field->object; }
    protected function getObjectLabels(): array { return ['object' => $this->field->getLabel(), 'objects' => $this->field->getLabel()]; }
    protected function getPopupParameters(): array {
        $key = match ($this->field->object) { 'templates' => 'hostid', 'proxies' => 'proxyid', 'proxy_groups' => 'proxy_groupid' };
        return ['srctbl' => $this->field->object, 'srcfld1' => $key];
    }
}
