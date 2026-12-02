"""Focused follow-up checks against existing isolated test database."""
import secrets
import subprocess
from integration import BASE, ROOT, check, login, post, sql

if __name__ == '__main__':
    pw=secrets.token_urlsafe(20)
    digest=subprocess.run(['php','-r','echo password_hash($argv[1], PASSWORD_DEFAULT);',pw],capture_output=True,text=True,check=True).stdout
    sql('UPDATE users SET password_hash=?,auth_version=auth_version+1 WHERE username=?',[digest,'testadmin'])
    a=login('testadmin',pw)
    task=sql("SELECT id,title FROM tasks WHERE recurrence='monthly' AND status='done' ORDER BY id DESC LIMIT 1")[0]
    count=len(sql('SELECT id FROM tasks WHERE title=?',[task['title']]))
    post(a,'task_status',page='tasks',id=str(task['id']),status='pending')
    check('completed task cannot reopen',sql('SELECT status FROM tasks WHERE id=?',[task['id']])[0]['status']=='done')
    post(a,'task_status',page='tasks',id=str(task['id']),status='done')
    check('no duplicate recurring task after reopen attempt',len(sql('SELECT id FROM tasks WHERE title=?',[task['title']]))==count)
    before=len(sql('SELECT id FROM tasks'))
    post(a,'task_add',page='tasks',title='NoDateRepeat',description='',assigned_to='',priority='normal',due_date='',recurrence='weekly')
    check('recurrence requires due date',len(sql('SELECT id FROM tasks'))==before)
    name='Units-'+secrets.token_hex(3)
    post(a,'inventory_add',page='inventory',name=name,quantity='2',unit='kg',min_quantity='0')
    post(a,'shopping_add',page='shopping',name=name,quantity='1',unit='adet',estimated_price='5')
    item=sql("SELECT id FROM shopping WHERE name=? AND status='pending'",[name])[0]
    before=len(sql('SELECT id FROM expenses'))
    post(a,'shopping_buy',page='shopping',id=str(item['id']),actual_amount='5')
    check('unit mismatch rolls back shopping and expenses',sql('SELECT status FROM shopping WHERE id=?',[item['id']])[0]['status']=='pending' and len(sql('SELECT id FROM expenses'))==before and float(sql('SELECT quantity FROM inventory WHERE name=?',[name])[0]['quantity'])==2.0)
    aid=sql('SELECT id FROM users WHERE username=?',['testadmin'])[0]['id']
    post(a,'profile_password',page='profile',current_password=pw,new_password='short')
    check('short password rejected',bool(sql('SELECT id FROM users WHERE id=? AND password_hash=?',[aid,digest])))
    newpw=secrets.token_urlsafe(20)
    second=login('testadmin',pw)
    post(a,'profile_password',page='profile',current_password=pw,new_password=newpw)
    check('own session survives password change','name="action" value="logout"' in a.get(BASE+'/index.php').text)
    check('other session invalidated','name="action" value="logout"' not in second.get(BASE+'/index.php').text)
    post(a,'logout')
    check('logout removes session','name="action" value="logout"' not in a.get(BASE+'/index.php').text)
    import requests
    anon=requests.Session()
    count=len(sql('SELECT id FROM tasks'))
    r=anon.post(BASE+'/index.php',data={'action':'task_delete','id':task['id']})
    check('unauthenticated write denied',r.status_code==403 and len(sql('SELECT id FROM tasks'))==count)
    check('SQL injection cannot log in','name="action" value="logout"' not in post(anon,'login',username="' OR 1=1 --",password='NotARealPassword').text)
    sql('DELETE FROM login_attempts')
    print('FOCUSED REGRESSION CHECKS PASSED')
