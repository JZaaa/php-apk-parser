# PHP APK Parser

本库基于 [Tufan Baris Yildirim 的 php-apk-parser](https://github.com/tufanbarisyildirim/php-apk-parser)，用于在 PHP 服务端从单个 APK 读取包名、版本号和版本码。基础解析依赖 PHP 8.0+ 及 zip、mbstring、SimpleXML、libxml、JSON 扩展，无需 Java 或 Android SDK。

## 安装

```sh
composer require jzaaa/php-apk-parser
```

本库与上游共用 `ApkParser` 命名空间，同一项目只安装其中一个。

## 读取 APK 信息

```php
require __DIR__ . '/vendor/autoload.php';

$parser = new ApkParser\Parser($apkPath);
$info = $parser->getPackageInfo();
$targetSdk = $parser->getManifest()->getTargetSdkLevel();
```

- `packageName` 和 `versionName` 为非空字符串，`versionCode` 为正整数。缺失字段、超出 32 位有符号范围或非零 `versionCodeMajor` 会抛出 `ApkParser\Exceptions\ApkException`。
- 默认只读取二进制 `AndroidManifest.xml`，解压后上限为 2 MiB。仅当版本号引用资源时，才额外读取上限为 8 MiB 的 `resources.arsc`。支持直接引用的字符串，各配置的值须一致。资源缺失、间接引用或不支持的编码会导致解析失败。
- SDK 级别缺失时返回 `null`。遇到尚未收录的正整数级别时，保留级别并显示 `Android API N`。
- 服务端应另行比对预期包名和版本码。文件 SHA-256 在上传流程中计算，独立于清单解析。读取元数据不校验 APK 签名。
- 源码保留上游的资源、权限和 DEX 接口。只有 `getClasses()` 需要 Java 和反编译工具，发布归档排除 JAR、样包、测试和示例目录。

## 从源码试用

在库根目录运行以下命令。最后一个参数可换成本地 APK 文件路径。

```sh
composer install
php examples/PackageInfo.php test/resources/EBHS.apk
php vendor/bin/phpunit
```

示例输出为 `{"packageName":"com.cks.EBHS","versionName":"1.0","versionCode":1}`。命令失败时向标准错误输出原因，并返回非零退出码。

## Testing

Tests are powered by PHPUnit and can be run fully in Docker.

- Build the PHP test image: `make docker-build`
- Install dependencies in Docker: `make docker-install`
- Run tests in Docker: `make docker-test`
- Run code style checks in Docker (non-mutating): `make docker-lint`
- Run code style auto-fix in Docker: `make docker-format`
- Run PHP syntax/static checks in Docker: `make docker-static`
- Run the full verification pipeline in Docker: `make docker-check`
- Existing aliases are still available: `make test`, `make lint`

## 依赖与测试

本库忽略本地 `composer.lock`。CI 的测试矩阵覆盖 PHP 8.0 到 8.5，并在 PHP 8.2 上额外检查低版本依赖。

## Contributing

Fork the repo, make your changes, add your name to developers, and create a pull request with a comment that describe
your changes. That's all!
[Thanks to all contributers](https://github.com/tufanbarisyildirim/php-apk-parser/graphs/contributors)

## Thanks

Thanks JetBrains for the free open source license

<a href="https://www.jetbrains.com/?from=tufanbarisyildirim" target="_blank">
	<img src="https://resources.jetbrains.com/storage/products/company/brand/logos/jb_beam.png" width = "260" align=center  alt="Jetbrains"/>
</a>

### License

Apk Parser is [MIT licensed](./LICENSE.md).
