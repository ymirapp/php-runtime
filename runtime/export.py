"""Package /opt from the tested local image without running it under emulation."""

import argparse
import os
import subprocess
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo


def export_layer(image: str, platform: str, archive: Path) -> None:
    archive.parent.mkdir(parents=True, exist_ok=True)
    with TemporaryDirectory(dir=archive.parent) as directory:
        root = Path(directory) / 'opt'
        root.mkdir()
        container = subprocess.check_output(
            ['docker', 'create', '--pull=never', '--platform', platform, image, '.'], text=True
        ).strip()
        try:
            subprocess.run(['docker', 'cp', f'{container}:/opt/.', root], check=True)
        finally:
            subprocess.run(['docker', 'rm', '-v', container], check=True)

        output = Path(directory) / 'layer.zip'
        with ZipFile(output, 'w', compression=ZIP_DEFLATED, strict_timestamps=False) as layer:
            for path in sorted(root.rglob('*')):
                name = path.relative_to(root).as_posix()
                if path.is_symlink():
                    # ZipFile.write follows links, duplicating binaries and breaking the ymir/lib directory link.
                    entry = ZipInfo(name)
                    entry.external_attr = path.lstat().st_mode << 16
                    layer.writestr(entry, os.readlink(path))
                else:
                    layer.write(path, name)
        output.replace(archive)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('image')
    parser.add_argument('platform')
    parser.add_argument('archive', type=Path)
    args = parser.parse_args()
    export_layer(args.image, args.platform, args.archive)
