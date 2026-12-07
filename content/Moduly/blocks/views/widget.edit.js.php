<?php ?>
// Keep the modern dialog lifecycle, with a standalone form adapter for Zabbix 7.0.
window.widget_form = new class extends (typeof CWidgetForm === 'undefined'
    ? class {getForm() {return document.forms['widget_dialogue_form'];}}
    : CWidgetForm) {
    init() {
        const form = this.getForm();
        const mode = form.querySelector('[name="mode"]');
        const update = () => {
            const filter = Number(mode.value) === 1;
            for (const element of form.querySelectorAll('.blocks-mode-group')) {
                element.style.display = filter ? 'none' : '';
            }
            for (const element of form.querySelectorAll('.blocks-mode-filter')) {
                element.style.display = filter ? '' : 'none';
            }
        };
        mode.addEventListener('change', update);
        update();
    }
};
