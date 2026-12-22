<?php

use ApkParser\Exceptions\ApkException;
use ApkParser\Parser;
use PHPUnit\Framework\TestCase;

class PackageInfoTest extends TestCase
{
    private const SAMPLE = __DIR__ . '/resources/EBHS.apk';

    public function testExistingApk(): void
    {
        $parser = new Parser(self::SAMPLE);
        $this->assertSame([
            'packageName' => 'com.cks.EBHS', 'versionName' => '1.0', 'versionCode' => 1,
        ], $parser->getPackageInfo());
        $this->assertSame([], $parser->getAllResources());
    }

    public function testTypedStringsWithoutRawValue(): void
    {
        $info = $this->readPackage($this->manifest(), 'invalid resource table');
        $this->assertSame([
            'packageName' => 'com.example.app', 'versionName' => '@0x7f050001', 'versionCode' => 10000,
        ], $info);
    }

    public function testVersionNameReferencesStringResource(): void
    {
        $zip = new ZipArchive();
        $zip->open(self::SAMPLE);
        $resources = $zip->getFromName('resources.arsc');
        $zip->close();

        $info = $this->readPackage($this->manifest(0x7f050001), $resources);
        $this->assertSame('EBHS', $info['versionName']);
    }

    /** @dataProvider invalidPackages */
    public function testRejectsInvalidPackage(?string $manifest, ?string $resources = null): void
    {
        $this->expectException(ApkException::class);
        $this->readPackage($manifest, $resources);
    }

    public function invalidPackages(): array
    {
        return [
            'missing manifest' => [null],
            'empty manifest' => [''],
            'oversized manifest' => [str_repeat('x', 2 * 1024 * 1024 + 1)],
            'plain XML' => ['<manifest/>'],
            'truncated XML' => [substr($this->manifest(), 0, -1)],
            'zero size chunk' => [substr_replace($this->manifest(), pack('V', 0), 12, 4)],
            'invalid string index' => [$this->manifest(null, 10000, 999)],
            'zero version code' => [$this->manifest(null, 0)],
            'missing resources' => [$this->manifest(0x7f050001)],
            'invalid resources' => [$this->manifest(0x7f050001), str_repeat("\0", 12)],
            'invalid resource chunk' => [$this->manifest(0x7f050001), pack('vvVVvvV', 2, 12, 20, 1, 1, 8, 0)],
        ];
    }

    private function readPackage(?string $manifest, ?string $resources = null): array
    {
        $file = tempnam(sys_get_temp_dir(), 'apk-info-');
        $zip = new ZipArchive();
        $zip->open($file, ZipArchive::OVERWRITE | ZipArchive::CREATE);
        $zip->addFromString('placeholder', '');
        if ($manifest !== null) {
            $zip->addFromString('AndroidManifest.xml', $manifest);
        }
        if ($resources !== null) {
            $zip->addFromString('resources.arsc', $resources);
        }
        $zip->close();

        try {
            $parser = new Parser($file);
            return $parser->getPackageInfo();
        } finally {
            if (isset($parser)) {
                $parser->getApkArchive()->close();
            }
            unlink($file);
        }
    }

    /** 构造只含一个根节点的 UTF-8 二进制清单，保留编译后的属性值。 */
    private function manifest(?int $reference = null, int $code = 10000, int $versionIndex = 5): string
    {
        $strings = ['manifest', 'package', 'versionName', 'versionCode', 'com.example.app', '@0x7f050001'];
        $offsets = $data = '';
        foreach ($strings as $string) {
            $offsets .= pack('V', strlen($data));
            $data .= pack('CC', strlen($string), strlen($string)) . $string . "\0";
        }
        $data .= str_repeat("\0", (4 - strlen($data) % 4) % 4);
        $start = 28 + strlen($offsets);
        $pool = pack('vvV6', 1, 28, $start + strlen($data), count($strings), 0, 256, $start, 0) . $offsets . $data;

        $attrs = pack('V5', -1, 1, -1, 0x03000008, 4)
            . pack('V5', -1, 2, -1, $reference === null ? 0x03000008 : 0x01000008, $reference ?? $versionIndex)
            . pack('V5', -1, 3, -1, 0x10000008, $code);
        $root = pack('vvV5v6', 0x102, 16, 36 + strlen($attrs), 1, -1, -1, 0, 20, 20, 3, 0, 0, 0)
            . $attrs . pack('vvV5', 0x103, 16, 24, 1, -1, -1, 0);

        return pack('vvV', 3, 8, 8 + strlen($pool) + strlen($root)) . $pool . $root;
    }
}
