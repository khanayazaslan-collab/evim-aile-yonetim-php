"""Focused reviewer-finding checks, only in isolated ev_yonetim_test."""
import datetime as dt
import json
import secrets
import subprocess
import time
from integration import ROOT, BASE, check, login, post, sql


def new_password(username):
    pw=secrets.token_urlsafe(20)
    digest=subprocess.run(['php','-r','echo password_hash($argv[1],PASSWORD_DEFAULT);',pw],capture_output=True,text=True,check=True).stdout
    sql('UPDATE users SET password_hash=?,active=1,auth_version=auth_version+1 WHERE username=?',[digest,username])
    return pw


if __name__=='__main__':
    ap=new_password('testadmin')
    a=login('testadmin',ap)
    aid=sql('SELECT id FROM users WHERE username=?',['testadmin'])[0]['id']
    bp=secrets.token_urlsafe(20)
    post(a,'member_add',page='members',name='İkinci Test Yönetici',username='raceadmin',password=bp,role='admin')
    bid=sql('SELECT id FROM users WHERE username=?',['raceadmin'])[0]['id']
    # Two real PHP processes use the same actor snapshots and contend on DB locks.
    bridge=r'''require $argv[1].'/ev/app/core.php';require $argv[1].'/ev/app/actions.php';$u=one('SELECT * FROM users WHERE id=?',[(int)$argv[2]]);$_SESSION['user_id']=$u['id'];$_SESSION['auth_version']=$u['auth_version'];$_SESSION['login_at']=time();$_SESSION['last_activity']=time();$_SESSION['csrf_token']=str_repeat('a',64);$_POST=['action'=>'member_toggle','id'=>$argv[3],'csrf'=>str_repeat('a',64)];while(microtime(true)<(float)$argv[4])usleep(1000);handle_action();'''
    when=str(time.time()+0.7)
    procs=[subprocess.Popen(['php','-r',bridge,str(ROOT),str(x),str(y),when],stdout=subprocess.PIPE,stderr=subprocess.PIPE) for x,y in [(aid,bid),(bid,aid)]]
    for p in procs: p.communicate(timeout=20)
    check('concurrent admin disable leaves active admin',sql("SELECT COUNT(*) n FROM users WHERE role='admin' AND active=1")[0]['n']>=1)
    # Restore fixture locally for UI checks, never touch user DB.
    ap=new_password('testadmin')
    sql('UPDATE users SET active=1 WHERE id=?',[bid])
    a=login('testadmin',ap)
    now=dt.date.today();future=(now+dt.timedelta(days=1)).isoformat();past=(now-dt.timedelta(days=1)).isoformat()
    sql('DELETE FROM events')
    sql('DELETE FROM tasks')
    sql('DELETE FROM maintenance')
    # Keep already paid bills; pending none for predictable agenda order.
    sql("DELETE FROM bills WHERE status='pending'")
    post(a,'event_add',page='calendar',title='TOMORROW_EVENT',event_date=future,kind='appointment',notes='')
    post(a,'task_add',page='tasks',title='OVERDUE_TASK',description='',assigned_to=str(aid),priority='normal',due_date=past,recurrence='none')
    dashboard=a.get(BASE+'/index.php').text
    check('dashboard includes events and sorted dates','TOMORROW_EVENT' in dashboard and 'OVERDUE_TASK' in dashboard and dashboard.index('OVERDUE_TASK')<dashboard.index('TOMORROW_EVENT'))
    tasks=a.get(BASE+'/index.php?page=tasks').text
    check('task overdue badge','Gecikmiş' in tasks)
    calendar=a.get(BASE+'/index.php',params={'page':'calendar','month':past[:7]}).text
    check('calendar overdue badge','OVERDUE_TASK' in calendar and 'Gecikmiş' in calendar)
    futurecal=a.get(BASE+'/index.php',params={'page':'calendar','month':future[:7]}).text
    check('calendar approaching badge','TOMORROW_EVENT' in futurecal and 'Yaklaşıyor' in futurecal)
    cli="$_SERVER['REMOTE_ADDR']='192.0.2.10';$_SERVER['REQUEST_URI']='/index.php';require $argv[1].'/ev/router.php';"
    result=subprocess.run(['php','-r',cli,str(ROOT)],capture_output=True,text=True,check=True)
    check('router refuses non-loopback','yalnız aynı bilgisayardan' in result.stdout)
    print('REVIEW FINDING CHECKS PASSED')
