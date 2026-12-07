<?php
require __DIR__.'/../includes/Hierarchy.php';
use Modules\Blocks\Includes\Hierarchy;
function check($value, $message) { if (!$value) { throw new Exception($message); } }
$nodes = Hierarchy::build('Site', [
    ['groupid' => '1', 'name' => 'Site'],
    ['groupid' => '2', 'name' => 'Site/Building/Rack'],
    ['groupid' => '3', 'name' => 'Site/Other'],
    ['groupid' => '4', 'name' => 'Site2/Hidden'],
    ['groupid' => '5', 'name' => 'Site/Building/Rack/Deep']
]);
check($nodes['Site']['ids'] === ['1','2','3','5'], 'Subtree boundary and aggregation');
check($nodes['Site']['direct_ids'] === ['1'], 'Direct memberships');
check($nodes['Site/Building']['ids'] === ['2','5'], 'Virtual intermediate group');
check(array_keys($nodes['Site']['children']) === ['Site/Building','Site/Other'], 'Immediate children only');
check($nodes['Site/Building/Rack/Deep']['children'] === [], 'Arbitrary depth leaf');
check(!isset($nodes['Site2/Hidden']), 'Sibling prefix must not match');
echo "Hierarchy: 6 checks passed\n";
