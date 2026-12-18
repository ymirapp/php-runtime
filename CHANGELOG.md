# Changelog

## [1.24.6](https://github.com/ymirapp/php-runtime/compare/v1.24.5...v1.24.6) (2026-12-18)


### Bug Fixes

* Build php 7.2 to 8.1 with sury's backports of the php 8.2.37 security fixes ([002e423](https://github.com/ymirapp/php-runtime/commit/002e42347e8bdc86aa08d20b55919b477a31f07c))

## [1.24.5](https://github.com/ymirapp/php-runtime/compare/v1.24.4...v1.24.5) (2026-12-17)


### Bug Fixes

* Build php 7.2 to 8.1 from sury's latest republished source revisions ([af45628](https://github.com/ymirapp/php-runtime/commit/af4562809cf9fddd5290a7b0fb59d4e18b6c7b33))


### Dependency Changes

* Upgrade imagick to 7.1.2-38 ([18fca36](https://github.com/ymirapp/php-runtime/commit/18fca36a906dc1ac997c7db36c70a711206ea37d))
* Upgrade PHP runtimes for December security releases ([26891f8](https://github.com/ymirapp/php-runtime/commit/26891f8c4a96473a0dcc1d3c60f3993f4029c186))

## [1.24.4](https://github.com/ymirapp/php-runtime/compare/v1.24.3...v1.24.4) (2026-12-12)


### Bug Fixes

* Build php 7.2 to 8.1 from sury's latest republished source revisions ([352fedc](https://github.com/ymirapp/php-runtime/commit/352fedc26da285cedec5bcdb8edbbaa9ea2f527f))
* Build php 7.2 to 8.1 from sury's republished source revisions ([baf287a](https://github.com/ymirapp/php-runtime/commit/baf287adaa974f7f11379b10e2bad8e621fc81fd))
* Give php the cloudfront viewer ip for function url requests ([328ddec](https://github.com/ymirapp/php-runtime/commit/328ddecf59ad42de93c29b42fcf1f9d171bb3754))
* Set php-fpm output_buffering so streamed responses work ([f44a605](https://github.com/ymirapp/php-runtime/commit/f44a60504e124cae414db8d2aab0c32badbc4c74))


### Dependency Changes

* Upgrade imagick to 7.1.2-37 ([f3451fc](https://github.com/ymirapp/php-runtime/commit/f3451fc7970cd93b1ab7df4fad96e4007f9ad52f))
* Upgrade sqlite to 3.55.0 ([4ba6092](https://github.com/ymirapp/php-runtime/commit/4ba60923c9d38637c410d4d0cbe56a00c3efb00a))

## [1.24.3](https://github.com/ymirapp/php-runtime/compare/v1.24.2...v1.24.3) (2026-11-25)


### Bug Fixes

* Create the laravel and radicle configuration cache in php-fpm ([85dc07f](https://github.com/ymirapp/php-runtime/commit/85dc07f3e3dbd9fe04e255da273eef102757ddfe))
* Drop request headers with underscores in their name ([bbd3c48](https://github.com/ymirapp/php-runtime/commit/bbd3c48de282301aae567ada82b7b8309b51ffa4))
* Keep query strings intact so laravel signed urls verify ([8ce0c60](https://github.com/ymirapp/php-runtime/commit/8ce0c6053b0389f80a179ff5bfe827fbfba1eed6))
* Remove php-fpm's 30 second cpu time limit ([2fbc98c](https://github.com/ymirapp/php-runtime/commit/2fbc98c1b6e00116afd48d0cd5ca3f834e2c98d6))
* Remove the 5 second limit on php-fpm startup ([e933f7c](https://github.com/ymirapp/php-runtime/commit/e933f7c53b3dfdb93242b63fc7f63aec760f828a))
* Stop invalid utf-8 from breaking error reports and console output ([6fd265a](https://github.com/ymirapp/php-runtime/commit/6fd265aedd94e47396d33c09ac2b08e091aeff32))

## [1.24.2](https://github.com/ymirapp/php-runtime/compare/v1.24.1...v1.24.2) (2026-11-22)


### Bug Fixes

* Build php 7.2 to 8.1 from the latest sury source revisions ([7b9553a](https://github.com/ymirapp/php-runtime/commit/7b9553a90a70add612570056983b0e6a08312f95))
* Pass through php-fpm and console output lines that are already formatted ([ac8d6f5](https://github.com/ymirapp/php-runtime/commit/ac8d6f5c0fc1f639d008fa5173013b14ffca9f59))

## [1.24.1](https://github.com/ymirapp/php-runtime/compare/v1.24.0...v1.24.1) (2026-11-20)


### Bug Fixes

* Build every unsupported php runtime from sury security backports ([24207d0](https://github.com/ymirapp/php-runtime/commit/24207d0e2a50d47023f3a455050218a1075bdaea))

## [1.24.0](https://github.com/ymirapp/php-runtime/compare/v1.23.0...v1.24.0) (2026-11-19)


### Features

* Record php-fpm crashes for the application to report ([5d0d75a](https://github.com/ymirapp/php-runtime/commit/5d0d75a304d3caaab9deab311a991f79decee216))
* Record php-fpm request timeouts for the application to report ([acd49ae](https://github.com/ymirapp/php-runtime/commit/acd49ae23a77d86b263f4f1b60089b1305f387e5))


### Dependency Changes

* Upgrade PHP runtimes for November security releases ([29389bf](https://github.com/ymirapp/php-runtime/commit/29389bfa313f41d62477771bda500605b9bdf570))

## [1.23.0](https://github.com/ymirapp/php-runtime/compare/v1.22.2...v1.23.0) (2026-11-17)


### Features

* Pass the lambda request id to console and queue processes ([9b83e6f](https://github.com/ymirapp/php-runtime/commit/9b83e6ff01edbea76d0cadb7252c79c1dcf3f2f5))


### Bug Fixes

* Disable php session upload progress by default ([fd5572a](https://github.com/ymirapp/php-runtime/commit/fd5572a0b06b3fd1c591425bcdb52df6989ebad9))
* Fail when the lambda runtime api rejects a submission ([2b0067e](https://github.com/ymirapp/php-runtime/commit/2b0067e34f3606a4bfc1a106e94997a140ebf1d4))
* Only trust forwarded hosts that match the environment's domain names ([dfb0e4f](https://github.com/ymirapp/php-runtime/commit/dfb0e4f75b2e81ef3903e395568cfe202e4ebdbf))
* Return 502 when php-fpm fails to start a request ([24dcb8d](https://github.com/ymirapp/php-runtime/commit/24dcb8d68ba3bee1ce520db82a7fe840a0a9232a))


### Dependency Changes

* Upgrade imagick to 7.1.2-36 ([ba2da91](https://github.com/ymirapp/php-runtime/commit/ba2da91fc56519c02437e084288d98f0b4641d47))
* Upgrade monolog bridge to 2.0 ([dcdb622](https://github.com/ymirapp/php-runtime/commit/dcdb622a9897f255b21bf453f7f78e5d366b9ca8))
* Upgrade php 7.3 security backports to sury 7.3.33-37 ([9cdc252](https://github.com/ymirapp/php-runtime/commit/9cdc252b40dca6f69b5b0d94bfa0fc5c49a4163e))

## [1.22.2](https://github.com/ymirapp/php-runtime/compare/v1.22.1...v1.22.2) (2026-10-25)


### Bug Fixes

* Build legacy PHP runtimes from vendor security backports ([4367d84](https://github.com/ymirapp/php-runtime/commit/4367d8430e867633914a174badd43f62b740d133))
* Redact decrypted environment parsing errors ([e994508](https://github.com/ymirapp/php-runtime/commit/e994508ecd8919ffb7bfdecd812f31e2e565c565))


### Dependency Changes

* Updated composer dependencies ([0db0a0d](https://github.com/ymirapp/php-runtime/commit/0db0a0d100d7083e1e979f23eab3da819caea5b6))
* Upgrade imagick to 7.1.2-34 ([c4a02f3](https://github.com/ymirapp/php-runtime/commit/c4a02f37436786393e9ac6f7f6b501e8379f674a))
* Upgrade sqlite to 3.54.1 ([7e67571](https://github.com/ymirapp/php-runtime/commit/7e67571462084cf6a3be2dcd57f7a66372bcded4))

## [1.22.1](https://github.com/ymirapp/php-runtime/compare/v1.22.0...v1.22.1) (2026-10-21)


### Dependency Changes

* Upgrade PHP runtimes for October security releases ([711827f](https://github.com/ymirapp/php-runtime/commit/711827f83c7585b2bb1197ffcc79e49b3bbc6c13))

## [1.22.0](https://github.com/ymirapp/php-runtime/compare/v1.21.1...v1.22.0) (2026-10-13)


### Features

* Add support for private application health checks ([63d8e25](https://github.com/ymirapp/php-runtime/commit/63d8e2584cf99e4cb1eed5a5b0b92f926785ce11))

## [1.21.1](https://github.com/ymirapp/php-runtime/compare/v1.21.0...v1.21.1) (2026-10-08)


### Dependency Changes

* Updated composer dependencies ([f9403e1](https://github.com/ymirapp/php-runtime/commit/f9403e13070186a15f292867c68344ab52598821))
* Upgrade `actions/checkout` to version 5 ([ce65ed9](https://github.com/ymirapp/php-runtime/commit/ce65ed9106a784d2e775529bdcb94caa819ae291))
* Upgrade imagick to 7.1.2-32 ([30eed29](https://github.com/ymirapp/php-runtime/commit/30eed29b3bfa311547a3131f0711825238505a88))
* Upgrade sqlite to 3.53.4 ([0818e04](https://github.com/ymirapp/php-runtime/commit/0818e0471358c546a62fe50d97d205f5b17aa8d2))
* Upgrade to php 8.2.34 ([efd865a](https://github.com/ymirapp/php-runtime/commit/efd865aa30a93608a78c5d6344534b8417a84625))
* Upgrade to php 8.3.35 ([09f39e5](https://github.com/ymirapp/php-runtime/commit/09f39e556a6ac380c659d8d4501c8b0aea4e8419))
* Upgrade to php 8.4.26 ([ea3719a](https://github.com/ymirapp/php-runtime/commit/ea3719a87019109db49c21eb3ce95fe1e37e3f11))
* Upgrade to php 8.5.11 ([df4f909](https://github.com/ymirapp/php-runtime/commit/df4f90967ce66e6bb626924652894cf1f1912885))

## [1.21.0](https://github.com/ymirapp/php-runtime/compare/v1.20.0...v1.21.0) (2026-07-18)


### Features

* Add runtime maintenance mode support ([35ea720](https://github.com/ymirapp/php-runtime/commit/35ea720ddf488ac21237031fc9896fa7881d54a1))


### Bug Fixes

* Don't fail if encrypted environment file is missing ([2b3951f](https://github.com/ymirapp/php-runtime/commit/2b3951f3d65ca9ca5300057c174fb79c372748ef))


### Dependency Changes

* Upgrade imagick to 7.1.2-27 ([0de63bb](https://github.com/ymirapp/php-runtime/commit/0de63bb517f8a44e86896dbecf3db6f132ab6cb0))
* Upgrade to php 8.2.32 ([e2a878a](https://github.com/ymirapp/php-runtime/commit/e2a878a26f82a85e3520996d2204132186bba814))
* Upgrade to php 8.3.32 ([fbbf993](https://github.com/ymirapp/php-runtime/commit/fbbf993f8bcc8a5f17e0ec6a42032a8c22e30b11))
* Upgrade to php 8.4.23 ([275e9bc](https://github.com/ymirapp/php-runtime/commit/275e9bc1c809a4e60b76914a0212c85efe0eb027))
* Upgrade to php 8.5.8 ([5aaec15](https://github.com/ymirapp/php-runtime/commit/5aaec1598c4c2432ca4152328e5060ac52202bf4))

## [1.20.0](https://github.com/ymirapp/php-runtime/compare/v1.19.4...v1.20.0) (2026-07-02)


### Features

* Support encrypted environment file ([bbf3f2c](https://github.com/ymirapp/php-runtime/commit/bbf3f2c9ef73471599a884eeae806a7d4fb8d17e))

## [1.19.4](https://github.com/ymirapp/php-runtime/compare/v1.19.3...v1.19.4) (2026-06-30)


### Bug Fixes

* Strip leading `php` from php console payloads ([c3302d6](https://github.com/ymirapp/php-runtime/commit/c3302d6a75215dbf57f7c5fe9d90e95f1e45156f))


### Dependency Changes

* Updated composer dependencies ([1cda050](https://github.com/ymirapp/php-runtime/commit/1cda05093531df54064b94ae96d03ed7eb0af2fa))
* Upgrade imagick to 7.1.2-26 ([31fd499](https://github.com/ymirapp/php-runtime/commit/31fd499e6026524ee0fc4eeec0ffcfc638d405b9))
* Upgrade relay to 0.30.0 ([d722012](https://github.com/ymirapp/php-runtime/commit/d722012a51199836698c429fae7cb45dc5ebd178))
* Upgrade sqlite to 3.53.3 ([5dd2e5b](https://github.com/ymirapp/php-runtime/commit/5dd2e5b1144a179de526f3a603e1a2bc65bc14a4))
* Upgrade to php 8.4.22 ([be01c69](https://github.com/ymirapp/php-runtime/commit/be01c691f6ba5c0ac9e619363887d9aa071040ae))
* Upgrade to php 8.5.7 ([d315688](https://github.com/ymirapp/php-runtime/commit/d315688659c6bbaced5f0e3a43d24b90bac5f29d))

## [1.19.3](https://github.com/ymirapp/php-runtime/compare/v1.19.2...v1.19.3) (2026-05-16)


### Bug Fixes

* Flush streamed sqs process output ([56fa193](https://github.com/ymirapp/php-runtime/commit/56fa193d8faa23baa96ad6f3805d62f1969a3c6c))

## [1.19.2](https://github.com/ymirapp/php-runtime/compare/v1.19.1...v1.19.2) (2026-05-16)


### Bug Fixes

* Stream sqs queue process output ([866185d](https://github.com/ymirapp/php-runtime/commit/866185dc9f50f5bdf2e10183d688889e58fd8e23))


### Dependency Changes

* Updated composer dependencies ([374f1cf](https://github.com/ymirapp/php-runtime/commit/374f1cf04866502d297db5712aa917eeba41fb6f))
* Upgrade imagick to 7.1.2-22 ([afce65a](https://github.com/ymirapp/php-runtime/commit/afce65ab2e9c3c194553122cb72e86e173661f1f))
* Upgrade relay to 0.22.0 ([8e1ddae](https://github.com/ymirapp/php-runtime/commit/8e1ddaeea55cecc40f79428294f9a11afcd8dfa5))
* Upgrade sqlite to 3.53.1 ([bf76b7c](https://github.com/ymirapp/php-runtime/commit/bf76b7cd298cd42a1672a4a7b1998e978b48b303))
* Upgrade to php 8.2.31 ([c5bf53c](https://github.com/ymirapp/php-runtime/commit/c5bf53c9c4c8e5e0bbb29a79dd13cee0fd214aa2))
* Upgrade to php 8.3.31 ([3955008](https://github.com/ymirapp/php-runtime/commit/39550082e2d8a422b70db8f63a445c9171eb2ac2))
* Upgrade to php 8.4.21 ([a5c130f](https://github.com/ymirapp/php-runtime/commit/a5c130f20683c8fad99f2410b7d2922e20520261))
* Upgrade to php 8.5.6 ([89bfee7](https://github.com/ymirapp/php-runtime/commit/89bfee7246eeb66ec9ee602b15843547f77b3fad))

## [1.19.1](https://github.com/ymirapp/php-runtime/compare/v1.19.0...v1.19.1) (2026-03-30)


### Bug Fixes

* Set openssl ca trust store for php 7.2-8.0 images ([ba6fdc1](https://github.com/ymirapp/php-runtime/commit/ba6fdc1a76aa860e364b01c6bbbb19142916aaaf))

## [1.19.0](https://github.com/ymirapp/php-runtime/compare/v1.18.3...v1.19.0) (2026-03-23)


### Features

* Add acorn sqs handler ([5fae426](https://github.com/ymirapp/php-runtime/commit/5fae42623c0cc442642dfad4b1b81494ebbdee07))

## [1.18.3](https://github.com/ymirapp/php-runtime/compare/v1.18.2...v1.18.3) (2026-03-09)


### Bug Fixes

* Add php-fpm `log_limit` to prevent long stderr messages from being truncated ([c28ee5f](https://github.com/ymirapp/php-runtime/commit/c28ee5ff6231f9d9136ef9ff60e1d66fa3086c64))
* Restart php-fpm and retry once after fastcgi connect failure ([5cb8808](https://github.com/ymirapp/php-runtime/commit/5cb880870451cb63ba0c34c03a6168470070f28d))
* Write php-fpm errors to stderr ([e24bd86](https://github.com/ymirapp/php-runtime/commit/e24bd862bedcfc4b3d24e90fba52ae65f5b59cf1))

## [1.18.2](https://github.com/ymirapp/php-runtime/compare/v1.18.1...v1.18.2) (2026-03-07)


### Bug Fixes

* Force `APP_RUNNING_IN_CONSOLE=true` when initializing laravel-based applications ([3d9f490](https://github.com/ymirapp/php-runtime/commit/3d9f490c67ba8b6f05ee0249a181acb2458521ef))

## [1.18.1](https://github.com/ymirapp/php-runtime/compare/v1.18.0...v1.18.1) (2026-03-07)


### Bug Fixes

* Remove `--no-ansi` from radicle acorn cache initialization command ([a76ab05](https://github.com/ymirapp/php-runtime/commit/a76ab052af166748e721b6e7e321c7b4e4cfad83))
* Throw exception if we're unable to connect to php-fpm ([32e7843](https://github.com/ymirapp/php-runtime/commit/32e78432a20bb67aa1cd227546f62bad0f031023))

## [1.18.0](https://github.com/ymirapp/php-runtime/compare/v1.17.3...v1.18.0) (2026-03-04)


### Features

* Add `PhpScriptApplication` as a `_HANDLER`-based fallback ([5a7b69d](https://github.com/ymirapp/php-runtime/commit/5a7b69d513f9052904d1cc175ef858df35387900))
* Add event handler for laravel ([67d6040](https://github.com/ymirapp/php-runtime/commit/67d60404742462a47935a34e67a846504e545f16))
* Add laravel handler for sqs events ([51ae7a6](https://github.com/ymirapp/php-runtime/commit/51ae7a61c8809841895baf15643062852f194e90))
* Add postgres extension ([7b57af1](https://github.com/ymirapp/php-runtime/commit/7b57af1410555a50dea06ea3e017f8466c2bfd78))
* Add queue function runtime ([74c440e](https://github.com/ymirapp/php-runtime/commit/74c440e8483601b22e844ff5e86a509ff7cbb734))
* Add request and trace id to http requests and responses ([3cd567d](https://github.com/ymirapp/php-runtime/commit/3cd567d110b463752c5fc8f13d85845e7c8795bb))
* Create a dynamic timeout for php-fpm based on remaining execution time ([6cd929f](https://github.com/ymirapp/php-runtime/commit/6cd929febbee99be01e5015f54679d04554d4ccc))
* Disable jit and switch to storing opcode in a file cache ([5c774cc](https://github.com/ymirapp/php-runtime/commit/5c774ccb841ad03485878936aba87f0b619be108))
* Set command timeout based on remaining time ([8c594ff](https://github.com/ymirapp/php-runtime/commit/8c594fff3aa8576e5b4ec23f76bd7b1d3f5f06fb))
* Switch to `lru` for relay `eviction_policy` ([838bf8f](https://github.com/ymirapp/php-runtime/commit/838bf8f9a98671a403520c3dfd9e55aa29ff9de7))
* Switch to using `CloudWatchFormatter` from ymir monolog library ([6f1eeb3](https://github.com/ymirapp/php-runtime/commit/6f1eeb358237a324c6544adaa74c0d3b0a18c79f))


### Bug Fixes

* Make `memory_limit` match the maximum allowed memory for lambdas ([b18fc2f](https://github.com/ymirapp/php-runtime/commit/b18fc2fb21be1c8a72f62029fcd2cd982e5bf56f))


### Dependency Changes

* Updated composer dependencies ([7fcaab7](https://github.com/ymirapp/php-runtime/commit/7fcaab793fcff9b61bd63df93e5e7d9dab707b9c))
* Upgrade sqlite to 3.51.2 ([c976911](https://github.com/ymirapp/php-runtime/commit/c976911e2b6d656e51394aa55a2b943246ea9a4c))
* Upgrade to monolog 2.0 ([59f7150](https://github.com/ymirapp/php-runtime/commit/59f7150bcd5e0866c4b21860b9bbb9558abe27d6))
* Upgrade to php 8.3.30 ([3d89271](https://github.com/ymirapp/php-runtime/commit/3d892714e8350590ea47c49a7194ab5cc3e367ff))
* Upgrade to php 8.4.18 ([997e4ab](https://github.com/ymirapp/php-runtime/commit/997e4ab7dda2cee0f85139da0204ec7d02764684))
* Upgrade to php 8.5.3 ([a7d9143](https://github.com/ymirapp/php-runtime/commit/a7d91435ce5623f5afbeda27878e26aaac9a65f8))

## [1.17.3](https://github.com/ymirapp/php-runtime/compare/v1.17.2...v1.17.3) (2026-01-24)


### Bug Fixes

* Preserve `src` and `templates` directory structure in zip layers ([0ce0e58](https://github.com/ymirapp/php-runtime/commit/0ce0e583c2036e85abff8ce1668c3b8e2eb95050))

## [1.17.2](https://github.com/ymirapp/php-runtime/compare/v1.17.1...v1.17.2) (2026-01-23)


### Bug Fixes

* Reduce zip layer size ([2953929](https://github.com/ymirapp/php-runtime/commit/2953929ccf4a91b2c4431443bae0ec28a1d94e83))

## [1.17.1](https://github.com/ymirapp/php-runtime/compare/v1.17.0...v1.17.1) (2026-01-23)


### Bug Fixes

* Fix missing transient dependencies and autoloader paths in zip layers ([20088de](https://github.com/ymirapp/php-runtime/commit/20088de7524a059ea4e578b97829562f98e2ffec))

## [1.17.0](https://github.com/ymirapp/php-runtime/compare/v1.16.0...v1.17.0) (2026-01-08)


### Features

* Upgrade to al2023 ([581a307](https://github.com/ymirapp/php-runtime/commit/581a3072ec85e64b55bb36aef36bf5c1846cf016))

## [1.16.0](https://github.com/ymirapp/php-runtime/compare/v1.15.4...v1.16.0) (2026-01-07)


### Features

* Add php 8.5 ([28eb125](https://github.com/ymirapp/php-runtime/commit/28eb1252f8e8761f4f2d78e4c02ee9374a480267))


### Bug Fixes

* Kill the lambda container if we get a `ReadFailedException` exception ([1c95fcb](https://github.com/ymirapp/php-runtime/commit/1c95fcb1e07b6d40a6fcaab10c984cc0346c17f3))


### Dependency Changes

* Upgrade imagick extension to 3.8.1 ([a9a710b](https://github.com/ymirapp/php-runtime/commit/a9a710b53a26ba6b248ebd79f8a76defb070da0c))
* Upgrade imagick to 7.1.2-12 ([83500ed](https://github.com/ymirapp/php-runtime/commit/83500ed1c0bc24a88ab7d5b79ee12a360c1334c8))
* Upgrade relay to 0.20.0 ([758a083](https://github.com/ymirapp/php-runtime/commit/758a0834b8217cd97eaaa45c5d82ecd58e456aa5)), closes [#35](https://github.com/ymirapp/php-runtime/issues/35)
* Upgrade sqlite to 3.51.1 ([10c244c](https://github.com/ymirapp/php-runtime/commit/10c244c48c3ac160aec03ca6518666006bd968ca))
* Upgrade to php 8.1.34 ([9e6343c](https://github.com/ymirapp/php-runtime/commit/9e6343c01af3014e6e1d1f9685c27c6024f7e131))
* Upgrade to php 8.2.30 ([40802b0](https://github.com/ymirapp/php-runtime/commit/40802b026636905290e3401be2c35c688a79f0a8))
* Upgrade to php 8.3.29 ([6dcac6e](https://github.com/ymirapp/php-runtime/commit/6dcac6ec67e932011c0186976189ceb539aad11d))
* Upgrade to php 8.4.16 ([a944801](https://github.com/ymirapp/php-runtime/commit/a9448017fa7bbd7aa97b749605fdeb0b086bb9a4))

## [1.15.4](https://github.com/ymirapp/php-runtime/compare/v1.15.3...v1.15.4) (2025-11-16)


### Dependency Changes

* Updated composer dependencies ([2ceca69](https://github.com/ymirapp/php-runtime/commit/2ceca698ff5d3bc47596f21c6ae60f8f5d849c33))
* Upgrade curl to 8.17.0 ([8a7781a](https://github.com/ymirapp/php-runtime/commit/8a7781ab1451cbeb31f6e3b10b89be935ac18ea5))
* Upgrade imagick to 7.1.2-8 ([efe1a49](https://github.com/ymirapp/php-runtime/commit/efe1a498c1a6ae9a05f4d4629297d0641ef207e8))
* Upgrade nghttp2 to 1.66.0 ([fe8b590](https://github.com/ymirapp/php-runtime/commit/fe8b590dca8bc39107e382dd19ed9a52e22d428b))
* Upgrade php versions ([e94cbaa](https://github.com/ymirapp/php-runtime/commit/e94cbaa7e4b17c68c57d15aeb7a0aa976431d065))
* Upgrade relay to 0.12.1 ([8e61f4d](https://github.com/ymirapp/php-runtime/commit/8e61f4d3d73c0673b29bc235c3efdc67e113737d))
* Upgrade sqlite to 3.51.0 ([99c93e0](https://github.com/ymirapp/php-runtime/commit/99c93e050324c7ae4089baac42c9c4933f93fc32))

## [1.15.3](https://github.com/ymirapp/php-runtime/compare/v1.15.2...v1.15.3) (2025-08-23)


### Dependency Changes

* Updated composer dependencies ([ab7968c](https://github.com/ymirapp/php-runtime/commit/ab7968c78179ca2c18945c53ab59f32fc903a201))
* Upgrade curl to 8.15.0 ([21a750c](https://github.com/ymirapp/php-runtime/commit/21a750c691909a85b782cead845b0a7748b0be41))
* Upgrade imagick to 7.1.2-1 ([f88bd21](https://github.com/ymirapp/php-runtime/commit/f88bd21fcf5ab7e57781afb202575a53381726f2))
* Upgrade libde265 to 1.0.16 ([8f76dca](https://github.com/ymirapp/php-runtime/commit/8f76dca04b93b973aa0d89ea199f6fb66247ebce))
* Upgrade libwebp to 1.6.0 ([0acc651](https://github.com/ymirapp/php-runtime/commit/0acc6510cfce23a0a0c9a13895e887036a04a571))
* Upgrade nghttp2 to 1.66.0 ([d4328b6](https://github.com/ymirapp/php-runtime/commit/d4328b69760b0b1fff88df20d503c1596407d2f6))
* Upgrade php versions ([688b610](https://github.com/ymirapp/php-runtime/commit/688b610b311d754e0624310a7c50e9983222a894))
* Upgrade relay to 0.11.1 ([ffca105](https://github.com/ymirapp/php-runtime/commit/ffca105f00c45e4babd228d47081ca9651da20f0))
* Upgrade sqlite to 3.50.4 ([1aa0a61](https://github.com/ymirapp/php-runtime/commit/1aa0a618ed4537a3ea5a98a94f67f3c501457f04))

## [1.15.2](https://github.com/ymirapp/php-runtime/compare/v1.15.1...v1.15.2) (2025-06-27)


### Dependency Changes

* Upgrade curl to 8.14.1 ([17a6a2c](https://github.com/ymirapp/php-runtime/commit/17a6a2cf3cfc1d1c3c98122b752e6bb5920e5758))
* Upgrade imagick extension to 3.8.0 ([5091e1f](https://github.com/ymirapp/php-runtime/commit/5091e1f41b0cd3b262b0f958f8ceccd41e6c5e48))
* Upgrade imagick to 7.1.1-47 ([6e92b87](https://github.com/ymirapp/php-runtime/commit/6e92b8728c2c5b3c0e8efc067dcf34687ca19722))
* Upgrade libzip to 1.11.4 ([0c0ae5d](https://github.com/ymirapp/php-runtime/commit/0c0ae5d763e3eb6266843cc4176f1fd490fc13a7))
* Upgrade relay to 0.11.0 ([239fad2](https://github.com/ymirapp/php-runtime/commit/239fad2a72e7c986a4fa0ef48f9cca585e530b58))

## [1.15.1](https://github.com/ymirapp/php-runtime/compare/v1.15.0...v1.15.1) (2025-06-24)


### Bug Fixes

* `jit_buffer_size` cannot go over 128M on aarch64 ([6ae62bb](https://github.com/ymirapp/php-runtime/commit/6ae62bbcd47d3ca6ce593e501483dda9bb276463))

## [1.15.0](https://github.com/ymirapp/php-runtime/compare/v1.14.0...v1.15.0) (2025-04-15)


### Features

* Don't display deprecation notices when the runtime is starting ([abd781b](https://github.com/ymirapp/php-runtime/commit/abd781beacb6e720312fe4c9103d85c3dcce93db))


### Bug Fixes

* Revert `jit` option to default `tracing` mode ([39d0fff](https://github.com/ymirapp/php-runtime/commit/39d0fffe21389165eb01387ed07036f10c228639))

## [1.14.0](https://github.com/ymirapp/php-runtime/compare/v1.13.0...v1.14.0) (2025-03-22)


### Features

* Add event handler for radicle ([c0bde25](https://github.com/ymirapp/php-runtime/commit/c0bde25e613593d9e692af4fd74a2bd54fb922d3))
* Turn on jit opcache for all php 8 releases ([12ac157](https://github.com/ymirapp/php-runtime/commit/12ac1575ed93e16052a3c57f742de36851a5efe1))

## [1.13.0](https://github.com/ymirapp/php-runtime/compare/v1.12.4...v1.13.0) (2025-01-21)


### Features

* Add php 8.4 ([ff14738](https://github.com/ymirapp/php-runtime/commit/ff1473811243a5241763832c7c0cdb072f3690a1))
* Switch to compiling libwebp ([4014aa9](https://github.com/ymirapp/php-runtime/commit/4014aa921c9fe4f4ce39e89e2c8c2d22dd988f52))
* Switch to compiling sqlite ([ea275ae](https://github.com/ymirapp/php-runtime/commit/ea275ae37fa8917f2a3fc70e401a032e5d178795))
* Switch to compiling zlib ([e2ebd02](https://github.com/ymirapp/php-runtime/commit/e2ebd02757c1a43fbd3291b1429f64cfcc6786e7))


### Bug Fixes

* Downgrade libheif to fix build issue ([8448abc](https://github.com/ymirapp/php-runtime/commit/8448abc9a0594ef42d1c06adc1281608677fc774))
* Downgrade libxml2 version to fix pear install on older php versions ([796b13c](https://github.com/ymirapp/php-runtime/commit/796b13c95e4e25caf0c8fa9e0b009efdd71ec699))
* Fix broken libsodium build ([1cd905f](https://github.com/ymirapp/php-runtime/commit/1cd905f60bbef1bced5de87feff3505e25262ec5))

## [1.12.4](https://github.com/ymirapp/php-runtime/compare/v1.12.3...v1.12.4) (2024-12-20)


### Bug Fixes

* Send output from running console commands to logger ([cfd2460](https://github.com/ymirapp/php-runtime/commit/cfd246014b82be4245436db7f33851e48764eb55))

## [1.12.3](https://github.com/ymirapp/php-runtime/compare/v1.12.2...v1.12.3) (2024-11-23)


### Bug Fixes

* Don't rewrite `/wp-login.php` requests with bedrock ([fb29448](https://github.com/ymirapp/php-runtime/commit/fb29448fb275e5ca6422c340b36cbce4fc6f23c3))

## [1.12.2](https://github.com/ymirapp/php-runtime/compare/v1.12.1...v1.12.2) (2024-06-04)


### Bug Fixes

* event file should always be in the `/web` directory with bedrock ([1620020](https://github.com/ymirapp/php-runtime/commit/16200204b704df165088c24f33042e6a51ae4e9d))

## [1.12.1](https://github.com/ymirapp/php-runtime/compare/v1.12.0...v1.12.1) (2024-03-01)


### Bug Fixes

* fix broken curl build by adding libpsl ([70729cf](https://github.com/ymirapp/php-runtime/commit/70729cf630fe180382628870bc57e15c8820fe80))
* fix libheif build process ([85cb429](https://github.com/ymirapp/php-runtime/commit/85cb429b64dac11ace02fd44d9720ebb8bdfc262))

## [1.12.0](https://github.com/ymirapp/php-runtime/compare/v1.11.2...v1.12.0) (2024-02-13)


### Features

* add php 8.3 ([db3ed1c](https://github.com/ymirapp/php-runtime/commit/db3ed1c21cf5395f8e5a5a9fe9b6f9d4c9d2b514))

## [1.11.2](https://github.com/ymirapp/php-runtime/compare/v1.11.1...v1.11.2) (2023-11-28)


### Bug Fixes

* use php 8.2 version of the relay extension ([857b858](https://github.com/ymirapp/php-runtime/commit/857b8587aa40bc73d0b24a4a7e15af3d999f63bd))

## [1.11.1](https://github.com/ymirapp/php-runtime/compare/v1.11.0...v1.11.1) (2023-11-16)


### Bug Fixes

* base64 encoded `body` can be larger than original `body` ([eaf85f2](https://github.com/ymirapp/php-runtime/commit/eaf85f2a5f4778c90c2216cb81773a970d37913b))

## [1.11.0](https://github.com/ymirapp/php-runtime/compare/v1.10.2...v1.11.0) (2023-11-10)


### Features

* add php 8.2 ([5a9fa6a](https://github.com/ymirapp/php-runtime/commit/5a9fa6a1e949b6bccac110257951679d7d23b3af))


### Bug Fixes

* remove support for `x-forwarded-for` header ([b23993e](https://github.com/ymirapp/php-runtime/commit/b23993eaa6642a4a4071fb57f73bdf69658f4a6e))
