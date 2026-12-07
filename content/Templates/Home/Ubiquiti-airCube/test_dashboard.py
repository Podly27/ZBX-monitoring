"""Regression: graph galleries must broadcast a resolved dashboard time period."""
import json,unittest
from pathlib import Path
class DashboardTests(unittest.TestCase):
 def test_graph_time_references(self):
  export=json.loads(Path(__file__).with_name('template-aircube-http.json').read_text())
  count=0
  for template in export['zabbix_export']['templates']:
   for dashboard in template.get('dashboards',[]):
    for page in dashboard['pages']:
     references=set()
     for widget in page['widgets']:
      fields={f['name']:f['value'] for f in widget.get('fields',[])}
      if 'reference' in fields:
       self.assertNotIn(fields['reference'],references)
       references.add(fields['reference'])
      if widget['type'] not in ['graphprototype','graph']:continue
      self.assertEqual(fields.get('time_period._reference'),'DASHBOARD._timeperiod')
      if widget['type']=='graphprototype':self.assertTrue(fields.get('reference'))
      count+=1
  self.assertGreaterEqual(count,2)
if __name__=='__main__':unittest.main()
