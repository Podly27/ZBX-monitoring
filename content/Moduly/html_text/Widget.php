<?php

namespace Modules\HtmlText;

use Zabbix\Core\CWidget;

class Widget extends CWidget {
    public function getDefaultName(): string {
        return _('HTML text');
    }
}
