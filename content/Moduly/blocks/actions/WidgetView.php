<?php declare(strict_types = 0);
namespace Modules\Blocks\Actions;
use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;
use Modules\Blocks\Includes\{Hierarchy, HostFilter};
class WidgetView extends CControllerDashboardWidgetView {
    protected function init(): void {
        parent::init();
        $this->addValidationRules(['blocks_path' => 'string', 'blocks_direct' => 'in 0,1']);
    }
    protected function doAction(): void {
        $data = ['name' => $this->getInput('name', $this->widget->getDefaultName()),
            'user' => ['debug_mode' => $this->getDebugMode()], 'tiles' => [], 'problems' => [],
            'crumbs' => [], 'error' => null, 'leaf' => false, 'total' => 0,
            'direct' => false, 'filter_mode' => (int) ($this->fields_values['mode'] ?? 0) === 1,
            'display_mode' => (int) ($this->fields_values['display_mode'] ?? 0), 'layout' => []];
        foreach (['title' => [0, 17], 'count' => [3, 30], 'severity' => [6, 14]] as $key => [$position, $size]) {
            $data['layout'][$key] = ['show' => (bool) ($this->fields_values[$key.'_show'] ?? 1),
                'position' => max(0, min(8, (int) ($this->fields_values[$key.'_position'] ?? $position))),
                'size' => max(8, min(120, (int) ($this->fields_values[$key.'_size'] ?? $size)))];
        }
        if ($data['filter_mode']) {
            $this->filterView($data);
            $this->setResponse(new CControllerResponseData($data));
            return;
        }
        $rootids = $this->fields_values['groupids'] ?? [];
        $roots = $rootids ? API::HostGroup()->get(['output' => ['name'], 'groupids' => $rootids]) : [];
        if (count($roots) !== 1) {
            $data['error'] = 'Vyberte jednu dostupnou hlavní skupinu v nastavení widgetu.';
        }
        else {
            $root = $roots[0]['name'];
            // API enforces permissions of the signed-in viewer for every request.
            $groups = API::HostGroup()->get(['output' => ['groupid', 'name'],
                'search' => ['name' => $root], 'startSearch' => true]);
            $nodes = Hierarchy::build($root, $groups);
            $path = $this->getInput('blocks_path', $root);
            if (!isset($nodes[$path])) { $path = $root; }
            $show_current = (bool) ($this->fields_values['show_current_group'] ?? 1);
            $show_empty = (bool) ($this->fields_values['show_empty_groups'] ?? 1);
            $direct = $show_current && (bool) $this->getInput('blocks_direct', 0);
            $data['path'] = $path;
            $data['direct'] = $direct;
            $crumb = $root;
            $data['crumbs'][] = ['path' => $root, 'label' => $root];
            if ($path !== $root) {
                foreach (explode('/', substr($path, strlen($root) + 1)) as $part) {
                    $crumb .= '/'.$part;
                    $data['crumbs'][] = ['path' => $crumb, 'label' => $part];
                }
            }
            $node = $nodes[$path];
            $data['leaf'] = $direct || !$node['children'];
            $scopes = [];
            if ($data['leaf']) { $scopes[] = ['path' => $path, 'ids' => $direct ? $node['direct_ids'] : $node['ids']]; }
            else {
                foreach ($node['children'] as $child => $label) {
                    $scopes[] = ['path' => $child, 'label' => $label, 'ids' => $nodes[$child]['ids'], 'direct' => false];
                }
                if ($show_current && $node['direct_ids']) {
                    $scopes[] = ['path' => $path, 'label' => 'Přímo v této skupině',
                        'ids' => $node['direct_ids'], 'direct' => true];
                }
            }
            foreach ($scopes as $scope) {
                // Empty means no accessible hosts anywhere in this scope, including descendants.
                // Healthy or disabled hosts still make a group non-empty.
                if (!$data['leaf'] && !$show_empty && (!$scope['ids'] || !(int) API::Host()->get([
                    'groupids' => $scope['ids'], 'countOutput' => true
                ]))) { continue; }
                [$total, $max_severity, $problems, $counts] = $this->getProblems(
                    ['groupids' => $scope['ids']], $data['leaf']);
                if ($data['leaf']) {
                    $data['problems'] = $problems;
                    $data['total'] = $total;
                    $this->addHosts($data);
                }
                else {
                    $data['tiles'][] = $scope + ['count' => $total,
                        'severity' => $max_severity, 'counts' => $counts];
                }
            }
        }
        $this->setResponse(new CControllerResponseData($data));
    }
    private function filterView(array &$data): void {
        // getSubGroups() changes the shared frontend API wrapper to HostGroup.
        // Select Host only after the options have been fully constructed.
        $options = HostFilter::options($this->fields_values);
        $hosts = API::Host()->get($options);
        if (!is_array($hosts)) {
            $data['error'] = 'Nepodařilo se načíst hosty podle filtru. Podrobnosti jsou ve zprávách Zabbixu.';
            return;
        }
        $hostids = array_column($hosts, 'hostid');
        $data['leaf'] = $this->getInput('blocks_path', '') === '@filter';
        $label = trim($this->fields_values['block_label'] ?? '');
        if ($label === '') { $label = $data['name']; }
        [$total, $severity, $problems, $counts] = $this->getProblems(['hostids' => $hostids], $data['leaf']);
        if ($data['leaf']) {
            $data['crumbs'] = [['path' => '', 'label' => $label]];
            $data['total'] = $total;
            $data['problems'] = $problems;
            $this->addHosts($data);
        }
        else {
            $data['tiles'][] = ['path' => '@filter', 'label' => $label, 'direct' => false,
                'count' => $total, 'severity' => $severity, 'counts' => $counts];
        }
    }
    private function getProblems(array $scope, bool $list): array {
        // Empty matches must never turn into an unrestricted API request.
        if (!reset($scope)) { return [0, -1, [], array_fill(0, 6, 0)]; }
        $triggers = API::Trigger()->get($scope + ['output' => ['triggerid'], 'monitored' => true]);
        if (!$triggers) { return [0, -1, [], array_fill(0, 6, 0)]; }
        $options = $scope + ['objectids' => array_column($triggers, 'triggerid'), 'recent' => false,
            'suppressed' => empty($this->fields_values['show_suppressed']) ? false : null];
        if (!empty($this->fields_values['problem_tags'])) {
            $options['tags'] = $this->fields_values['problem_tags'];
            $options['evaltype'] = 0;
        }
        $counts = array_fill(0, 6, 0);
        $total = 0; $max_severity = -1; $problems = [];
        for ($severity = 5; $severity >= 0; $severity--) {
            $severity_options = $options + ['severities' => [$severity]];
            $count = (int) API::Problem()->get($severity_options + ['countOutput' => true]);
            $counts[$severity] = $count;
            $total += $count;
            if (!$count) { continue; }
            if ($max_severity === -1) { $max_severity = $severity; }
            if ($list && count($problems) < 100) {
                $problems = array_merge($problems, API::Problem()->get($severity_options + [
                    'output' => ['eventid', 'objectid', 'name', 'severity', 'clock'],
                    'sortfield' => 'eventid', 'sortorder' => 'DESC', 'limit' => 100 - count($problems)]));
            }
        }
        return [$total, $max_severity, $problems, $counts];
    }
    private function addHosts(array &$data): void {
        $triggerids = array_unique(array_column($data['problems'], 'objectid'));
        $details = $triggerids ? API::Trigger()->get(['output' => ['triggerid'],
            'triggerids' => $triggerids, 'selectHosts' => ['name'], 'preservekeys' => true]) : [];
        foreach ($data['problems'] as &$problem) {
            $problem['hosts'] = implode(', ', array_column($details[$problem['objectid']]['hosts'] ?? [], 'name'));
        }
        unset($problem);
    }

}
