<?php declare(strict_types = 0);
namespace Modules\Blocks\Includes;
/** Build virtual intermediate nodes too, e.g. A/B may be absent while A/B/C exists. */
class Hierarchy {
    public static function build(string $root, array $groups): array {
        $nodes = [$root => ['ids' => [], 'direct_ids' => [], 'children' => []]];
        foreach ($groups as $group) {
            $name = $group['name'];
            if ($name !== $root && strpos($name, $root.'/') !== 0) { continue; }
            $path = $root;
            $paths = [$root];
            if ($name !== $root) {
                foreach (explode('/', substr($name, strlen($root) + 1)) as $part) {
                    $parent = $path;
                    $path .= '/'.$part;
                    if (!isset($nodes[$path])) {
                        $nodes[$path] = ['ids' => [], 'direct_ids' => [], 'children' => []];
                    }
                    $nodes[$parent]['children'][$path] = $part;
                    $paths[] = $path;
                }
            }
            $nodes[$name]['direct_ids'][] = $group['groupid'];
            foreach ($paths as $path) { $nodes[$path]['ids'][] = $group['groupid']; }
        }
        foreach ($nodes as &$node) { asort($node['children'], SORT_NATURAL | SORT_FLAG_CASE); }
        unset($node);
        return $nodes;
    }
}
