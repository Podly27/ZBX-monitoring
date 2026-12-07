<?php
namespace Modules\TemperatureGraph\Includes;

trait TemperaturePaint {
    private string $temperature_paint = '';

    public function setTemperaturePaint(string $paint): self {
        $this->temperature_paint = $paint;
        return $this;
    }

    public function makeStyles(): array {
        $styles = parent::makeStyles();
        foreach ($styles as &$properties) {
            foreach (['stroke', 'fill'] as $property) {
                if (isset($properties[$property]) && preg_match('/^#[0-9a-f]{6}$/i', $properties[$property])) {
                    $properties[$property] = $this->temperature_paint;
                }
            }
        }
        unset($properties);
        return $styles;
    }
}
