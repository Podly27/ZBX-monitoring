#!/usr/bin/python3
"""Read-only airCube ubus bridge; fixed devices, loopback only, no credential logging."""
import base64,hashlib,json,math,re,ssl,threading,time
from http.server import BaseHTTPRequestHandler,ThreadingHTTPServer
import requests
from requests.adapters import HTTPAdapter
HOSTS={'192.0.2.2','192.0.2.3'}
LOCKS={ip:threading.Lock() for ip in HOSTS};CACHE={}
requests.packages.urllib3.disable_warnings()
class TLSAdapter(HTTPAdapter):
 def init_poolmanager(self,*args,**kwargs):
  ctx=ssl._create_unverified_context();ctx.options|=getattr(ssl,'OP_LEGACY_SERVER_CONNECT',4)
  kwargs['ssl_context']=ctx;return super().init_poolmanager(*args,**kwargs)
def empty(status=0,message='Čeká na makra {$AIRCUBE.USERNAME} a {$AIRCUBE.PASSWORD} na hostu.'):
 result={'timestamp':int(time.time()),'status':status,'message':message,'clients':[],
  'clients_text':message,'interfaces_text':message,'firmware':None,'model':None,'uplink':None}
 for key in ['cpu_percent','memory_percent','uptime','wifi_clients','wifi_24_clients','wifi_5_clients',
  'uplink_rx_bytes','uplink_tx_bytes','uplink_rx_errors','uplink_tx_errors','wifi_rx_bps','wifi_tx_bps','signal_avg']:
  result[key]=None
 return result
def camel(key):return re.sub(r'[-_]([a-zA-Z0-9])',lambda m:m.group(1).upper(),key)
def canonical(obj):
 if isinstance(obj,dict):return {camel(k):canonical(v) for k,v in obj.items()}
 if isinstance(obj,list):return [canonical(v) for v in obj]
 return obj
def num(value):
 try:
  f=float(value)
  return f if math.isfinite(f) else None
 except (TypeError,ValueError):return None
def normalize(raw):
 data=canonical(raw);system=data.get('system',{});info=system.get('info',{});board=system.get('board',{})
 if not isinstance(info,dict) or not info:raise ValueError('Missing system.info')
 result=empty(1,'Přihlášení a čtení stavových dat je úspěšné.')
 result.update(cpu_percent=num(info.get('cpu')),uptime=num(info.get('uptime')),model=board.get('model',board.get('product')))
 cpu=result['cpu_percent']
 if cpu is not None and not 0<=cpu<=100:result['cpu_percent']=None
 memory=info.get('memory',{});free=num(memory.get('free'));total=num(memory.get('total'))
 if free is not None and total and 0<=free<=total:result['memory_percent']=100*(1-free/total)
 release=board.get('release',{});version=release.get('version');revision=release.get('revision')
 result['firmware']='.'.join(str(v) for v in [version,revision] if v is not None) or None
 network=data.get('network',{});interfaces=network.get('interface',{});uplink=network.get('uplink')
 result['uplink']=uplink
 link=interfaces.get(camel(uplink),{}) if isinstance(uplink,str) else {}
 stats=link.get('stats',{})
 for direction in ['rx','tx']:
  for field in ['bytes','errors']:
   value=num(stats.get(direction,{}).get(field))
   result['uplink_'+direction+'_'+field]=int(value) if value is not None and value>=0 else None
 result['interfaces_text']='\n'.join(f"{name}: RX {i.get('stats',{}).get('rx',{}).get('bytes','—')} B, TX {i.get('stats',{}).get('tx',{}).get('bytes','—')} B" for name,i in interfaces.items()) or 'Rozhraní nebyla vrácena.'
 leases=data.get('dhcp',{}).get('lease',[])
 bymac={str(l.get('mac','')).lower():l for l in leases if isinstance(l,dict)}
 wireless=data.get('wireless',{}).get('interface')
 if isinstance(wireless,dict):
  count24=0;count5=0;clients=[];rx=[];tx=[];signals=[]
  for name,radio in wireless.items():
   frequency=num(radio.get('info',{}).get('frequency'));band='5 GHz' if frequency and frequency>2500 else '2,4 GHz'
   for c in radio.get('assoclist',[]):
    mac=c.get('mac','');lease=bymac.get(str(mac).lower(),{})
    if band=='5 GHz':count5+=1
    else:count24+=1
    signal=num(c.get('signal'));r=num(c.get('rx',{}).get('bps'));t=num(c.get('tx',{}).get('bps'))
    if signal is not None:signals.append(signal)
    if r is not None:rx.append(r*8)
    if t is not None:tx.append(t*8)
    clients.append({'mac':mac,'ip':lease.get('ip',''),'name':lease.get('hostname',''),'band':band,'signal':signal})
  result.update(wifi_clients=len(clients),wifi_24_clients=count24,wifi_5_clients=count5,clients=clients,
   signal_avg=sum(signals)/len(signals) if signals else None,
   wifi_rx_bps=sum(rx) if len(rx)==len(clients) else None,wifi_tx_bps=sum(tx) if len(tx)==len(clients) else None)
  result['clients_text']='\n'.join(f"{c['name'] or '—'} | {c['ip'] or '—'} | {c['mac']} | {c['band']} | {c['signal']} dBm" for c in clients) or 'Žádní připojení Wi-Fi klienti.'
 return result

def rpc(session,ip,token,obj,method,args):
 # No arbitrary ubus methods or device configuration operations are accepted.
 if (obj,method) not in [('session','login'),('session','destroy'),('ubnt','stats')]:raise ValueError('Read-only API')
 r=session.post('https://'+ip+'/ubus',json={'jsonrpc':'2.0','id':1,'method':'call','params':[token,obj,method,args]},timeout=(3,6),verify=False)
 r.raise_for_status();reply=r.json();result=reply.get('result')
 if 'error' in reply or not isinstance(result,list) or not result or result[0]!=0:raise ValueError('API rejected request')
 return result[1] if len(result)>1 else {}
def collect(ip,user,password):
 if ip not in HOSTS:raise ValueError('Invalid device')
 if not user or not password or '{$AIRCUBE.' in user or '{$AIRCUBE.' in password:return empty()
 key=hashlib.sha256((user+'\0'+password).encode()).digest()
 with LOCKS[ip]:
  previous=CACHE.get(ip)
  if previous and previous['key']==key and time.monotonic()<previous['until']:return previous['result']
  session=requests.Session();session.trust_env=False;session.mount('https://',TLSAdapter());token=None
  try:
   login=rpc(session,ip,'0'*32,'session','login',{'username':user,'password':password,'timeout':60})
   token=login.get('ubus_rpc_session')
   if not isinstance(token,str) or len(token)!=32:raise ValueError('No session')
   reply=rpc(session,ip,token,'ubnt','stats',{})
   raw=reply.get('results')
   if not isinstance(raw,dict):raise ValueError('Missing stats')
   result=normalize(raw);ttl=60
  except Exception:
   result=empty(2,'Přihlášení nebo čtení API selhalo. Ověřte makra. Neplatné přihlášení se opakuje nejdříve za 15 minut; změna údajů čekání zruší.')
   ttl=60 if token else 900
  finally:
   if token:
    try:rpc(session,ip,token,'session','destroy',{'ubus_rpc_session':token})
    except Exception:pass
   session.close()
  CACHE[ip]={'key':key,'until':time.monotonic()+ttl,'result':result}
  return result
class Handler(BaseHTTPRequestHandler):
 def log_message(self,*args):pass
 def do_POST(self):
  ip=self.path.removeprefix('/collect/')
  if ip not in HOSTS or self.client_address[0]!='127.0.0.1':self.send_error(404);return
  try:
   length=int(self.headers.get('Content-Length','0'))
   if not 0<=length<=2048:raise ValueError()
   self.rfile.read(length);header=self.headers.get('Authorization','')
   user,password=base64.b64decode(header[6:],validate=True).decode().split(':',1) if header.startswith('Basic ') else ('','')
   result=collect(ip,user,password)
  except (ValueError,UnicodeError):result=empty(2,'Neplatný požadavek kolektoru.')
  data=json.dumps(result,ensure_ascii=False,allow_nan=False).encode()
  self.send_response(200);self.send_header('Content-Type','application/json; charset=utf-8');self.send_header('Cache-Control','no-store');self.send_header('Content-Length',str(len(data)));self.end_headers();self.wfile.write(data)
if __name__=='__main__':ThreadingHTTPServer(('127.0.0.1',9182),Handler).serve_forever()
