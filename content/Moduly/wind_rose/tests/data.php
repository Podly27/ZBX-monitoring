<?php
require dirname(__DIR__).'/includes/WindRoseData.php';
require dirname(__DIR__).'/includes/WindRoseRenderer.php';
use Modules\WindRose\Includes\WindRoseData as D;
use Modules\WindRose\Includes\WindRoseRenderer as R;
function row($clock,$value,$ns=0) { return ['clock'=>$clock,'value'=>$value,'ns'=>$ns]; }
$b = D::boundaries('4,6,10,15,20,25');
$r = D::aggregate([row(1,3),row(2,4),row(3,6),row(4,26),row(5,0),row(100,9),row(6,-1)],
    [row(1,359),row(2,0),row(3,90),row(4,360)],$b,16,1,0.5,0);
assert($r['counts'][0][0] === 1);
assert($r['counts'][0][1] === 1);
assert($r['counts'][4][2] === 1);
assert($r['counts'][0][6] === 1);
assert($r['calm'] === 1 && $r['unmatched'] === 1 && $r['invalid'] === 1 && $r['total'] === 5);
$r = D::aggregate([row(10,36)],[row(9,90),row(11,270)],$b,8,1/3.6,0.5,1);
assert($r['counts'][2][3] === 1); // nearest-time tie chooses earlier; km/h -> 10 m/s
$r = D::aggregate([row(1,5,900000000)],[row(1,90,0),row(2,180,0)],$b,8,1,0.5,1);
assert($r['counts'][4][1] === 1); // nanosecond precision picks closest direction
$r = D::aggregate([row(1,5)],[row(1,-1)],$b,16,1,0.5,1);
assert($r['total'] === 0 && $r['unmatched'] === 1);
$r = D::aggregate([row(1,0)],[],$b,16,1,0.5,1);
assert($r['calm'] === 1 && $r['total'] === 1);
assert(str_contains(R::svg($r,$b),'<svg'));
foreach (['4,4','-1,5','NaN','5,3','', '1001'] as $bad) {
    try { D::boundaries($bad); throw new Exception('Invalid boundaries accepted'); }
    catch (InvalidArgumentException $e) {}
}
$dom = new DOMDocument();
assert($dom->loadXML(R::svg(D::aggregate([row(1,8)],[row(1,315)],$b,16,1,0.5,0),$b)));
assert(!str_contains($dom->saveXML(),'NaN'));
echo "PASS: directions, wrapping, boundaries, unit conversion, matching tolerance, nanoseconds, calm, invalid data and SVG.\n";

$recent=D::aggregate([row(1000,3),row(4600,6)],[row(1000,90),row(4600,90)],$b,16,1,0.5,0);
assert(count($recent['samples'])===2);
assert(R::opacity(1000,4600,60)<R::opacity(4600,4600,60));
assert(abs(R::opacity(1000,4600,60)-0.45)<0.00001);
$doc=new DOMDocument();
assert($doc->loadXML(R::svg($recent,$b,1,30,60,4600)));
assert(str_contains($doc->saveXML(),'m/s</text>'));
assert(!str_contains($doc->saveXML(),'%</text>'));
$xp=new DOMXPath($doc);
assert($xp->query('//*[local-name()="path" and @class="wind-rose-speed-sample"]')->length===2);
// The outer edge is 6/30 of the radius, not the frequency maximum.
assert(str_contains($doc->saveXML(),'A 47.2 47.2'));
echo "PASS: speed radius, timestamp fading and non-overlapping trails.\n";

assert(R::automaticMaximum([['speed'=>3]])===4.0);
assert(R::automaticMaximum([['speed'=>0.03]])<1);
assert(R::automaticMaximum([])>0);
foreach ([0.001,0.1,0.5,1,3,9,30,99] as $speed) assert(R::automaticMaximum([['speed'=>$speed]]) >= $speed*1.1);
$auto=R::svg($recent,$b,1,0,60,4600);
assert(str_contains($auto,'8 m/s</text>'));
assert(!str_contains($auto,'30 m/s</text>'));
echo "PASS: dynamic speed range, headroom, weak wind and empty data.\n";
