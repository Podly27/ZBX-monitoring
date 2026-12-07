<?php
require __DIR__.(!class_exists(CColorPicker::class) ? '/compat70/widget.edit.php'
    : (!defined('SVG_GRAPH_INVERT_VALUES_OFF') ? '/compat74/widget.edit.php' : '/modern/widget.edit.php'));
