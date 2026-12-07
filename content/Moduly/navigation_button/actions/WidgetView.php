<?php declare(strict_types = 0);
namespace Modules\NavigationButton\Actions;
use CControllerDashboardWidgetView;
use CControllerResponseData;
use CUrlValidator;
class WidgetView extends CControllerDashboardWidgetView {
    protected function doAction(): void {
        $url = trim($this->fields_values['url']);
        $validator = new CUrlValidator(['schemes' => ['http', 'https']]);
        $valid = $validator->validate($url);
        // Do not allow browser-normalized control characters to disguise a URI scheme.
        $valid = $valid && !preg_match('/[\x00-\x20\x7f]/', $url) && strpos($url, '\\') === false;
        $name = $this->getInput('name', $this->widget->getDefaultName());
        $this->setResponse(new CControllerResponseData([
            'name' => $name,
            'label' => trim($name) !== '' ? $name : $this->widget->getDefaultName(),
            'url' => $valid ? $url : null,
            'button_color' => preg_match('/^[0-9a-f]{6}$/i', $this->fields_values['button_color'] ?? '')
                ? $this->fields_values['button_color'] : '0275B8',
            'text_color' => preg_match('/^[0-9a-f]{6}$/i', $this->fields_values['text_color'] ?? '')
                ? $this->fields_values['text_color'] : 'FFFFFF',
            'font_size' => max(8, min(96, (int) ($this->fields_values['font_size'] ?? 16))),
            'user' => ['debug_mode' => $this->getDebugMode()]
        ]));
    }
}
