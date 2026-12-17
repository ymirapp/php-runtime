<p align="center">
    <a href="https://ymirapp.com" target="_blank" align="center">
        <img src="https://cdn-std.droplr.net/files/acc_680806/69fc3k" width="280">
    </a>
</p>

# Ymir PHP Runtime

[![Actions Status](https://github.com/ymirapp/php-runtime/workflows/Continuous%20Integration/badge.svg)](https://github.com/ymirapp/php-runtime/actions)

[Ymir][1] PHP runtime for [AWS Lambda][2].

## Acknowledgements

This PHP runtime wouldn't exist without the tireless work of [Matthieu Napoli][3] and the rest of the [bref][4] contributors. 
Most of the code to compile PHP started from their implementation. The initial inspiration for the PHP code comes from an 
[interview][5] between [Adam Wathan][6] and [Taylor Otwell][7] about [Laravel Valet][8].

[![Built with Depot](https://depot.dev/badges/built-with-depot.svg)](https://depot.dev/?utm_source=Ymir)

## How to use the runtime

The runtime layers are publicly available. You can just add one to your Lambda function. You'll find all the current layer ARN in the `layers.json` or `layers.php` files. 

## Contributing

Install dependencies using composer:

```console
$ composer install
```

Run tests using phpunit:

```console
$ vendor/bin/phpunit
```

Run the release tests with Python 3.12 in a virtual environment. They do not require AWS credentials or Docker.

```console
$ python -m pip install -r requirements-dev.txt
$ python -B -m unittest discover -s tests/Release
```

The `Publish release` workflow exports `/opt` from each verified Docker image with `runtime/export.py` and runs PHP from the extracted ZIP. Each release attempt uses its own temporary S3 buckets and a new `--release-dir`. The publisher records the exact versions Lambda returned or whose hashes matched the ZIPs. The workflow grants access to those versions before copying the manifests into the repository.

Up to four regions publish at once. If publishing fails, active regions can finish. Check the log for temporary buckets left by failed regions. To resume, restore the original ZIPs in `build/` and rerun `publish` across all regions with a **new** release directory. It skips matching versions unless you pass `--force`. Filtered runs can publish individual layers but cannot produce release manifests.

If only the permission step failed, rerun `permissions` with the **same** `--release-dir` so it uses the pinned versions. For a workflow failure, download `release-manifests-<run_id>-<run_attempt>` from the failed attempt and extract it into a new directory. Run `python runtime/release.py permissions --release-dir <directory>` from the same commit. This grants access only. It does not commit the manifests or tag the release. Retrying can add duplicate policy statements for versions that already granted access.

Both commands accept an optional AWS profile. Run `python runtime/release.py publish --help` for the available options.

## Links

 * [Documentation][9]

[1]: https://ymirapp.com
[2]: https://aws.amazon.com/lambda/
[3]: https://github.com/mnapoli
[4]: https://github.com/brefphp/bref
[5]: https://fullstackradio.com/120
[6]: https://github.com/adamwathan
[7]: https://github.com/taylorotwell
[8]: https://github.com/laravel/valet
[9]: https://docs.ymirapp.com
