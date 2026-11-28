"""Exercise the same package guard used by the build and release workflow."""
from pathlib import Path
import io
import sys
import subprocess
import tempfile
import json
import zipfile

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'scripts'))
from check_release_zip import check_package

for forbidden in (
    'dps-maintenance-mode/tests/security.php',
    'dps-maintenance-mode/.publish/source.json',
    'dps-maintenance-mode/vendor/example/tests/test.php',
    'dps-maintenance-mode/TESTS/test.php',
    'dps-maintenance-mode\\.publish\\source.json',
):
    buffer = io.BytesIO()
    with zipfile.ZipFile(buffer, 'w') as archive:
        archive.writestr('dps-maintenance-mode/dps-maintenance-mode.php', '<?php')
        archive.writestr(forbidden, 'development fixture')
    buffer.seek(0)
    try:
        check_package(buffer)
    except ValueError:
        continue
    raise AssertionError('Package guard accepted ' + forbidden)
print('Package guard rejected all 5 development-directory fixtures.')

root = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory() as directory:
    subprocess.run([sys.executable, str(root / 'scripts/build_release.py'), '--output-dir', directory], check=True, stdout=subprocess.PIPE)
    metadata = json.loads((Path(directory) / 'dps-maintenance-mode.json').read_text(encoding='utf-8'))
    version = metadata['version']
    archive_name = 'DPS-Maintenance-Mode-' + version + '.zip'
    assert (Path(directory) / archive_name).is_file()
    assert metadata['slug'] == 'dps-maintenance-mode'
    assert metadata['download_url'] == 'https://github.com/OneScuzzie2k/dps-maintenance-mode/releases/download/v' + version + '/' + archive_name
    assert metadata['requires_php'] == '7.4'
    assert metadata['sections']['changelog'].startswith('<ul>')
    check_package(Path(directory) / archive_name)
print('Release metadata matches the generated installable ZIP.')
