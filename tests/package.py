"""Exercise the same package guard used by the build and release workflow."""
from pathlib import Path
import io
import sys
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
