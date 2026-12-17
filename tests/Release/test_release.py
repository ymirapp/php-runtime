"""Exercise the release commands without credentials or a live AWS account."""

import base64
import hashlib
import json
import threading
import unittest
from concurrent.futures import ThreadPoolExecutor
from contextlib import redirect_stderr
from functools import partial
from io import StringIO
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import mock

from botocore.exceptions import ClientError

from runtime import release


class PublishTest(unittest.TestCase):
    def setUp(self):
        self.build = Path(self.enterContext(TemporaryDirectory()))
        self.directory = self.build / 'release'
        self.enterContext(mock.patch.object(release, 'BUILD', self.build))
        self.enterContext(mock.patch.object(release, 'REGIONS', ['us-east-1', 'us-west-2']))
        self.enterContext(mock.patch.object(release, 'LAYERS', {'arm-php-85': 'ARM', 'php-85': 'x86'}))
        for layer in release.LAYERS:
            (self.build / f'{layer}.zip').write_bytes(layer.encode())

        self.output = self.enterContext(mock.patch('builtins.print'))
        self.clock = self.enterContext(mock.patch.object(release, 'time'))
        self.clock.time.return_value = 1234567890
        self.session = self.enterContext(mock.patch.object(release.boto3, 'Session'))
        self.s3 = mock.Mock()
        self.s3.delete_objects.return_value = {}
        self.clients = {region: mock.Mock() for region in release.REGIONS}
        for region, client in self.clients.items():
            client.publish_layer_version.side_effect = lambda LayerName, region=region, **kwargs: {
                'LayerVersionArn': f'arn:aws:lambda:{region}:070635646305:layer:{LayerName}:10'
            }
        self.client = self.clients['us-west-2']
        self.session.return_value.client.side_effect = lambda service, region_name: {
            's3': self.s3,
            'lambda': self.clients[region_name],
        }[service]

    def test_force_preserves_profile_architectures_and_cleanup_in_the_selected_region(self):
        release.main(['publish', 'release', '--from-region=us-west-2', '--force'])

        self.session.assert_called_once_with(profile_name='release')
        self.client.list_layer_versions.assert_not_called()
        bucket = self.s3.create_bucket.call_args.kwargs['Bucket']
        self.assertRegex(bucket, r'^ymir-layer-us-west-2-[a-f0-9]{32}$')
        self.s3.create_bucket.assert_called_once_with(
            Bucket=bucket, CreateBucketConfiguration={'LocationConstraint': 'us-west-2'}
        )
        for layer, description, architecture in [('arm-php-85', 'ARM', 'arm64'), ('php-85', 'x86', 'x86_64')]:
            self.client.publish_layer_version.assert_any_call(
                LayerName=f'ymir-{layer}',
                Description=description,
                CompatibleArchitectures=[architecture],
                CompatibleRuntimes=['provided.al2'],
                Content={'S3Bucket': bucket, 'S3Key': f'{layer}.zip'},
            )
        self.s3.delete_objects.assert_called_once_with(
            Bucket=bucket, Delete={'Objects': [{'Key': 'arm-php-85.zip'}, {'Key': 'php-85.zip'}], 'Quiet': True}
        )
        self.s3.delete_bucket.assert_called_once_with(Bucket=bucket)
        logs = '\n'.join(call.args[0] for call in self.output.call_args_list)
        for phase in [
            'Hash archives',
            'Upload archives',
            'Publish versions',
            f'Clean up {bucket}',
            'publish',
        ]:
            self.assertRegex(logs, rf'{phase}: \d+\.\d\ds')

    def test_independent_publishers_in_the_same_second_use_distinct_buckets_in_every_region(self):
        uploading = threading.Barrier(4, timeout=5)
        self.s3.put_object.side_effect = lambda **kwargs: uploading.wait()
        with ThreadPoolExecutor(max_workers=2) as pool:
            list(pool.map(release.main, [['publish', '--force', '--from-layer', 'php-85']] * 2))
        self.clock.sleep.assert_not_called()
        buckets = [call.kwargs['Bucket'] for call in self.s3.create_bucket.call_args_list]
        self.assertEqual(4, len(set(buckets)))
        for region, client in self.clients.items():
            published = [call.kwargs['Content']['S3Bucket'] for call in client.publish_layer_version.call_args_list]
            self.assertEqual(2, len(published))
            self.assertCountEqual([b for b in buckets if b.startswith(f'ymir-layer-{region}-')], published)
        self.assertCountEqual(buckets, [call.kwargs['Bucket'] for call in self.s3.put_object.call_args_list])
        self.assertCountEqual(buckets, [call.kwargs['Bucket'] for call in self.s3.delete_bucket.call_args_list])

    def test_permission_grants_stay_with_the_original_run_after_a_newer_version_is_published(self):
        self.enterContext(mock.patch.object(release, 'REGIONS', ['us-west-2']))
        self.enterContext(mock.patch.object(release, 'LAYERS', {'php-85': 'x86'}))
        arn = 'arn:aws:lambda:us-west-2:070635646305:layer:ymir-php-85'
        self.client.publish_layer_version.side_effect = [{'LayerVersionArn': f'{arn}:{n}'} for n in (10, 11)]
        newer = self.build / 'newer'
        for directory in (self.directory, newer):
            release.main(['publish', '--force', '--release-dir', str(directory)])

        release.main(['permissions', '--release-dir', str(self.directory)])
        self.client.list_layer_versions.assert_not_called()
        self.assertEqual(10, self.client.add_layer_version_permission.call_args.kwargs['VersionNumber'])
        for directory, number in [(self.directory, 10), (newer, 11)]:
            self.assertEqual(
                {'us-west-2': {'php-85': f'{arn}:{number}'}}, json.loads((directory / 'layers.json').read_text())
            )
            self.assertIn(f"'php-85' => '{arn}:{number}'", (directory / 'layers.php').read_text())

    def test_existing_release_directory_is_rejected_before_publishing(self):
        self.directory.mkdir()
        manifest = self.directory / 'layers.json'
        manifest.write_text('previous')
        with self.assertRaises(FileExistsError):
            release.main(['publish', '--release-dir', str(self.directory)])
        self.session.assert_not_called()
        self.assertEqual('previous', manifest.read_text())

    def test_filtered_runs_cannot_produce_incomplete_manifests(self):
        for option in ['--from-region=us-west-2', '--from-layer=php-85']:
            with self.subTest(option=option), redirect_stderr(StringIO()) as errors:
                with self.assertRaises(SystemExit) as error:
                    release.main(['publish', option, '--release-dir', str(self.directory)])
                self.assertEqual(2, error.exception.code)
                self.assertIn('--release-dir requires all regions and layers', errors.getvalue())
        self.session.assert_not_called()
        self.assertFalse(self.directory.exists())

    def test_missing_published_arn_blocks_manifests_and_preserves_the_archives(self):
        self.enterContext(mock.patch.object(release, 'REGIONS', ['us-west-2']))
        self.client.publish_layer_version.side_effect = lambda **kwargs: {}
        with self.assertRaisesRegex(ValueError, 'Unexpected layer ARN'):
            release.main(['publish', '--force', '--release-dir', str(self.directory)])
        self.assertEqual([], list(self.directory.iterdir()))
        self.s3.delete_objects.assert_not_called()

    def test_partial_delete_reports_all_failed_keys_and_keeps_the_bucket(self):
        self.s3.delete_objects.return_value = {
            'Errors': [
                {'Key': 'php-85.zip', 'Code': 'AccessDenied'},
                {'Key': 'arm-php-85.zip', 'Code': 'InternalError'},
            ]
        }
        with self.assertRaisesRegex(
            RuntimeError, 'us-west-2.*ymir-layer-us-west-2-.*php-85.zip.*AccessDenied.*arm-php-85.zip.*InternalError'
        ):
            release.main(['publish', '--force', '--from-region', 'us-west-2'])
        self.s3.delete_bucket.assert_not_called()

    def test_resume_skips_the_matching_region_and_uploads_only_the_changed_zip(self):
        digest = base64.b64encode(hashlib.sha256(b'php-85').digest()).decode()
        east, west = self.clients['us-east-1'], self.clients['us-west-2']
        self.enterContext(mock.patch.object(release, 'LAYERS', {'php-85': 'x86'}))
        east.list_layer_versions.return_value = {'LayerVersions': [{'Version': 17}]}
        east.get_layer_version.return_value = {'Content': {'CodeSha256': 'old'}}
        west.list_layer_versions.return_value = {'LayerVersions': [{'Version': 19}]}
        matching = 'arn:aws:lambda:us-west-2:070635646305:layer:ymir-php-85:19'
        west.get_layer_version.return_value = {'Content': {'CodeSha256': digest}, 'LayerVersionArn': matching}

        release.main(['publish', '--release-dir', str(self.directory)])
        release.main(['permissions', '--release-dir', str(self.directory)])

        east.get_layer_version.assert_called_once_with(LayerName='ymir-php-85', VersionNumber=17)
        west.get_layer_version.assert_called_once_with(LayerName='ymir-php-85', VersionNumber=19)
        west.publish_layer_version.assert_not_called()
        self.assertEqual(19, west.add_layer_version_permission.call_args.kwargs['VersionNumber'])
        self.assertEqual(matching, json.loads((self.directory / 'layers.json').read_text())['us-west-2']['php-85'])
        bucket = self.s3.create_bucket.call_args.kwargs['Bucket']
        self.s3.create_bucket.assert_called_once_with(Bucket=bucket)
        self.s3.put_object.assert_called_once_with(
            Bucket=bucket, Key='php-85.zip', Body=mock.ANY, ChecksumSHA256=digest
        )
        east.publish_layer_version.assert_called_once()

    def test_zip_replaced_after_hashing_cannot_be_published(self):
        self.enterContext(mock.patch.object(release, 'REGIONS', ['us-west-2']))
        self.enterContext(mock.patch.object(release, 'LAYERS', {'php-85': 'x86'}))
        self.s3.create_bucket.side_effect = lambda **kwargs: (self.build / 'php-85.zip').write_bytes(b'replacement')

        def upload(Body, ChecksumSHA256, **kwargs):
            if base64.b64encode(hashlib.sha256(Body.read()).digest()).decode() != ChecksumSHA256:
                raise ClientError({'Error': {'Code': 'BadDigest'}}, 'PutObject')

        self.s3.put_object.side_effect = upload
        with self.assertRaisesRegex(ClientError, 'BadDigest'):
            release.main(['publish', '--force', '--release-dir', str(self.directory)])
        self.client.publish_layer_version.assert_not_called()
        self.assertEqual([], list(self.directory.iterdir()))

    def test_matching_hash_cannot_pin_a_different_version_than_the_one_inspected(self):
        self.client.list_layer_versions.return_value = {'LayerVersions': [{'Version': 19}]}
        self.client.get_layer_version.return_value = {
            'Content': {'CodeSha256': base64.b64encode(hashlib.sha256(b'php-85').digest()).decode()},
            'LayerVersionArn': 'arn:aws:lambda:us-west-2:070635646305:layer:ymir-php-85:20',
        }
        with self.assertRaisesRegex(ValueError, 'Unexpected version for us-west-2/php-85, expected 19'):
            release.main(['publish', '--from-region=us-west-2', '--from-layer=php-85'])
        self.s3.create_bucket.assert_not_called()

    def test_concurrent_resume_checks_keep_only_the_changed_archive(self):
        inspecting = threading.Barrier(2, timeout=5)

        def inspect(LayerName, **kwargs):
            inspecting.wait()
            digest = base64.b64encode(hashlib.sha256(b'arm-php-85').digest()).decode()
            return {
                'Content': {'CodeSha256': digest if LayerName == 'ymir-arm-php-85' else 'old'},
                'LayerVersionArn': f'arn:aws:lambda:us-west-2:070635646305:layer:{LayerName}:17',
            }

        self.client.list_layer_versions.return_value = {'LayerVersions': [{'Version': 17}]}
        self.client.get_layer_version.side_effect = inspect
        self.enterContext(mock.patch.object(release, 'REGIONS', ['us-west-2']))
        release.main(['publish', '--release-dir', str(self.directory)])
        self.s3.delete_objects.assert_called_once_with(
            Bucket=mock.ANY, Delete={'Objects': [{'Key': 'php-85.zip'}], 'Quiet': True}
        )
        self.assertEqual('ymir-php-85', self.client.publish_layer_version.call_args.kwargs['LayerName'])
        layers = json.loads((self.directory / 'layers.json').read_text())['us-west-2']
        self.assertEqual(['arm-php-85', 'php-85'], list(layers))
        self.assertEqual(['17', '10'], [arn.split(':')[-1] for arn in layers.values()])

    def test_missing_version_or_failed_inspection_does_not_skip_an_archive(self):
        self.client.list_layer_versions.side_effect = [{'LayerVersions': []}, ClientError({}, 'ListLayerVersions')]
        release.main(['publish', '--from-region', 'us-west-2'])
        self.assertEqual(2, self.client.publish_layer_version.call_count)

    def test_missing_archive_aborts_before_creating_a_bucket(self):
        (self.build / 'php-85.zip').unlink()
        with self.assertRaises(FileNotFoundError):
            release.main(['publish', '--force'])
        self.s3.create_bucket.assert_not_called()

    def test_four_uploads_overlap_and_a_free_slot_is_refilled_before_the_others_finish(self):
        layers = ['php-81', 'php-82', 'php-83', 'php-84', 'php-85']
        for layer in layers:
            (self.build / f'{layer}.zip').touch()
        first_four = threading.Barrier(4, timeout=5)
        fifth_started = threading.Event()

        def upload(Key, **kwargs):
            if Key == 'php-85.zip':
                fifth_started.set()
                return
            first_four.wait()
            if Key != 'php-81.zip':
                self.assertTrue(fifth_started.wait(5))

        self.s3.put_object.side_effect = upload
        release.upload_archives(
            self.s3, 'us-east-1', 'bucket', {layer: release.archive_hash(layer) for layer in layers}, 1
        )
        self.assertEqual(5, self.s3.put_object.call_count)

    def test_only_failed_uploads_retry_with_backoff_and_a_fresh_stream(self):
        bodies = {'arm-php-85.zip': [], 'php-85.zip': []}

        def upload(Key, Body, **kwargs):
            bodies[Key].append(Body.read())
            if Key == 'php-85.zip' and len(bodies[Key]) < 3:
                raise ClientError({}, 'PutObject')

        self.s3.put_object.side_effect = upload
        release.main(['publish', '--force', '--from-region', 'us-west-2'])
        self.assertEqual({'arm-php-85.zip': [b'arm-php-85'], 'php-85.zip': [b'php-85'] * 3}, bodies)
        self.assertEqual([mock.call(0.25), mock.call(0.5)], self.clock.sleep.call_args_list)

    def test_exhausted_uploads_stop_scheduling_and_leave_the_bucket_without_publishing(self):
        layers = {f'php-8{i}': 'x86' for i in range(6)}
        for layer in layers:
            (self.build / f'{layer}.zip').touch()
        self.s3.put_object.side_effect = ClientError({}, 'PutObject')
        with mock.patch.object(release, 'LAYERS', layers), self.assertRaises(ClientError):
            release.main(['publish', '--force', '--upload-retries=2', '--from-region=us-west-2'])
        keys = [call.kwargs['Key'] for call in self.s3.put_object.call_args_list]
        self.assertCountEqual([f'php-8{i}.zip' for i in range(4)] * 2, keys)
        self.client.publish_layer_version.assert_not_called()
        self.s3.delete_objects.assert_not_called()
        self.s3.delete_bucket.assert_not_called()

    def test_partial_lambda_failure_preserves_the_archives_and_stops_scheduling_regions(self):
        regions = ['us-east-1', 'us-west-1', 'us-west-2', 'eu-west-1', 'eu-west-2']
        publishing = threading.Barrier(4, timeout=5)

        def publish(region, LayerName, **kwargs):
            if LayerName == 'ymir-php-85':
                publishing.wait()
                raise ClientError({}, 'PublishLayerVersion')
            return {'LayerVersionArn': f'arn:aws:lambda:{region}:070635646305:layer:{LayerName}:10'}

        for region in regions:
            self.clients[region] = mock.Mock()
            self.clients[region].publish_layer_version.side_effect = partial(publish, region)
        with mock.patch.object(release, 'REGIONS', regions), self.assertRaises(ClientError):
            release.main(['publish', '--force', '--release-dir', str(self.directory)])
        self.assertEqual([], list(self.directory.iterdir()))
        self.clients[regions[-1]].publish_layer_version.assert_not_called()
        self.assertEqual(4, self.s3.create_bucket.call_count)
        self.s3.delete_objects.assert_not_called()
        self.s3.delete_bucket.assert_not_called()


class ManifestTest(unittest.TestCase):
    def setUp(self):
        self.enterContext(mock.patch('builtins.print'))
        self.manifest = Path(self.enterContext(TemporaryDirectory())) / 'layers.json'
        self.permissions = ['permissions', '--release-dir', str(self.manifest.parent)]
        self.session = self.enterContext(mock.patch.object(release.boto3, 'Session')).return_value
        self.client = self.session.client.return_value

    def test_pinned_versions_reproduce_both_release_manifests_in_configuration_order(self):
        reference = release.RUNTIME.parent / 'layers.json'
        versions = json.loads(reference.read_text())
        pinned = {region: dict(reversed(layers.items())) for region, layers in reversed(versions.items())}
        with mock.patch.object(release, 'REGIONS', list(versions)), mock.patch.object(
            release, 'LAYERS', next(iter(versions.values()))
        ):
            release.write_manifests(self.manifest.parent, pinned)

        for suffix in ['.php', '.json']:
            self.assertEqual(reference.with_suffix(suffix).read_bytes(), self.manifest.with_suffix(suffix).read_bytes())

    def test_permissions_concurrently_grant_public_read_on_the_exact_versions(self):
        arn = 'arn:aws:lambda:us-east-1:070635646305:layer:ymir-'
        layers = {'php-85': f'{arn}php-85:42', 'arm-php-85': f'{arn}arm-php-85:35'}
        self.manifest.write_text(json.dumps({'us-east-1': layers}))
        granting = threading.Barrier(2, timeout=5)
        self.client.add_layer_version_permission.side_effect = lambda **kwargs: granting.wait()
        with mock.patch.object(release, 'REGIONS', ['us-east-1']), mock.patch.object(release, 'LAYERS', layers):
            release.main(self.permissions)
        self.assertEqual(2, self.client.add_layer_version_permission.call_count)
        for layer, version in [('php-85', 42), ('arm-php-85', 35)]:
            self.client.add_layer_version_permission.assert_any_call(
                LayerName=arn + layer,
                VersionNumber=version,
                Action='lambda:GetLayerVersion',
                Principal='*',
                StatementId=mock.ANY,
            )

    def test_failed_permission_stops_the_release_before_the_next_region(self):
        layers = {'php-85': 'x86'}
        regions = ['us-east-1', 'us-west-2']
        self.manifest.write_text(
            json.dumps({r: {'php-85': f'arn:aws:lambda:{r}:070635646305:layer:ymir-php-85:42'} for r in regions})
        )
        self.client.add_layer_version_permission.side_effect = ClientError({}, 'AddLayerVersionPermission')
        with mock.patch.object(release, 'REGIONS', regions), mock.patch.object(
            release, 'LAYERS', layers
        ), self.assertRaises(ClientError):
            release.main(self.permissions)
        self.client.add_layer_version_permission.assert_called_once()

    def test_mismatched_layer_aborts_before_granting_any_permissions(self):
        layers = {
            'arm-php-85': 'arn:aws:lambda:us-west-2:070635646305:layer:ymir-arm-php-85:41',
            'php-85': 'arn:aws:lambda:us-west-2:070635646305:layer:other:42',
        }
        self.manifest.write_text(json.dumps({'us-west-2': layers}))
        self.enterContext(mock.patch.object(release, 'REGIONS', ['us-west-2']))
        self.enterContext(mock.patch.object(release, 'LAYERS', layers))
        with self.assertRaisesRegex(ValueError, 'Unexpected layer ARN'):
            release.main(self.permissions)
        self.client.add_layer_version_permission.assert_not_called()
