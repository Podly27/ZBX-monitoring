import json,threading,base64,unittest,urllib.request
from unittest.mock import patch,Mock
import collector as c
class Tests(unittest.TestCase):
 def setUp(self):c.CACHE.clear()
 def data(self):return {'system':{'info':{'cpu':0,'uptime':1234,'memory':{'free':25,'total':100}},'board':{'model':'airCube','release':{'version':'2','revision':'9'}}},'network':{'uplink':'eth0','interface':{'eth0':{'stats':{'rx':{'bytes':1024,'errors':0},'tx':{'bytes':2048,'errors':1}}}}},'wireless':{'interface':{'wlan0':{'info':{'frequency':2412},'assoclist':[{'mac':'aa:bb:cc:dd:ee:ff','signal':-50,'rx':{'bps':10},'tx':{'bps':20}}]}}},'dhcp':{'lease':[{'mac':'aa:bb:cc:dd:ee:ff','hostname':'Client','ip':'192.0.2.20'}]}}
 def test_normalize(self):
  r=c.normalize(self.data());self.assertEqual(r['cpu_percent'],0);self.assertEqual(r['memory_percent'],75)
  self.assertEqual(r['wifi_clients'],1);self.assertEqual(r['wifi_5_clients'],0);self.assertEqual(r['wifi_rx_bps'],80)
  self.assertEqual(r['uplink_tx_bytes'],2048);self.assertEqual(r['clients'][0]['name'],'Client')
 def test_absent_metrics(self):
  r=c.normalize({'system':{'info':{'uptime':10}}});self.assertIsNone(r['cpu_percent']);self.assertIsNone(r['wifi_clients']);self.assertIsNone(r['uplink_rx_bytes'])
 def test_missing_password_no_network(self):
  with patch.object(c.requests,'Session') as session:
   self.assertEqual(c.collect('192.0.2.2','ubnt','')['status'],0);session.assert_not_called()
 def test_invalid_device(self):
  with self.assertRaises(ValueError):c.collect('192.0.2.1','ubnt','password')
 def test_throttle_redaction(self):
  with patch.object(c,'rpc',side_effect=ValueError('secret-pw')) as rpc:
   a=c.collect('192.0.2.2','ubnt','secret-pw');c.collect('192.0.2.2','ubnt','secret-pw')
   self.assertEqual(rpc.call_count,1);self.assertNotIn('secret-pw',json.dumps(a));self.assertEqual(a['status'],2)
 def test_read_only(self):
  with self.assertRaises(ValueError):c.rpc(Mock(),'192.0.2.2','token','uci','set',{})
 def test_success_logout(self):
  with patch.object(c,'rpc',side_effect=[{'ubus_rpc_session':'a'*32},{'results':self.data()},{}]) as rpc:
   self.assertEqual(c.collect('192.0.2.2','ubnt','password')['status'],1)
   self.assertEqual(rpc.call_args_list[-1].args[3:5],('session','destroy'))
if __name__=='__main__':unittest.main()
