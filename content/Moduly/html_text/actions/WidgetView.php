<?php

namespace Modules\HtmlText\Actions;

use CControllerDashboardWidgetView;
use CControllerResponseData;

class WidgetView extends CControllerDashboardWidgetView {
    protected function doAction(): void {
        $this->setResponse(new CControllerResponseData([
            'name' => $this->getInput('name', $this->widget->getName()),
            'html' => $this->fields_values['html'],
            'background_color' => $this->fields_values['background_color'],
            'text_color' => $this->fields_values['text_color'],
            'user' => ['debug_mode' => $this->getDebugMode()]
        ]));
    }
}
