const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
const classes = new Set();
const sandbox = {CWidget: class {isEditMode() {return this.edit;} getUpdateRequestData() {return {};}}};
vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(__dirname+'/../assets/js/class.widget.js','utf8')+';globalThis.Widget = CWidgetBlocks;',sandbox);
const widget = new sandbox.Widget();
widget._target = {classList:{add:x=>classes.add(x),toggle:(x,on)=>on?classes.add(x):classes.delete(x)}};
widget._body = {addEventListener(){}};
widget.onStart();
assert(classes.has('severity-blocks-view-mode'));
widget.edit = true; widget.onEdit();
assert(!classes.has('severity-blocks-view-mode'));
widget._blocks_path = '@filter';
assert.strictEqual(widget.getUpdateRequestData().blocks_path,'@filter');
// Run the same mode switching with and without the modern CWidgetForm class.
for (const modern of [false, true]) {
    let listener;
    const elements = {'.blocks-mode-group':[{style:{}}],'.blocks-mode-filter':[{style:{}}]};
    const mode = {value:'0',addEventListener:(type,fn)=>listener=fn};
    const form = {querySelector:()=>mode,querySelectorAll:selector=>elements[selector]};
    const editSandbox = {window:{}, document:{forms:{widget_dialogue_form:form}}};
    if (modern) {
        editSandbox.CWidgetForm = class {getForm() {return form;}};
    }
    vm.createContext(editSandbox);
    vm.runInContext(fs.readFileSync(__dirname+'/../views/widget.edit.js.php','utf8').replace('<?php ?>',''),editSandbox);
    editSandbox.window.widget_form.init();
    assert.strictEqual(elements['.blocks-mode-filter'][0].style.display,'none');
    mode.value='1'; listener();
    assert.strictEqual(elements['.blocks-mode-group'][0].style.display,'none');
    assert.strictEqual(elements['.blocks-mode-filter'][0].style.display,'');
    mode.value='0'; listener();
    assert.strictEqual(elements['.blocks-mode-group'][0].style.display,'');
    assert.strictEqual(elements['.blocks-mode-filter'][0].style.display,'none');
}
console.log('Header, request state and form switching on Zabbix 7.0 and 8.0: OK');
// Stored layout survives content refresh and clamps corrupt coordinates.
widget._fields = {tile_layout: JSON.stringify({'A|0':[2,3,5,6], 'B|0':[-5,-7,99,99]})};
const tiles = ['A|0','B|0','C|0'].map(key=>({dataset:{layoutKey:key},style:{}}));
const grid = {children:tiles,classList:{add(){},contains(){return false;}}};
widget._body.querySelector = ()=>grid;
widget._applyLayout();
assert.strictEqual(tiles[0].style.gridColumn,'21 / span 49');
assert.strictEqual(tiles[0].style.gridRow,'31 / span 57');
assert.strictEqual(tiles[1].style.gridColumn,'1 / span 120');
assert.strictEqual(tiles[1].style.gridRow,'1 / span 500');
widget._fields.tile_layout = 'broken';
widget._applyLayout();
assert.strictEqual(tiles[2].style.gridColumn,'81 / span 39');
console.log('Saved layouts, invalid JSON and coordinate bounds: OK');

widget._fields.tile_layout = JSON.stringify({_version:2, 'A|0':[21,31,49,57]});
widget._applyLayout();
assert.strictEqual(tiles[0].style.gridColumn,'22 / span 49');
assert.strictEqual(tiles[0].style.gridRow,'32 / span 57');
console.log('Fine grid and legacy migration: OK');
// Exercise whole-tile dragging, all eight resize directions and cancellation.
function gesture(startX, startY, dx, dy, cancel = false) {
    const listeners = {};
    let captured = false;
    const tile = {dataset:{layoutKey:'drag|0'},style:{gridColumn:'21 / span 40',gridRow:'31 / span 40'},
        parentElement:{clientWidth:1200},
        getBoundingClientRect:()=>({left:200,right:600,top:120,bottom:280,width:400,height:160}),
        setPointerCapture(){captured=true;},hasPointerCapture(){return captured;},releasePointerCapture(){captured=false;},
        addEventListener(type,fn){listeners[type]=fn;},removeEventListener(type){delete listeners[type];}};
    widget._fields = {tile_layout:'{"_version":2}'};
    widget._stopUpdating = ()=>{}; widget._startUpdating = ()=>{};
    const apply = widget._applyLayout;
    widget._applyLayout = ()=>{};
    widget._editTile({target:{closest:()=>tile},button:0,pointerId:1,clientX:startX,clientY:startY,
        preventDefault(){},stopPropagation(){}});
    listeners.pointermove({pointerId:1,clientX:startX+dx,clientY:startY+dy});
    listeners[cancel?'pointercancel':'pointerup']({pointerId:1});
    widget._applyLayout = apply;
    assert(!captured && !widget._blocks_dragging);
    return JSON.parse(widget._fields.tile_layout)['drag|0'];
}
for (const [px,py,expected] of [
    [400,200,[22,33,40,40]], // center moves
    [200,200,[22,30,38,40]], [600,200,[20,30,42,40]],
    [400,120,[20,33,40,37]], [400,280,[20,30,40,43]],
    [200,120,[22,33,38,37]], [600,120,[20,33,42,37]],
    [200,280,[22,30,38,43]], [600,280,[20,30,42,43]]
]) {
    assert.deepStrictEqual(gesture(px,py,20,12),expected);
}
assert.deepStrictEqual(gesture(200,120,-9999,-9999),[0,0,60,70]);
assert.deepStrictEqual(gesture(200,120,9999,9999),[50,50,10,20]);
assert.deepStrictEqual(gesture(400,200,20,12,true),[20,30,40,40]);
console.log('Center drag, eight resize directions, limits and cancellation: OK');
