"""Static checks only: not proof of actual PowerShell/Windows runtime behavior."""
from pathlib import Path
import re
import zipfile

ROOT=Path(__file__).resolve().parents[1]
setup=(ROOT/'windows/Evim_Kur.ps1').read_text(encoding='utf-8-sig')
launch=(ROOT/'windows/Evim_Baslat.ps1').read_text(encoding='utf-8-sig')
assert '[AllowEmptyString()][string]$Password' in setup
assert "-Database 'ev_yonetim' -SqlText $schemaSql" in setup
assert "-Database 'ev_yonetim' -SqlText \"SELECT COUNT(*) FROM users;" in setup
assert 'GRANT SELECT, INSERT, UPDATE, DELETE ON ev_yonetim.*' in setup
assert 'CREATE DATABASE IF NOT EXISTS' in setup
assert not re.search(r'^\s*(DROP\s+(DATABASE|TABLE)|DELETE\s+FROM)',setup,re.I|re.M)
assert '-AsSecureString' in setup and 'MYSQL_PWD' in setup
assert 'throw $safeError' not in setup
assert 'Invoke-WebRequest -Uri $managerUrl' in setup
assert '--app=$($settings.AppUrl)' in launch
for name in ('Evim_Kur.ps1','Evim_Baslat.ps1'):
    content=(ROOT/'windows'/name).read_bytes()
    assert content.startswith(b'\xef\xbb\xbf')
    assert b'\r\n' in content
archive=Path('/home/ubuntu/output/Evim_Windows_WampServer_Uygulamasi.zip')
if archive.exists():
    with zipfile.ZipFile(archive) as z:
        assert z.testzip() is None
        names=set(z.namelist())
        for name in ('Evim_Kur.bat','Evim_Baslat.bat','windows/Evim_Kur.ps1','windows/Evim_Baslat.ps1','ev/install.php','ev/database/schema.sql','docs/WINDOWS_HIZLI_KURULUM.txt'):
            assert name in names
        assert not any(Path(n).name in {'config.php','installed.lock','setup.guard'} for n in names)
        assert not any('__pycache__' in n or n.endswith('.pyc') for n in names)
print('WINDOWS PACKAGE STATIC CHECKS PASSED — Windows runtime NOT tested')
