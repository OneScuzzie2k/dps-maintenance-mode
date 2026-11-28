"""Reject release archives containing development files or an invalid layout."""
from pathlib import PurePosixPath
import argparse
import zipfile


def check_package(path):
    with zipfile.ZipFile(path) as archive:
        names = archive.namelist()
        if archive.testzip() is not None:
            raise ValueError('Release ZIP failed its integrity check')
        if 'dps-maintenance-mode/dps-maintenance-mode.php' not in names:
            raise ValueError('Release ZIP is missing the plugin entry file')
        if len(names) != len(set(names)):
            raise ValueError('Release ZIP contains duplicate paths')
        for name in names:
            parts = PurePosixPath(name.replace('\\', '/')).parts
            if not parts or parts[0] != 'dps-maintenance-mode' or '..' in parts:
                raise ValueError('Unexpected release ZIP path: ' + name)
            if any(part.lower() in ('.publish', 'tests') for part in parts):
                raise ValueError('Development directory in release ZIP: ' + name)


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('archives', nargs='+')
    args = parser.parse_args()
    for path in args.archives:
        check_package(path)
        print('Release ZIP layout and development-file exclusion verified: ' + path)
