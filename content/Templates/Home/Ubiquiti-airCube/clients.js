// Zabbix preprocessing: JSON object macro, evaluated in an isolated preprocessing script.
var aliases = {$AIRCUBE.CLIENT.ALIASES};
if (!aliases || typeof aliases !== 'object' || Array.isArray(aliases)) {
    throw 'AIRCUBE.CLIENT.ALIASES must be a JSON object';
}
var data = JSON.parse(value);
// A failed collection must not mark every client as lost.
if (data.status !== 1 || data.wifi_clients === null || !Array.isArray(data.clients)) return null;
function mac(value) { return String(value || '').replace(/[^0-9a-f]/gi, '').toUpperCase(); }
var names = {};
Object.keys(aliases).forEach(function(key) {
    var id = mac(key);
    if (id.length === 12 && typeof aliases[key] === 'string' && aliases[key].trim()) {
        names[id] = aliases[key].trim().replace(/[\r\n\t]/g, ' ');
    }
});
var seen = {}, clients = [];
data.clients.forEach(function(client) {
    var id = mac(client.mac);
    if (id.length !== 12 || seen[id]) return;
    seen[id] = true;
    var address = id.match(/../g).join(':');
    clients.push({mac:address, name:names[id] || client.name || address,
        ip:client.ip || '', band:client.band || '', signal:client.signal});
});
clients.sort(function(a,b) { return a.name < b.name ? -1 : a.name > b.name ? 1 : 0; });
return JSON.stringify(clients);
