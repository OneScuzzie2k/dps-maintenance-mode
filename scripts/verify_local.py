"""Lint every PHP file and execute the regression checks before packaging."""
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import argparse
import shutil
import subprocess

parser = argparse.ArgumentParser()
parser.add_argument('--php', default=shutil.which('php'))
args = parser.parse_args()
assert args.php, 'PHP CLI is required'
root = Path(__file__).resolve().parents[1]
files = [p for p in root.rglob('*.php') if not any(part in ('.git', '.publish', 'dist') for part in p.parts)]

def lint(path):
    result = subprocess.run([args.php, '-l', str(path)], capture_output=True, text=True)
    assert result.returncode == 0, result.stdout + result.stderr

with ThreadPoolExecutor(max_workers=6) as pool:
    list(pool.map(lint, files))
print(f'All {len(files)} PHP files passed syntax checks.', flush=True)
for arguments in (
    ['tests/security.php'],
    ['-d', 'disable_functions=dns_get_record,gethostbyaddr', 'tests/security.php'],
    ['tests/updater.php'],
    ['tests/default-page.php'],
):
    result = subprocess.run([args.php, *arguments], cwd=root, capture_output=True, text=True)
    print(result.stdout, end='', flush=True)
    assert result.returncode == 0, result.stderr
print('Local verification complete.', flush=True)
