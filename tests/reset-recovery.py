"""Execute the actual recovery endpoint with isolated mail and account fixtures."""
import os, shutil, subprocess, tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
php = os.environ.get('U5_TEST_PHP','php')
with tempfile.TemporaryDirectory() as directory:
    d = Path(directory)
    shutil.copy(root/'reset2.php', d)
    (d/'u5admin').mkdir()
    (d/'fileversions').mkdir()
    (d/'u5admin/backendcss.php').touch()
    (d/'provision-changes.inc.php').write_text('<?php function u5ProvisionIdentityChange(...$args) {}')
    (d/'zendmail.php').write_text("""<?php
file_put_contents('sent','1',FILE_APPEND);
usleep(250000);
$u5mail_sent=true;
""")
    (d/'connect.inc.php').write_text("""<?php
if ($argv[1]=='saml') $u5samlsalt='fixture';
function u5OidcEnabled(){global $argv;return $argv[1]=='oidc';}
function PWRESETexec(){echo 'local-hook';}
$_GET=['i'=>$argv[2],'c'=>$argv[3]];
if ($argv[2]=='array') $_GET['i']=[];
if ($argv[3]=='array') $_GET['c']=[];
if ($argv[3]=='request') {$_GET=[]; $_POST=['e'=>'test@example.invalid'];}
$_SERVER['REMOTE_ADDR']=$argv[4];
$doublepasswordmailing='no';
$mymail='test@example.invalid';
function mysql_real_escape_string($s){return addslashes($s);}
function mysql_query($q){
    if(str_starts_with($q,'UPDATE'))file_put_contents('used','1');
    return true;
}
function mysql_num_rows($r){return file_exists('used') ? 0 : 1;}
function mysql_fetch_array($r){return ['email'=>'test@example.invalid','id'=>1,'hash'=>'valid'];}
function trxlog($s){file_put_contents('events',$s.chr(10),FILE_APPEND);}
function pwdhsh($s){return 'test';}
function u5mail_account_address($r){return $r['email'];}
function htmlXspecialchars($s){return htmlspecialchars($s);}
""")
    def run(token='bad', user='1', ip='192.0.2.1', mode='local', background=False):
        cmd=[php,'reset2.php',mode,user,token,ip]
        if background:
            return subprocess.Popen(cmd,cwd=d,stdout=subprocess.PIPE)
        return subprocess.check_output(cmd,cwd=d).decode()
    modes=['saml']
    if 'u5OidcEnabled' in (d/'reset2.php').read_text(): modes.append('oidc')
    for mode in modes:
        for token in ['request','valid']:
            assert 'local-hook' not in run(token,mode=mode)
    for user in ['array','0','1x','1\\n2','2147483648','9'*100]:
        assert 'invalid' in run(user=user)
    for token in ['array','', ' '*3, 't'*256]:
        assert 'invalid' in run(token)
    assert not (d/'events').exists()
    for _ in range(10): assert 'invalid' in run()
    assert 'Too many' in run('valid')
    assert 'invalid' in run(user='2')
    assert (d/'events').read_text().splitlines()==['expired (1)']*10+['expired (2)']
    proc=run('valid',ip='192.0.2.2',background=True)
    import time
    for _ in range(500):
        if (d/'sent').exists(): break
        time.sleep(.01)
    assert (d/'sent').exists()
    assert 'Step 3' not in run('valid',ip='192.0.2.3')
    assert b'Step 3' in proc.communicate(timeout=5)[0] and proc.returncode==0
    assert 'invalid' in run('valid',ip='192.0.2.2')
    assert (d/'sent').read_text()=='1'
    print('Recovery checks passed:',modes)
