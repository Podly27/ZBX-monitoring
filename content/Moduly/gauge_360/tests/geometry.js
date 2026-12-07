const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
const path = require('path');
const context = vm.createContext({});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../assets/js/class.svggauge.js'), 'utf8')
    + '\nglobalThis.geometry = Gauge360Geometry;', context);
const arc = (...args) => context.geometry.arc(...args);
assert.equal(arc(0, 0, 1, 0.2), '');
assert.equal(arc(0, 180, 0, 0.2), '');
for (let angle = 1; angle <= 360; angle++) {
    const p = arc(-angle/2, angle/2, 1, 0.2);
    assert(!p.includes('NaN') && !p.includes('Infinity'));
    assert.equal((p.match(/ A /g) || []).length, angle <= 180 ? 2 : 4);
    assert(p.endsWith(' Z'));
}
assert.equal((arc(-180, 180, 1, 1).match(/ A /g) || []).length, 2);
console.log('PASS: all angles 0–360, full circle split into semicircles, zero angle and zero inner radius.');
for (const span of [0,90,180,270,360]) {
    for (const origin of [0,180]) {
        for (const clockwise of [0,1]) {
            assert.equal(context.geometry.angle(-span/2,span,origin,clockwise),origin);
            assert.equal(context.geometry.angle(span/2,span,origin,clockwise),origin+(clockwise ? span : -span));
            for (const value of [0,90,180,270,360]) {
                const a = context.geometry.angle((value/360-0.5)*span,span,origin,clockwise);
                assert.equal(a,origin+(clockwise ? 1 : -1)*value/360*span);
            }
            const p = context.geometry.arc(-span/2,span/2,1,0.2,origin+(clockwise ? 1 : -1)*span/2,clockwise ? 1 : -1);
            assert(!p.includes('NaN'));
            if (span) {
                const first = p.split(' ').slice(1,3).map(Number);
                const radians=(origin+(clockwise ? span : -span)-90)*Math.PI/180;
                assert(Math.abs(first[0]-Math.cos(radians)) < 1e-10);
                assert(Math.abs(first[1]-(1+Math.sin(radians))) < 1e-10);
                assert.equal(Number(p.split(' ')[8]),clockwise ? 0 : 1);
            }
        }
    }
}
console.log('PASS: origin top/bottom, clockwise/counterclockwise, needle mapping and SVG sweep directions.');
