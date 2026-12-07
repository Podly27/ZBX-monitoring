<?php declare(strict_types = 0);
namespace Modules\Blocks\Includes;
class HostFilter {
    public static function options(array $fields): array {
        $groups = $fields['filter_groupids'] ?? [];
        $monitored = (int) ($fields['filter_monitored_by'] ?? -1);
        $proxyids = null; $proxy_groupids = null; $monitored_by = null;
        if ($monitored === 0) { $proxyids = 0; $proxy_groupids = 0; }
        elseif ($monitored === 1) {
            if (!empty($fields['filter_proxyids'])) { $proxyids = $fields['filter_proxyids']; }
            else { $monitored_by = 1; }
        }
        elseif ($monitored === 2) {
            if (!empty($fields['filter_proxy_groupids'])) { $proxy_groupids = $fields['filter_proxy_groupids']; }
            else { $monitored_by = 2; }
        }
        $options = ['output' => ['hostid'],
            'groupids' => $groups ? getSubGroups($groups) : null,
            'templateids' => ($fields['filter_templateids'] ?? []) ?: null,
            'proxyids' => $proxyids, 'proxy_groupids' => $proxy_groupids,
            'evaltype' => (int) ($fields['filter_evaltype'] ?? 0),
            'tags' => ($fields['filter_tags'] ?? []) ?: null, 'inheritedTags' => true,
            'search' => [], 'filter' => ['monitored_by' => $monitored_by,
                'port' => trim($fields['filter_port'] ?? '') ?: null,
                'status' => (int) ($fields['filter_status'] ?? -1) === -1 ? null : (int) $fields['filter_status']]];
        foreach (['name', 'dns', 'ip'] as $key) {
            $value = trim($fields['filter_'.$key] ?? '');
            $options['search'][$key] = $value === '' ? null : $value;
        }
        return $options;
    }
}
