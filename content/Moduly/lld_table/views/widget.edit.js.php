<?php ?>
window.lld_widget_form = new class extends CWidgetForm {
 async init() {
  const form=this.getForm();
  const input=name=>form.querySelector(`[name="${name}"]`);
  const template=input('selected_template'), order=input('column_order');
  if (!template || !order) { this.ready(); return; }
  const row=el=>el && el.closest('.form-field');
  const changed=el=>{el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));};
  function showField(el,show) {
   const field=row(el); if (!field) return;
   field.hidden=!show;
   if (field.previousElementSibling && field.previousElementSibling.tagName==='LABEL') field.previousElementSibling.hidden=!show;
  }
  order.type='hidden'; showField(order,false);
  const templateSelect=document.createElement('select'); templateSelect.className='lld-template-select';
  template.type='hidden'; template.parentElement.append(templateSelect);
  const selections=[];
  for (let i=1;i<=6;i++) {
   const field=input('selection'+i), group=form.querySelector('#lld-column-'+i); if (!field || !group) continue;
   field.type='hidden';
   const type=document.createElement('select');
   for (const [value,label] of [['','—'],['item','Item'],['trigger','Trigger']]) type.add(new Option(label,value));
   const object=document.createElement('select');
   const sourceControls=document.createElement('div');sourceControls.className='lld-source-controls';
   sourceControls.append(type,object);field.parentElement.append(sourceControls);
   type.value=field.value.split(':')[0]||'';
   const threshold=input('thresholds'+i), thresholdEditor=document.createElement('div');
   thresholdEditor.className='lld-thresholds';
   if (threshold) {threshold.type='hidden';threshold.parentElement.append(thresholdEditor);}
   const active=!!(field.value || (input('key'+i)||{}).value || (input('label'+i)||{}).value);
   group.hidden=true;
   selections.push({i,field,group,type,object,active,threshold,thresholdEditor});
  }
  let sequence=[...new Set(order.value.split(',').map(Number).filter(x=>x>=1 && x<=6).concat([1,2,3,4,5,6]))];
  const originalParent=selections.length ? selections[0].group.parentElement : null;
  const originalAdd=form.querySelector('#lld-add');
  const container=originalAdd?.parentElement;
  if (!container) { this.ready(); return; }
  originalAdd.hidden=true;
  const style=document.createElement('style');
  style.textContent=`
   .form-field select.lld-template-select,.form-field .lld-source-controls select{padding-left:5px}
   .lld-columns-list{width:100%;border:1px solid #dfe4e7;border-collapse:collapse;margin-bottom:8px}
   .lld-columns-list th,.lld-columns-list td{padding:7px 9px;text-align:left;vertical-align:middle}
   .lld-columns-list th{font-weight:normal;color:#768d99}
   .lld-columns-list td:last-child{white-space:nowrap;width:1%}
   .lld-columns-list button,.lld-add-link{border:0;background:none;color:#0072b5;cursor:pointer;text-decoration:underline;padding:2px 4px;font:inherit}
   .lld-columns-list .lld-drag{cursor:grab;color:#9badb5;padding-right:10px;font-size:17px}
   .lld-column-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1100;display:flex;align-items:center;justify-content:center;padding:15px}
   .lld-column-backdrop[hidden]{display:none}
   .lld-column-modal{background:#fff;border:1px solid #c6d0d5;border-radius:4px;box-shadow:0 6px 25px rgba(0,0,0,.25);width:min(760px,95vw);max-height:min(90vh,850px);display:flex;flex-direction:column}
   .lld-column-modal h2{font-size:20px;margin:0;padding:16px 20px;border-bottom:1px solid #dfe4e7}
   .lld-column-content{overflow:auto;padding:20px 24px}
   .lld-column-content fieldset{display:grid;grid-template-columns:150px minmax(0,1fr);gap:10px 16px;align-items:center;border:0;margin:0;padding:0}
   .lld-column-content fieldset>legend,.lld-column-content .lld-up,.lld-column-content .lld-down,.lld-column-content .lld-delete{display:none}
   .lld-column-content fieldset>label{text-align:right;padding-top:0}.lld-column-content .form-field{min-width:0}.lld-column-content input[type=text]{max-width:100%;box-sizing:border-box}.lld-source-controls{display:flex;align-items:center;gap:10px;max-width:100%}.lld-source-controls select:first-child{flex:0 0 125px;width:125px}.lld-source-controls select:last-child{flex:1 1 0;min-width:0;width:100%}@media(max-width:600px){.lld-column-content{padding:16px}.lld-column-content fieldset{grid-template-columns:1fr;gap:5px}.lld-column-content fieldset>label{text-align:left}.lld-source-controls{flex-wrap:wrap}.lld-source-controls select:last-child{flex-basis:100%}}
   .lld-thresholds{border:1px solid #dfe4e7;padding:8px;min-width:0}.lld-threshold-row{display:flex;align-items:center;gap:7px;margin-bottom:6px}.lld-threshold-row input[type=text]{width:120px}.lld-threshold-row input[type=color]{width:36px;height:30px;padding:1px}.lld-threshold-row button,.lld-thresholds>a{border:0;background:none;color:#0072b5;text-decoration:underline;cursor:pointer;font:inherit}
   .lld-column-footer{display:flex;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #dfe4e7}
  `; form.append(style);
  const table=document.createElement('table'); table.className='lld-columns-list';
  const head=document.createElement('thead'), hr=document.createElement('tr');
  for (const title of ['Name','Data','Actions']) {const th=document.createElement('th');th.textContent=title;hr.append(th);}
  head.append(hr);const body=document.createElement('tbody');table.append(head,body);container.append(table);
  const add=document.createElement('button');add.type='button';add.className='lld-add-link';add.textContent='Add';container.append(add);
  const backdrop=document.createElement('div');backdrop.className='lld-column-backdrop';backdrop.hidden=true;
  const modal=document.createElement('div');modal.className='lld-column-modal';const outer=form.closest('.overlay-dialogue');if(outer) modal.style.backgroundColor=getComputedStyle(outer).backgroundColor;modal.style.color=getComputedStyle(form).color;modal.setAttribute('role','dialog');modal.setAttribute('aria-modal','true');modal.setAttribute('aria-labelledby','lld-column-title');
  const heading=document.createElement('h2');heading.id='lld-column-title';
  const content=document.createElement('div');content.className='lld-column-content';
  const footer=document.createElement('div');footer.className='lld-column-footer';
  const accept=document.createElement('button');accept.type='button';accept.className='btn';accept.textContent='Update';
  const cancel=document.createElement('button');cancel.type='button';cancel.className='btn-alt';cancel.textContent='Cancel';
  footer.append(accept,cancel);modal.append(heading,content,footer);backdrop.append(modal);form.append(backdrop);
  let options={items:[],triggers:[]}, request=0, editing=null, snapshot=null, dragging=null;
  const sourceSelect=form.querySelector('z-select[name="source"]');
  const mode=()=>sourceSelect ? String(sourceSelect.value) : '0';
  function sync() { order.value=sequence.join(',');changed(order); }
  function populate(s) {
   const current=s.field.value.split(':');
   const list=s.type.value==='item' ? options.items : s.type.value==='trigger' ? options.triggers : [];
   s.object.replaceChildren(new Option('— Select —',''));
   for (const obj of list) {
    const id=String(obj.itemid||obj.triggerid), rule=obj.discoveryRule?.name||'';
    s.object.add(new Option((obj.name||obj.description)+' · '+rule,id));
   }
   if (current[0]===s.type.value && current[1]) {
    if (![...s.object.options].some(option=>option.value===current[1])) s.object.add(new Option('Unavailable ('+current[1]+')',current[1]));
    s.object.value=current[1];
   }
  }
  function save(s) {
   s.field.value=s.type.value && s.object.value ? s.type.value+':'+s.object.value : '';
   changed(s.field);
  }
  function applyVisibility() {
   showField(template, mode()==='2');
   for (const name of ['rule','macro']) showField(input(name),mode()==='1');
   showField(form.querySelector('z-select[name="triggers"]'),mode()!=='2');
   for (const s of selections) {
    showField(s.field,mode()==='2');showField(input('key'+s.i),mode()==='0');
    const metric=mode()!=='2' || s.type.value!=='trigger';
    for (const name of ['display','aggregate','decimals','min','max','thresholds','color']) showField(input(name+s.i),metric);
   }
  }
  function selectedLabel(s) {
   if (mode()==='2') {
    const option=s.object.selectedOptions[0];
    return option && option.value ? option.textContent : (s.field.value ? s.field.value : '—');
   }
   return (input('key'+s.i)||{}).value || (mode()==='1' ? 'Automatic LLD' : '—');
  }
  function redraw() {
   body.replaceChildren();
   for (const id of sequence) {
    const s=selections.find(x=>x.i===id); if (!s || !s.active) continue;
    const tr=document.createElement('tr');tr.draggable=true;tr.dataset.column=String(id);
    const name=document.createElement('td'), data=document.createElement('td'), actions=document.createElement('td');
    const handle=document.createElement('span');handle.className='lld-drag drag-icon';handle.title='Drag to reorder';name.append(handle,document.createTextNode((input('label'+id)||{}).value || selectedLabel(s)));
    data.textContent=(mode()==='2' && s.type.value==='trigger' ? 'Trigger · ' : '')+selectedLabel(s);
    const edit=document.createElement('button');edit.type='button';edit.className='btn-link';edit.textContent='Edit';edit.addEventListener('click',()=>open(s,false));
    const remove=document.createElement('button');remove.type='button';remove.className='btn-link';remove.textContent='Remove';remove.addEventListener('click',()=>clear(s));
    actions.append(edit,remove);tr.append(name,data,actions);body.append(tr);
    tr.addEventListener('dragstart',e=>{dragging=id;e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',String(id));});
    tr.addEventListener('dragover',e=>{e.preventDefault();e.dataTransfer.dropEffect='move';});
    tr.addEventListener('drop',e=>{e.preventDefault();if(dragging===null||dragging===id)return;sequence=sequence.filter(x=>x!==dragging);sequence.splice(sequence.indexOf(id),0,dragging);dragging=null;sync();redraw();});
    tr.addEventListener('dragend',()=>{dragging=null;});
   }
   add.disabled=selections.every(s=>s.active);
  }
  function clear(s) {
   s.active=false;s.field.value='';changed(s.field);
   for (const name of ['key','label','min','max','thresholds']) {const el=input(name+s.i);if(el){el.value='';changed(el);}}
   s.type.value='';populate(s);redraw();
  }
  function renderThresholds(s) {
   const editor=s.thresholdEditor;editor.replaceChildren();
   const list=document.createElement('div');editor.append(list);
   function update() {
    const values=[];
    for (const r of list.children) {
     const value=r.querySelector('input[type=text]').value.trim(), color=r.querySelector('input[type=color]').value.slice(1).toUpperCase();
     if (value) values.push(value+':'+color);
    }
    s.threshold.value=values.join(',');changed(s.threshold);
   }
   function append(value,color) {
    const r=document.createElement('div');r.className='lld-threshold-row';
    const number=document.createElement('input');number.type='text';number.value=value;number.placeholder='Value';
    const picker=document.createElement('input');picker.type='color';picker.value=/^[0-9A-Fa-f]{6}$/.test(color)?'#'+color:'#E65660';picker.setAttribute('aria-label','Threshold color');
    const remove=document.createElement('button');remove.type='button';remove.textContent='Remove';remove.addEventListener('click',()=>{r.remove();update();});
    number.addEventListener('input',update);picker.addEventListener('input',update);r.append(picker,number,remove);list.append(r);
   }
   for (const spec of (s.threshold.value||'').split(',')) {const m=spec.trim().match(/^([^:]+):#?([0-9A-Fa-f]{6})$/);if(m)append(m[1],m[2]);}
   const addThreshold=document.createElement('a');addThreshold.href='#';addThreshold.textContent='Add';addThreshold.addEventListener('click',e=>{e.preventDefault();append('','E65660');});editor.append(addThreshold);
  }
  function open(s,isNew) {
   editing={s,isNew}; snapshot=[];
   for (const el of s.group.querySelectorAll('input[name], z-select[name]')) snapshot.push([el,el.value]);
   for (const picker of s.group.querySelectorAll('z-color-picker')) snapshot.push([picker,picker.color,'color']);
   snapshot.push([s.type,s.type.value],[s.object,s.object.value]);
   const selected=s.field.value.split(':');
   if (selected[0]==='item' || selected[0]==='trigger') {s.type.value=selected[0];populate(s);}
   renderThresholds(s);
   heading.textContent=isNew?'Add column':'Edit column';accept.textContent=isNew?'Add':'Update';
   s.group.hidden=false;s.group.classList.remove('collapsed');content.append(s.group);
   backdrop.hidden=false;applyVisibility();
   const label=input('label'+s.i);if(label) label.focus();
  }
  function close(restore) {
   if (!editing) return;
   const s=editing.s;
   if (restore) {
    for (const [el,value,property] of snapshot) {if (property==='color') el.color=value; else el.value=value;changed(el);}
   }
   s.group.hidden=true;if(originalParent)originalParent.append(s.group);
   backdrop.hidden=true;editing=null;snapshot=null;applyVisibility();redraw();
  }
  accept.addEventListener('click',()=>{
   if (!editing) return;const s=editing.s;
   if (mode()==='2' && !s.field.value) {s.object.focus();return;}
   if (mode()==='0' && !(input('key'+s.i)||{}).value.trim()) {input('key'+s.i)?.focus();return;}
   s.active=true;close(false);
  });
  cancel.addEventListener('click',()=>close(true));
  backdrop.addEventListener('click',e=>{if(e.target===backdrop)close(true);});
  backdrop.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close(true);}});
  add.addEventListener('click',()=>{const s=sequence.map(i=>selections.find(x=>x.i===i)).find(x=>x&&!x.active);if(s)open(s,true);});
  if (sourceSelect) sourceSelect.addEventListener('change',()=>{applyVisibility();redraw();});
  for (const s of selections) {
   s.type.addEventListener('change',()=>{s.field.value='';populate(s);save(s);applyVisibility();});
   s.object.addEventListener('change',()=>save(s));
  }
  async function loadObjects() {
   const current=++request;options={items:[],triggers:[]};
   if (template.value) {
    const response=await fetch('zabbix.php?action=widget.lld_table.options&templateid='+encodeURIComponent(template.value),{credentials:'same-origin'});
    if (!response.ok) throw new Error('Could not load prototypes.');
    const data=await response.json();if(current!==request)return;options={items:data.items||[],triggers:data.triggers||[]};
   }
   selections.forEach(populate);redraw();
  }
  templateSelect.addEventListener('change',async()=>{
   if (sourceSelect && templateSelect.value) {sourceSelect.value='2';sourceSelect.dispatchEvent(new Event('change',{bubbles:true}));}
   template.value=templateSelect.value;changed(template);
   for (const s of selections) {s.field.value='';changed(s.field);}
   try {await loadObjects();}catch(e){alert(e.message);}
  });
  try {
   const response=await fetch('zabbix.php?action=widget.lld_table.options',{credentials:'same-origin'});
   if(!response.ok)throw new Error('Could not load templates.');
   const data=await response.json();templateSelect.add(new Option('— Select template —',''));
   for(const t of data.templates||[])templateSelect.add(new Option(t.name,t.templateid));
   templateSelect.value=template.value;await loadObjects();
  } catch(e) {const msg=document.createElement('span');msg.textContent=e.message;template.parentElement.append(msg);}
  applyVisibility();redraw();this.ready();
 }
};
