import stat
import subprocess
import unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import mock
from zipfile import ZipFile

from runtime import export


class ExportTest(unittest.TestCase):
    def setUp(self):
        self.archive = Path(self.enterContext(TemporaryDirectory())) / 'build/arm-php-85.zip'
        self.docker = self.enterContext(mock.patch.object(export, 'subprocess'))
        self.docker.check_output.return_value = 'container-id\n'

    def test_export_keeps_executables_and_relative_links_at_the_layer_root(self):
        def copy(command, check):
            if command[1] == 'rm':
                return
            self.assertEqual(['docker', 'cp', 'container-id:/opt/.'], command[:-1])
            root = command[-1]
            (root / 'bootstrap').write_bytes(b'bootstrap')
            (root / 'bootstrap').chmod(0o555)
            (root / 'bin').mkdir()
            (root / 'ymir/bin').mkdir(parents=True)
            (root / 'ymir/bin/php').write_bytes(b'php')
            (root / 'ymir/bin/php').chmod(0o755)
            (root / 'bin/php').symlink_to('../ymir/bin/php')
            (root / 'lib').mkdir()
            (root / 'ymir/lib').symlink_to('../lib')

        self.docker.run.side_effect = copy
        export.export_layer('tested:php-85', 'linux/arm64', self.archive)

        self.docker.check_output.assert_called_once_with(
            ['docker', 'create', '--pull=never', '--platform', 'linux/arm64', 'tested:php-85', '.'], text=True
        )
        self.docker.run.assert_called_with(['docker', 'rm', '-v', 'container-id'], check=True)
        with ZipFile(self.archive) as layer:
            self.assertEqual(b'php', layer.read('ymir/bin/php'))
            self.assertEqual(0o555, stat.S_IMODE(layer.getinfo('bootstrap').external_attr >> 16))
            self.assertEqual(0o755, stat.S_IMODE(layer.getinfo('ymir/bin/php').external_attr >> 16))
            for name, target in [('bin/php', b'../ymir/bin/php'), ('ymir/lib', b'../lib')]:
                self.assertTrue(stat.S_ISLNK(layer.getinfo(name).external_attr >> 16))
                self.assertEqual(target, layer.read(name))

    def test_failed_copy_removes_the_container_without_replacing_an_existing_zip(self):
        self.archive.parent.mkdir()
        self.archive.write_bytes(b'previous')
        self.docker.run.side_effect = [subprocess.CalledProcessError(1, 'docker cp'), None]
        with self.assertRaises(subprocess.CalledProcessError):
            export.export_layer('tested:php-85', 'linux/arm64', self.archive)
        self.docker.run.assert_called_with(['docker', 'rm', '-v', 'container-id'], check=True)
        self.assertEqual(b'previous', self.archive.read_bytes())
