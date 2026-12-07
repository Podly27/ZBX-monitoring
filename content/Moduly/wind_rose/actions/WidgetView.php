<?php
namespace Modules\WindRose\Actions;
use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;
use CRangeTimeParser;
use Modules\WindRose\Includes\WindRoseData;

class WidgetView extends CControllerDashboardWidgetView {
    private const LIMIT = 50000;
    protected function doAction(): void {
        $data = ['name'=>$this->getInput('name', $this->widget->getDefaultName()),
            'user'=>['debug_mode'=>$this->getDebugMode()], 'error'=>null];
        $v = $this->fields_values;
        $ids = [$v['speed_item'][0] ?? '', $v['direction_item'][0] ?? ''];
        $items = API::Item()->get(['itemids'=>$ids, 'output'=>['itemid','value_type','name','units'], 'webitems'=>true, 'preservekeys'=>true]);
        if (count($items) !== 2 || !isset($items[$ids[0]], $items[$ids[1]])) {
            $data['error'] = _('Select accessible speed and direction items.');
        }
        else {
            foreach ($items as $item) {
                if (!in_array((int)$item['value_type'], [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64], true)) {
                    $data['error'] = _('Wind speed and direction items must be numeric.');
                }
            }
        }
        if ($data['error'] === null) {
            $parser = new CRangeTimeParser();
            $parser->parse($v['time_period']['from']);
            $from = $parser->getDateTime(true)->getTimestamp();
            $parser->parse($v['time_period']['to']);
            $to = $parser->getDateTime(false)->getTimestamp();
            $rows = [];
            foreach ($ids as $index=>$id) {
                $padding = $index === 1 ? (int)$v['tolerance'] : 0;
                $rows[$index] = API::History()->get([
                    'history'=>(int)$items[$id]['value_type'], 'itemids'=>[$id],
                    'output'=>['clock','ns','value'], 'time_from'=>max(0,$from-$padding), 'time_till'=>$to+$padding,
                    'sortfield'=>['clock','ns'], 'sortorder'=>'ASC', 'limit'=>self::LIMIT+1
                ]);
            }
            if (count($rows[0]) > self::LIMIT || count($rows[1]) > self::LIMIT) {
                $data['error'] = _('The selected period contains more than 50000 samples per item. Select a shorter period.');
            }
            else {
                $data['boundaries'] = WindRoseData::boundaries($v['bands']);
                $data['rose'] = WindRoseData::aggregate($rows[0], $rows[1], $data['boundaries'], (int)$v['sectors'],
                    [1, 1/3.6, 0.5144444444][(int)$v['speed_unit']], (float)$v['calm'], (int)$v['tolerance']);
                $data['display_mode'] = (int)$v['display_mode'];
                $data['max_speed'] = (int)$v['range_mode'] === 0 ? 0.0 : (float)$v['max_speed'];
                $data['fade_minutes'] = (int)$v['fade_minutes'];
                $data['reference_time'] = $to;
                $data['period'] = $v['time_period']['from'].' → '.$v['time_period']['to'];
                if (!$data['rose']['total']) {
                    $data['error'] = _('No matching history samples in this period. Check items, history retention and time tolerance.');
                }
            }
        }
        $this->setResponse(new CControllerResponseData($data));
    }
}
