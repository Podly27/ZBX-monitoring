const fs=require('fs'),assert=require('assert');
const source=fs.readFileSync(__dirname+'/clients.js','utf8');
function run(data,aliases={}) {return new Function('value',source.replace('{$AIRCUBE.CLIENT.ALIASES}',JSON.stringify(aliases)))(JSON.stringify(data));}
const sample={status:1,wifi_clients:2,clients:[{mac:'aa:bb:cc:dd:ee:ff',name:'dhcp',signal:-65,band:'5 GHz'},{mac:'00:11:22:33:44:55',name:'',signal:null}]};
let c=JSON.parse(run(sample,{'AA-BB-CC-DD-EE-FF':'Kuchyň'}));
assert.equal(c.find(c=>c.mac==='AA:BB:CC:DD:EE:FF').name,'Kuchyň');
assert.equal(c.find(c=>c.mac==='AA:BB:CC:DD:EE:FF').signal,-65);
assert.equal(c.find(c=>c.mac==='00:11:22:33:44:55').name,'00:11:22:33:44:55');
assert.equal(run({status:2,clients:[]}),null);
assert.equal(run({status:1,wifi_clients:null,clients:[]}),null);
assert.deepEqual(JSON.parse(run({status:1,wifi_clients:0,clients:[]})),[]);
assert.equal(JSON.parse(run(sample,{'aa:bb:cc:dd:ee:ff':'A "quote" \\ backslash\nnew line'})).find(c=>c.mac==='AA:BB:CC:DD:EE:FF').name,'A "quote" \\ backslash new line');
assert.equal(JSON.parse(run({...sample,clients:sample.clients.concat(sample.clients)})).length,2);
console.log('Client alias, identity, missing data, deduplication and escaping checks passed');
