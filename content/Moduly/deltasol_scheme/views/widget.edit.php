<?php
(new CWidgetFormView($data))
 ->addField(isset($data['fields']['hostid'])?new CWidgetFieldMultiSelectHostView($data['fields']['hostid']):null)
 ->addField(new CWidgetFieldSelectView($data['fields']['system_mode']))
 ->addField(new CWidgetFieldIntegerBoxView($data['fields']['stale_after']))
 ->show();
