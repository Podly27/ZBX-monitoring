<?php declare(strict_types = 0);
namespace Modules\NavigationButton;
use Zabbix\Core\CWidget;
class Widget extends CWidget {
    public function getDefaultName(): string {
        return 'URL Button';
    }
}
