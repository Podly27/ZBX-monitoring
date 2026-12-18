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
            'margin_top' => $this->fields_values['margin_top'] ?? 12,
            'margin_right' => $this->fields_values['margin_right'] ?? 12,
            'margin_bottom' => $this->fields_values['margin_bottom'] ?? 12,
            'margin_left' => $this->fields_values['margin_left'] ?? 12,
            'user' => ['debug_mode' => $this->getDebugMode()]
        ]));
    }
}
