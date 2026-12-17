"""Publish runtime layers, refresh their version manifests and grant public access."""

import argparse
import base64
import hashlib
import json
import time
from collections.abc import Callable, Iterable, Iterator
from concurrent.futures import FIRST_COMPLETED, ThreadPoolExecutor, wait
from contextlib import contextmanager
from itertools import islice
from pathlib import Path
from time import perf_counter
from uuid import uuid4

import boto3
from botocore.exceptions import BotoCoreError, ClientError

RUNTIME = Path(__file__).resolve().parent
BUILD = RUNTIME.parent / 'build'
LAYERS = json.loads((RUNTIME / 'layers.json').read_text())
REGIONS = json.loads((RUNTIME / 'regions.json').read_text())
REGION_CONCURRENCY = 4
LAYER_CONCURRENCY = 4


@contextmanager
def timed(phase: str) -> Iterator[None]:
    start = perf_counter()
    try:
        yield
    except Exception as error:
        error.add_note(phase)
        print(f'{phase} failed after {perf_counter() - start:.2f}s')
        raise
    else:
        print(f'{phase}: {perf_counter() - start:.2f}s')


def run_bounded(items: Iterable[str], action: Callable[[str], None], limit: int) -> None:
    # Submitting the entire queue would start more work while the executor drains after a failure.
    remaining = iter(items)
    with ThreadPoolExecutor(max_workers=limit) as pool:
        pending = {pool.submit(action, item) for item in islice(remaining, limit)}
        while pending:
            done, pending = wait(pending, return_when=FIRST_COMPLETED)
            for future in done:
                future.result()
            pending.update(pool.submit(action, item) for item in islice(remaining, len(done)))


def archive_hash(layer: str) -> str:
    with (BUILD / f'{layer}.zip').open('rb') as archive:
        return base64.b64encode(hashlib.file_digest(archive, 'sha256').digest()).decode('ascii')


def matching_version(client, region: str, layer: str, digest: str) -> str | None:
    name = f'ymir-{layer}'
    try:
        versions = client.list_layer_versions(LayerName=name, MaxItems=1).get('LayerVersions')
        if not versions or 'Version' not in versions[0]:
            return None

        number = versions[0]['Version']
        version = client.get_layer_version(LayerName=name, VersionNumber=number)
    except (BotoCoreError, ClientError):
        print(f'[{region}]: "{layer}" layer could not be inspected for resume; uploading')
        return None

    if version.get('Content', {}).get('CodeSha256') != digest:
        return None

    arn = version.get('LayerVersionArn', '')
    if version_number(region, layer, arn) != number:
        raise ValueError(f'Unexpected version for {region}/{layer}, expected {number}')
    print(f'[{region}]: "{arn}" matches the archive; skipping upload and publish')
    return arn


def upload_archives(s3, region: str, bucket: str, hashes: dict[str, str], attempts: int) -> None:
    def upload(layer: str) -> None:
        key = f'{layer}.zip'
        print(f'[{region}]: "{layer}" layer upload started')
        for attempt in range(1, attempts + 1):
            try:
                with (BUILD / key).open('rb') as archive:
                    s3.put_object(Bucket=bucket, Key=key, Body=archive, ChecksumSHA256=hashes[layer])
                break
            except (BotoCoreError, ClientError) as error:
                if attempt == attempts:
                    raise
                print(f'[{region}]: "{layer}" layer upload failed (attempt {attempt}/{attempts}): {error}')
                time.sleep(0.25 * 2 ** (attempt - 1))
        print(f'[{region}]: "{layer}" layer upload completed')

    run_bounded(hashes, upload, LAYER_CONCURRENCY)


def publish_regions(
    profile: str | None, regions: list[str], hashes: dict[str, str], force: bool, attempts: int
) -> dict[str, dict[str, str]]:
    versions = {region: {} for region in regions}

    def publish_region(region: str) -> None:
        # Boto3 clients can be shared between threads, but sessions cannot.
        session = boto3.Session(profile_name=profile)
        client = session.client('lambda', region_name=region)
        pinned = versions[region]

        def inspect(layer: str) -> str | None:
            return matching_version(client, region, layer, hashes[layer])

        layers = list(hashes)
        if not force:
            with timed(f'[{region}] Resume checks'), ThreadPoolExecutor(max_workers=LAYER_CONCURRENCY) as pool:
                for layer, arn in zip(layers, pool.map(inspect, layers), strict=True):
                    if arn is not None:
                        pinned[layer] = arn
            layers = [layer for layer in layers if layer not in pinned]
            if not layers:
                print(f'[{region}]: All selected layers are already published; skipping region')
                return

        bucket = f'ymir-layer-{region}-{uuid4().hex}'
        s3 = session.client('s3', region_name=region)
        with timed(f'[{region}] Create {bucket}'):
            if region == 'us-east-1':
                s3.create_bucket(Bucket=bucket)
            else:
                s3.create_bucket(Bucket=bucket, CreateBucketConfiguration={'LocationConstraint': region})

        with timed(f'[{region}] Upload archives'):
            upload_archives(s3, region, bucket, {layer: hashes[layer] for layer in layers}, attempts)
        with timed(f'[{region}] Publish versions'):
            pinned.update(publish_layers(client, region, bucket, layers))
        with timed(f'[{region}] Clean up {bucket}'):
            objects = [{'Key': f'{layer}.zip'} for layer in layers]
            result = s3.delete_objects(Bucket=bucket, Delete={'Objects': objects, 'Quiet': True})
            if result.get('Errors'):
                errors = ', '.join(f'{error["Key"]} ({error["Code"]})' for error in result['Errors'])
                raise RuntimeError(f'[{region}] Could not delete from {bucket}: {errors}')
            s3.delete_bucket(Bucket=bucket)

    run_bounded(regions, publish_region, REGION_CONCURRENCY)
    return versions


def publish_layers(client, region: str, bucket: str, layers: list[str]) -> dict[str, str]:
    def publish(layer: str) -> str:
        result = client.publish_layer_version(
            LayerName=f'ymir-{layer}',
            Description=LAYERS[layer],
            CompatibleArchitectures=['arm64' if layer.startswith('arm-') else 'x86_64'],
            CompatibleRuntimes=['provided.al2'],
            Content={'S3Bucket': bucket, 'S3Key': f'{layer}.zip'},
        )
        arn = result.get('LayerVersionArn', '')
        version_number(region, layer, arn)
        print(f'[{region}]: "{arn}" layer created')
        return arn

    with ThreadPoolExecutor(max_workers=len(layers)) as pool:
        return dict(zip(layers, pool.map(publish, layers), strict=True))


def layer_arn(region: str, layer: str) -> str:
    return f'arn:aws:lambda:{region}:070635646305:layer:ymir-{layer}'


def version_number(region: str, layer: str, arn: str) -> int:
    name, _, version = arn.rpartition(':')
    if name != layer_arn(region, layer) or not version.isdecimal() or int(version) < 1:
        raise ValueError(f'Unexpected layer ARN for {region}/{layer}')
    return int(version)


def write_manifests(directory: Path, pinned: dict[str, dict[str, str]]) -> None:
    versions = {region: {layer: pinned[region][layer] for layer in LAYERS} for region in REGIONS}
    php = ['[']
    for region, layers in versions.items():
        php.append(f"  '{region}' => [")
        for layer, arn in layers.items():
            php.append(f"    '{layer}' => '{arn}',")
        php.append('  ],')
    php.append(']')

    (directory / 'layers.php').write_text('\n'.join(php))
    (directory / 'layers.json').write_text(json.dumps(versions, indent=4))


def grant_permissions(session, directory: Path) -> None:
    versions = json.loads((directory / 'layers.json').read_text())
    numbers = {
        region: {layer: version_number(region, layer, versions[region][layer]) for layer in LAYERS}
        for region in REGIONS
    }
    for region, layers in numbers.items():
        client = session.client('lambda', region_name=region)

        def grant(layer: str) -> None:
            client.add_layer_version_permission(
                Action='lambda:GetLayerVersion',
                LayerName=layer_arn(region, layer),
                Principal='*',
                StatementId=str(int(time.time())),
                VersionNumber=layers[layer],
            )

        with timed(f'[{region}] Grant public access'):
            run_bounded(layers, grant, LAYER_CONCURRENCY)


def main(argv: list[str] | None = None) -> None:
    parser = argparse.ArgumentParser(description=__doc__, allow_abbrev=False)
    commands = parser.add_subparsers(dest='command', required=True)
    publish = commands.add_parser('publish', allow_abbrev=False)
    publish.add_argument('--from-region', choices=REGIONS, default=REGIONS[0])
    publish.add_argument('--from-layer', choices=LAYERS, default=next(iter(LAYERS)))
    publish.add_argument('--upload-retries', type=int, default=3, help='Maximum upload attempts per ZIP')
    publish.add_argument('--force', action='store_true', help='Publish even when the latest ZIP matches')
    publish.add_argument(
        '--release-dir', type=Path, help='Write both manifests to a new directory (full releases only)'
    )
    permissions = commands.add_parser('permissions', allow_abbrev=False)
    permissions.add_argument('--release-dir', type=Path, required=True, help='Directory written by publish')
    for command in (publish, permissions):
        command.add_argument('profile', nargs='?', help='AWS profile (defaults to the AWS credential chain)')

    args = parser.parse_args(argv)
    with timed(args.command):
        if args.command == 'permissions':
            grant_permissions(boto3.Session(profile_name=args.profile), args.release_dir)
            return

        if args.upload_retries < 1:
            publish.error('--upload-retries must be greater than 0')

        layers = list(LAYERS)
        regions = REGIONS[REGIONS.index(args.from_region) :]
        if args.release_dir and (regions != REGIONS or args.from_layer != layers[0]):
            publish.error('--release-dir requires all regions and layers')

        with timed('Hash archives'):
            hashes = {layer: archive_hash(layer) for layer in layers[layers.index(args.from_layer) :]}
        if args.release_dir:
            args.release_dir.mkdir(parents=True)
        pinned = publish_regions(args.profile, regions, hashes, args.force, args.upload_retries)
        if args.release_dir:
            with timed('Write manifests'):
                write_manifests(args.release_dir, pinned)


if __name__ == '__main__':
    main()
