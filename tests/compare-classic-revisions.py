"""Compare two immutable exports in the existing disposable acceptance environment."""
import os
from pathlib import Path
import subprocess
import tempfile

root = Path(__file__).resolve().parents[1]
previous = 'deaa95f108a89a3a68391cca704028cb1b0d1606'
current = '6654c182dd8f8520cd5085b574fe223b7cd87e84'


def trial(site, case, command, expected=(), engine='chromium'):
    print('BEGIN', site.name, case, engine, command, flush=True)
    result = subprocess.run(command.split(), cwd=site, timeout=180,
                            env=dict(os.environ, U5_TEST_ENGINE=engine),
                            stdout=subprocess.PIPE, stderr=subprocess.STDOUT)
    output = result.stdout.decode('utf-8', errors='replace')
    if expected:
        if not result.returncode or not all(part in output for part in expected):
            raise AssertionError((case, result.returncode, output[-1500:]))
        print('Reproduced on the previous release:', expected, flush=True)
    else:
        if result.returncode:
            raise AssertionError((case, result.returncode, output[-1500:]))
        print(output[-1800:], flush=True)
    print('END', site.name, case, engine, flush=True)


def compare():
    if os.environ.get('GITHUB_ACTIONS') != 'true' or os.environ.get('U5CMS_TEST_DB') != 'test':
        raise RuntimeError('Use the disposable acceptance environment')
    if subprocess.check_output(['git', 'rev-parse', 'v12.10.48^{commit}'], cwd=root).decode().strip() != previous:
        raise RuntimeError('The baseline moved')
    subprocess.run(['php', '-v'], check=True)
    subprocess.run(['php', '-r', 'echo (new mysqli("127.0.0.1","root","","test",3306))->server_info,PHP_EOL;'], check=True)
    subprocess.run(['node', '-e', """
        const {launchBrowser} = require('./tests/browser-runtime.cjs');
        (async () => {for(const engine of ['chromium','firefox']){
            process.env.U5_TEST_ENGINE=engine;
            const browser=await launchBrowser();
            console.log(engine,browser.version());
            await browser.close();
        }})().catch(e=>{console.error(e);process.exitCode=1});
    """], cwd=root, check=True)
    with tempfile.TemporaryDirectory(prefix='classic-comparison-') as folder:
        for revision in [previous, current]:
            before = revision == previous
            site = Path(folder) / revision
            site.mkdir()
            print('SOURCE', revision, flush=True)
            archive = subprocess.check_output(['git', 'archive', '--format=tar', revision], cwd=root)
            subprocess.run(['tar', '-xf', '-', '-C', str(site)], input=archive, check=True)
            # Use identical test drivers. Keep the original MIME verifier for the
            # old transport and the link verifier for the new transport.
            for name in ['sitemap-regression.py', 'provision-reference-labels.php', 'provision-http.py',
                         'turnstile-browser.cjs', 'editor-save-feedback.cjs', 'rename-web-regression.py']:
                source = subprocess.check_output(['git', 'show', current + ':tests/' + name], cwd=root)
                (site / 'tests' / name).write_bytes(source)
            (site / 'tests/form-web-journeys.py').write_bytes((root / 'tests/form-web-journeys.py').read_bytes())
            trial(site, 'R07', 'python3 tests/form-mail-loopback.py')
            trial(site, 'R07-browser', 'python3 tests/form-web-journeys.py')
            trial(site, 'R10-reset', 'python3 tests/reset-recovery.py')
            trial(site, 'R10-history', 'python3 tests/trx-view-regression.py')
            trial(site, 'R10-return', 'node tests/backend-saml-return-url.cjs')
            trial(site, 'R11-intake', 'python3 tests/form-evidence-regression.py')
            trial(site, 'R11-delivery', 'python3 tests/evidence-installation.py')
            trial(site, 'R11-repeat', 'php tests/evidence-archive.php')
            trial(site, 'R09-save', 'python3 tests/index-save-regression.py')
            trial(site, 'R09-recovery', 'python3 tests/resource-activity-regression.py')
            for engine in ('chromium', 'firefox'):
                trial(site, 'R01-R02', 'node tests/turnstile-browser.cjs', engine=engine)
                trial(site, 'R03-R04', 'python3 tests/public-file-http.py --browser', engine=engine)
            trial(site, 'R05-R06', 'node tests/classic-page-tools.cjs')
            trial(site, 'R12-sitemap', 'python3 tests/sitemap-regression.py',
                  ('RuntimeError:', 'large', 'empty') if before else ())
            trial(site, 'R12-labels', 'php tests/provision-reference-labels.php',
                  ('Unexpected token classification',) if before else ())
            trial(site, 'R03-R09-overlap', 'python3 tests/provision-http.py',
                  ('two real page saves overlap', '503 (expected 200)') if before else ())
            trial(site, 'R08-retry', 'python3 tests/rename-web-regression.py',
                  ('Timeout', 'savefeedback') if before else ())
            print('COMPARISON COMPLETE', revision, flush=True)


if __name__ == '__main__':
    compare()
