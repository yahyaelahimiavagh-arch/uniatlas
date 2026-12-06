import importlib.util
import unittest
from pathlib import Path
spec=importlib.util.spec_from_file_location('monitor',Path(__file__).resolve().parents[1]/'tools/ua-notice-monitor.py')
monitor=importlib.util.module_from_spec(spec)
spec.loader.exec_module(monitor)
class MonitorTest(unittest.TestCase):
    def test_candidates(self):
        s={'name':'ÖSYM','url':'https://www.osym.gov.tr/Duyurular/Index','terms':['öğrenci','YDS']}
        html='<a href="/a">Öğrenci başvuruları hakkında duyuru</a><a href="/a#x">Öğrenci başvuruları hakkında duyuru</a><a href="https://example.com/b">Öğrenci başvuruları hakkında duyuru</a><a href="/c.pdf">Öğrenci başvuruları hakkında duyuru</a><a href="/d">Öğrenci başvuruları için açıklama</a><a href="/e">Kurumsal iletişim ve genel bilgiler</a>'
        result=monitor.candidates(s,html,{'https://www.osym.gov.tr/d'})
        self.assertEqual([x['url'] for x in result],['https://www.osym.gov.tr/a'])
        self.assertEqual(result[0]['status'],'needs_review')
        self.assertNotIn('published',result[0])
    def test_url(self):
        self.assertFalse(monitor.allowed('https://www.osym.gov.tr.evil.test/x','www.osym.gov.tr'))
        self.assertFalse(monitor.allowed('https://name@www.osym.gov.tr/x','www.osym.gov.tr'))
        self.assertFalse(monitor.allowed('http://www.osym.gov.tr/x','www.osym.gov.tr'))
if __name__=='__main__':
    unittest.main()
