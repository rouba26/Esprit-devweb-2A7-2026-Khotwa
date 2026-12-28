"""Reproducible fixture tests: python -m unittest discover -s tests -p test_event_assistant.py -v"""
import sys, unittest
from datetime import date
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'event_service'))
from engine import Ranker, default_state, dialogue

TODAY=date(2030,1,1)
def event(id,title,description,day='2030-01-03',fmt='in_person',available=9,city='Tunis'):
    return dict(id=id,title=title,description=description,campaign='',campaign_description='',date=day,time='09:00:00',city=city,format=fmt,capacity=20,available=available,registrations=20-available)
EVENTS=[
    event(1,'Alcohol awareness workshop','Alcohol prevention and understanding alcohol',fmt='online'),
    event(2,'Stress management workshop','Stress management and breathing techniques',fmt='online'),
    event(3,'Tobacco prevention talk','Smoking and nicotine awareness'),
    event(4,'Stress relief workshop','Relaxation and stress'),
    event(5,'Stress and anxiety talk','Stress management',day='2030-01-11'),
    event(6,'Stress workshop today','Stress and relaxation',day='2029-12-31'),
    event(7,'Stress workshop sold out','Stress management',available=0),
    event(8,'Stress management seminar','Stress management',city='Sfax'),
    event(9,'Community walk','Community volunteering'),
    event(10,'Stress French atelier','Gestion du stress',city='Sfax'),
]
class TestRanker(unittest.TestCase):
    def setUp(self): self.r=Ranker()
    def recommend(self,message='',state=None,**kw): return self.r.recommend(EVENTS,message,state,today=TODAY,**kw)
    def ids(self,res): return [e['id'] for e in res['items']]
    def test_personalized_alcohol(self): self.assertEqual(self.ids(self.recommend('Je cherche des ateliers sur l’alcool.'))[0],1)
    def test_stress_changes_ranking(self):
        a=self.recommend('Alcohol awareness');b=self.recommend('Stress management',a['state'])
        self.assertNotIn(1,self.ids(b));self.assertNotEqual(self.ids(a),self.ids(b))
        self.assertTrue(set(self.ids(b))<={2,4,5,8,10})
    def test_cold(self):
        r=self.recommend(operation='initial',interface='fr')
        self.assertEqual(r['language'],'fr');self.assertEqual(len(r['items']),3)
        self.assertFalse({6,7}.intersection(self.ids(r)))
    def test_more_and_why(self):
        a=self.recommend('Stress management')
        b=self.recommend('Show me other events',a['state'])
        self.assertTrue(self.ids(b));self.assertFalse(set(self.ids(a))&set(self.ids(b)))
        why=self.recommend('Why these?',a['state'])
        self.assertEqual(set(self.ids(why)),set(self.ids(a)))
    def test_context_preserved(self):
        a=self.recommend('Je veux des événements sur le stress')
        b=self.recommend('Je préfère les ateliers pratiques.',a['state'])
        self.assertEqual(a['state']['query'],b['state']['query'])
        self.assertEqual(b['state']['type'],'workshop')
        c=self.recommend('Y a-t-il des événements cette semaine ?',b['state'])
        self.assertEqual(c['state']['query'],a['state']['query'])
        self.assertEqual(c['state']['window'],'week')
        self.assertFalse({5,6,7}.intersection(self.ids(c)))
    def test_languages(self):
        for text,language,valid in [('Je cherche des ateliers sur l’alcool','fr',{1}),('نحب نلقى فعاليات على التدخين','ar',{3}),('I am interested in stress','en',{2,4,5,8,10}),('Nheb des événements 3al stress','tn',{2,4,5,8,10})]:
            r=self.recommend(text);self.assertEqual(r['language'],language);self.assertTrue(set(self.ids(r))&valid)
    def test_context_optional(self):
        r=self.recommend(operation='initial',context=['tobacco prevention'])
        self.assertEqual(self.ids(r)[0],3)
        self.assertNotIn('tobacco',r['items'][0]['reason'].lower())
    def test_all_resets_filters(self):
        a=self.recommend('Stress workshop online')
        b=self.recommend('Show all events',a['state'])
        self.assertEqual(b['state']['query'],'');self.assertEqual(b['state']['format'],'');self.assertEqual(b['state']['type'],'')
    def test_hide(self):
        a=self.recommend('Stress management');s=a['state'];hidden=self.ids(a)[0];s['hidden']=[hidden]
        b=self.recommend(state=s,operation='hide')
        self.assertNotIn(hidden,self.ids(b));self.assertTrue(self.ids(b))
    def test_no_invented_events(self):
        r=self.recommend('astrophysics telescope galaxies')
        self.assertEqual(r['items'],[])
    def test_ask_for_interests(self):
        r=self.recommend('Je ne sais pas trop quels événements pourraient m’intéresser.')
        self.assertEqual(r['items'],[]);self.assertIn('sujets',r['message'])
    def test_empty(self):
        r=self.r.recommend([], 'alcohol',today=TODAY);self.assertEqual(r['items'],[])
if __name__=='__main__': unittest.main()
