"""Local-only destructive-on-test-records integration checks.
Run only against a fresh ev_yonetim_test database and a loopback PHP router.
Not for a live/user database. Requires requests; PHP CLI uses local config.
"""
from __future__ import annotations
import datetime as dt
import html
import json
import os
import re
import secrets
import subprocess
from pathlib import Path

import requests

ROOT = Path(__file__).resolve().parents[1]
BASE = os.environ.get('EV_TEST_URL', 'http://127.0.0.1:3000')
assert re.match(r'^http://(?:127\.0\.0\.1|localhost):\d+$', BASE), 'loopback only'


def sql(statement, params=()):
    bridge = r'''$c=require $argv[1]; if($c['db_name']!=='ev_yonetim_test')exit(19);$d=new PDO('mysql:host='.$c['db_host'].';port='.$c['db_port'].';dbname='.$c['db_name'].';charset=utf8mb4',$c['db_user'],$c['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);$s=$d->prepare($argv[2]);$s->execute(json_decode($argv[3],true));echo json_encode($s->columnCount()?$s->fetchAll():['id'=>$d->lastInsertId(),'count'=>$s->rowCount()]);'''
    p = subprocess.run(['php', '-r', bridge, str(ROOT/'ev/config/config.php'), statement, json.dumps(list(params))], capture_output=True, text=True, check=True)
    return json.loads(p.stdout)


def check(label, value):
    if not value:
        raise AssertionError(label)
    print('PASS', label, flush=True)


def token(s, page='dashboard'):
    r = s.get(BASE+'/index.php', params={'page':page}, timeout=15)
    m = re.search(r'name="csrf"\s+value="([^"]+)"', r.text)
    if not m:
        raise AssertionError('no csrf on '+page+': HTTP '+str(r.status_code))
    return html.unescape(m.group(1))


def post(s, action, *, page='dashboard', raw=False, **data):
    payload={'csrf': token(s, page), 'action': action, **data}
    return s.post(BASE+'/index.php', data=payload, timeout=20, allow_redirects=not raw)


def login(username, password):
    s=requests.Session()
    r=post(s,'login',username=username,password=password)
    check('login '+username, 'name="action" value="logout"' in r.text or 'name="action" value="logout"' in s.get(BASE+'/index.php').text)
    return s


if __name__=='__main__':
    check('fresh test database', sql('SELECT COUNT(*) n FROM users')[0]['n']==0)
    admin_pass=secrets.token_urlsafe(20)
    s=requests.Session()
    r=s.get(BASE+'/install.php',timeout=15)
    t=re.search(r'name="csrf" value="([^"]+)"',r.text).group(1)
    r=s.post(BASE+'/install.php',data={'csrf':t,'name':'Sunum Yöneticisi','username':'testadmin','password':admin_pass,'confirm':admin_pass,'demo':'1'},timeout=30)
    check('installer and demo seed', 'Kurulum tamamlandı.' in r.text and len(sql('SELECT id FROM users'))>=3)
    check('installer cannot reopen', 'Kurulum kapalı.' in s.get(BASE+'/install.php').text)
    check('installer Host rebinding blocked', s.get(BASE+'/install.php',headers={'Host':'attacker.example'},timeout=10).status_code==403)
    a=login('testadmin',admin_pass)
    aid=sql('SELECT id FROM users WHERE username=?',['testadmin'])[0]['id']
    month=dt.date.today().strftime('%Y-%m')
    date=dt.date.today().isoformat()
    for page in ['dashboard','tasks','expenses','shopping','inventory','meals','calendar','bills','maintenance','members','reports','security','profile']:
        r=a.get(BASE+'/index.php',params={'page':page},timeout=15)
        check('page '+page, r.status_code==200 and 'Fatal error' not in r.text and 'Beklenmeyen' not in r.text)
    check('private config blocked',a.get(BASE+'/config/config.php').status_code==403)
    check('schema blocked',a.get(BASE+'/database/schema.sql').status_code==403)
    check('route manifest',len(a.get(BASE+'/manus-routes.json').json()['routes'])==15)
    before=sql('SELECT COUNT(*) n FROM tasks')[0]['n']
    r=a.post(BASE+'/index.php',data={'action':'task_add','title':'CSRF olmadan'},timeout=15)
    check('CSRF rejected',r.status_code==403 and sql('SELECT COUNT(*) n FROM tasks')[0]['n']==before)
    mp=secrets.token_urlsafe(20)
    post(a,'member_add',page='members',name='Deneme Üyesi',username='testmember',password=mp,role='member')
    mid=sql('SELECT id FROM users WHERE username=?',['testmember'])[0]['id']
    m=login('testmember',mp)
    check('member admin page denied',m.get(BASE+'/index.php?page=members').status_code==403)
    check('member security page denied',m.get(BASE+'/index.php?page=security').status_code==403)
    post(m,'budget_set',month=month,amount='999999',raw=True)
    check('member budget write blocked',not sql('SELECT amount FROM budgets WHERE month=? AND amount=999999',[month]))
    private_title='PRIVATE-MEMBER-'+secrets.token_hex(4)
    post(m,'expense_add',page='expenses',title=private_title,category='Diğer',amount='251.25',expense_date=date,paid_by=str(mid),visibility='private')
    private_id=sql('SELECT id FROM expenses WHERE title=?',[private_title])[0]['id']
    check('own private visible',private_title in m.get(BASE+'/index.php?page=expenses').text)
    check('admin cannot view private',private_title not in a.get(BASE+'/index.php?page=expenses').text)
    post(a,'expense_delete',page='expenses',id=str(private_id),raw=True)
    check('admin cannot delete another private',bool(sql('SELECT id FROM expenses WHERE id=?',[private_id])))
    c=post(a,'export_csv',page='reports',month=month)
    check('CSV hides other private',private_title not in c.text and 'csv' in c.headers.get('Content-Type',''))
    xss='<script>alert(5)</script>'
    post(a,'task_add',page='tasks',title=xss,description='',assigned_to=str(aid),priority='normal',due_date='2027-01-31',recurrence='monthly')
    task=sql('SELECT * FROM tasks WHERE title=?',[xss])[0]
    page=a.get(BASE+'/index.php?page=tasks').text
    check('HTML escape stored input',xss not in page and '&lt;script&gt;' in page)
    count=sql('SELECT COUNT(*) n FROM tasks WHERE title=?',[xss])[0]['n']
    post(a,'task_status',page='tasks',id=str(task['id']),status='done')
    post(a,'task_status',page='tasks',id=str(task['id']),status='done')
    check('recurrence once and date clamped',sql('SELECT COUNT(*) n FROM tasks WHERE title=?',[xss])[0]['n']==count+1 and bool(sql("SELECT id FROM tasks WHERE title=? AND due_date='2027-02-28'",[xss])))
    before=sql('SELECT status FROM tasks WHERE id=?',[task['id']])[0]['status']
    post(m,'task_status',page='tasks',id=str(task['id']),status='pending',raw=True)
    check('unassigned user cannot edit task',sql('SELECT status FROM tasks WHERE id=?',[task['id']])[0]['status']==before)
    prod='TestÜrün-'+secrets.token_hex(3)
    post(a,'inventory_add',page='inventory',name=prod,quantity='0',unit='adet',min_quantity='3')
    iid=sql('SELECT id FROM inventory WHERE name=?',[prod])[0]['id']
    post(a,'inventory_to_shopping',page='inventory',id=str(iid))
    post(a,'inventory_to_shopping',page='inventory',id=str(iid))
    check('low stock no duplicate pending',len(sql("SELECT id FROM shopping WHERE inventory_id=? AND status='pending'",[iid]))==1)
    sid=sql("SELECT id FROM shopping WHERE inventory_id=? AND status='pending'",[iid])[0]['id']
    ec=sql('SELECT COUNT(*) n FROM expenses')[0]['n']
    post(a,'shopping_buy',page='shopping',id=str(sid),actual_amount='85.50')
    post(a,'shopping_buy',page='shopping',id=str(sid),actual_amount='85.50')
    check('shopping updates stock once',float(sql('SELECT quantity FROM inventory WHERE id=?',[iid])[0]['quantity'])==3.0)
    check('shopping creates expense once',sql('SELECT COUNT(*) n FROM expenses')[0]['n']==ec+1)
    post(a,'bill_add',page='bills',title='DenemeFatura',amount='123.45',due_date=date)
    bid=sql('SELECT id FROM bills WHERE title=?',['DenemeFatura'])[0]['id']
    ec=sql('SELECT COUNT(*) n FROM expenses')[0]['n']
    post(a,'bill_pay',page='bills',id=str(bid))
    post(a,'bill_pay',page='bills',id=str(bid))
    bill=sql('SELECT * FROM bills WHERE id=?',[bid])[0]
    check('bill payment once',bill['status']=='paid' and bill['expense_id'] and sql('SELECT COUNT(*) n FROM expenses')[0]['n']==ec+1)
    post(a,'expense_delete',page='expenses',id=str(bill['expense_id']),raw=True)
    check('linked bill expense retained',bool(sql('SELECT id FROM expenses WHERE id=?',[bill['expense_id']])))
    post(a,'meal_add',page='meals',meal_date=date,slot='dinner',name='Test yemek',ingredients='OlmayanMalzeme\n'+prod)
    mealid=sql('SELECT id FROM meals WHERE name=?',['Test yemek'])[0]['id']
    post(a,'meal_to_shopping',page='meals',id=str(mealid))
    check('missing ingredient shopping',bool(sql("SELECT id FROM shopping WHERE name='OlmayanMalzeme' AND status='pending'")))
    check('present ingredient skipped',not sql("SELECT id FROM shopping WHERE name=? AND status='pending'",[prod]))
    post(a,'event_add',page='calendar',title='Deneme etkinlik',event_date=date,kind='appointment',notes='')
    check('calendar event created','Deneme etkinlik' in a.get(BASE+'/index.php?page=calendar').text)
    post(a,'maintenance_add',page='maintenance',title='Deneme bakım',due_date=date,notes='')
    maid=sql('SELECT id FROM maintenance WHERE title=?',['Deneme bakım'])[0]['id']
    post(a,'maintenance_done',page='maintenance',id=str(maid))
    check('maintenance completed',sql('SELECT status FROM maintenance WHERE id=?',[maid])[0]['status']=='done')
    post(a,'expense_add',page='expenses',title='=HYPERLINK("x")',category='Diğer',amount='1',expense_date=date,paid_by=str(aid),visibility='shared')
    csv=post(a,'export_csv',page='reports',month=month).text
    check('CSV formula neutralized', "'=HYPERLINK" in csv)
    post(a,'member_toggle',page='members',id=str(aid),raw=True)
    check('self admin disable blocked',sql('SELECT active FROM users WHERE id=?',[aid])[0]['active']==1)
    newmp=secrets.token_urlsafe(20)
    post(a,'member_reset',page='members',id=str(mid),password=newmp)
    check('reset invalidates existing session','name="action" value="logout"' not in m.get(BASE+'/index.php').text)
    bad=requests.Session()
    for _ in range(6):
        post(bad,'login',username='doesnotexist',password='Incorrectpass123')
    check('failed attempts recorded',sql('SELECT COUNT(*) n FROM login_attempts WHERE success=0')[0]['n']>=5)
    sql('DELETE FROM login_attempts')
    check('no plaintext password',not any(admin_pass in str(row) or mp in str(row) for row in sql('SELECT * FROM users')))
    check('no sensitive private title in audit',not sql('SELECT id FROM audit_logs WHERE detail LIKE ?',['%'+private_title+'%']))
    print('ALL INTEGRATION CHECKS PASSED',flush=True)
