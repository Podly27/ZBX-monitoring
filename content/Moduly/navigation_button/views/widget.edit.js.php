<?php ?>
window.widget_colors_init = () => {
    if (typeof CWidgetForm !== 'undefined') return;
    const overlay = overlays_stack.getById('widget_properties');
    for (const input of document.forms.widget_dialogue_form.querySelectorAll('.color-picker input')) {
        jQuery(input).colorpicker({appendTo: '.overlay-dialogue-body', use_default: input.name === 'background_color'});
    }
    for (const event of ['overlay.reload', 'overlay.close']) {
        overlay.$dialogue[0].addEventListener(event, () => jQuery.colorpicker('hide'), {once: true});
    }
};
