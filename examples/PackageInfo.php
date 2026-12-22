<?php

use ApkParser\Exceptions\ApkException;
use ApkParser\Parser;

require __DIR__ . '/autoload.php';

if ($argc !== 2) {
    fwrite(STDERR, "用法：php examples/PackageInfo.php <APK 文件路径>\n");
    exit(2);
}

try {
    $info = (new Parser($argv[1]))->getPackageInfo();
    echo json_encode($info, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (ApkException | JsonException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
