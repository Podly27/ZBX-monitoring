<?php
namespace Modules\WindRose;
use Zabbix\Core\CWidget;
class Widget extends CWidget {
    public function getDefaultName(): string { return _('Wind rose'); }
}
