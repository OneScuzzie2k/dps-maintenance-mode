"""Build the installable ZIP without repository-only tests, workflows or reports."""
from pathlib import Path
import argparse
import hashlib
import html
import json
import re
import zipfile
from check_release_zip import check_package

parser = argparse.ArgumentParser()
parser.add_argument('--output-dir', default='dist')
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
plugin = root / 'dps-maintenance-mode' if (root / 'dps-maintenance-mode').is_dir() else root
main = (plugin / 'dps-maintenance-mode.php').read_text(encoding='utf-8')
version = re.search(r'\* Version:\s*(\d+\.\d+\.\d+)', main).group(1)
assert "define( 'DPSMM_VERSION', '" + version + "' );" in main
readme = (plugin / 'readme.txt').read_text(encoding='utf-8')
assert 'Stable tag: ' + version + '\n' in readme
output = Path(args.output_dir)
output.mkdir(parents=True, exist_ok=True)
archive_path = output / ('DPS-Maintenance-Mode-' + version + '.zip')
files = [plugin / name for name in ('dps-maintenance-mode.php', 'uninstall.php', 'readme.txt')]
files += [p for name in ('includes', 'vendor', 'assets') for p in (plugin / name).rglob('*') if p.is_file()]
with zipfile.ZipFile(archive_path, 'w', zipfile.ZIP_DEFLATED) as archive:
    for p in sorted(files, key=lambda item: item.relative_to(plugin).as_posix()):
        name = 'dps-maintenance-mode/' + p.relative_to(plugin).as_posix()
        assert '..' not in Path(name).parts
        info = zipfile.ZipInfo(name, date_time=(1980, 1, 1, 0, 0, 0))
        info.compress_type = zipfile.ZIP_DEFLATED
        info.create_system = 3
        info.external_attr = 0o100644 << 16
        archive.writestr(info, p.read_bytes())
with zipfile.ZipFile(archive_path) as archive:
    assert archive.testzip() is None
    assert 'dps-maintenance-mode/dps-maintenance-mode.php' in archive.namelist()
    assert all(name.startswith('dps-maintenance-mode/') for name in archive.namelist())
check_package(archive_path)
checksum = hashlib.sha256(archive_path.read_bytes()).hexdigest()
archive_path.with_suffix('.zip.sha256').write_text(checksum + '  ' + archive_path.name + '\n', encoding='utf-8')
notes = readme.split('= ' + version + ' =', 1)[1].split('\n= ', 1)[0].strip()
repository = 'https://github.com/OneScuzzie2k/dps-maintenance-mode'
metadata = {
    'name': 'DPS Maintenance Mode',
    'slug': 'dps-maintenance-mode',
    'version': version,
    'homepage': repository,
    'author': 'DP-Solutions',
    'author_homepage': 'https://dp-solutions.co.uk',
    'requires': re.search(r'Requires at least:\s*(\S+)', readme).group(1),
    'requires_php': re.search(r'Requires PHP:\s*(\S+)', readme).group(1),
    'download_url': repository + '/releases/download/v' + version + '/' + archive_path.name,
    'sections': {
        'description': 'Maintenance controls and a branded default page from DP-Solutions.',
        'changelog': '<ul>' + ''.join('<li>' + html.escape(line.lstrip('* ')) + '</li>' for line in notes.splitlines() if line.strip()) + '</ul>',
    },
}
(output / 'dps-maintenance-mode.json').write_text(json.dumps(metadata, indent=2) + '\n', encoding='utf-8')
(output / 'release-notes.md').write_text(notes + '\n\nInstall the ZIP asset on each site. Updates between DPS versions retain settings.\n', encoding='utf-8')
print(archive_path.resolve())
print(str(len(files)) + ' files; ZIP integrity and layout verified; SHA-256 ' + checksum)
