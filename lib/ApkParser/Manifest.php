<?php

namespace ApkParser;

use ApkParser\Exceptions\ApkException;

/**
 * This file is part of the Apk Parser package.
 *
 * (c) Tufan Baris Yildirim <tufanbarisyildirim@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
class Manifest extends Xml
{
    /**
     * @deprecated Permission metadata now comes from ManifestXmlElement + lang/*.permissions.json.
     * Kept as an empty compatibility shim to avoid breaking static property access.
     * @var array
     */
    public static $permissions = array();

    /**
     * @deprecated Permission metadata now comes from ManifestXmlElement + lang/*.permissions.json.
     * Kept as an empty compatibility shim to avoid breaking static property access.
     * @var array
     */
    public static $permission_flags = array();
    private $xmlParser;
    private $attrs = null;
    private $meta = null;

    /**
     * @param XmlParser $xmlParser
     */
    public function __construct(XmlParser $xmlParser)
    {
        $this->xmlParser = $xmlParser;
    }

    /**
     * @return Application
     * @throws Exceptions\XmlParserException
     */
    public function getApplication()
    {
        return $this->getXmlObject()->getApplication();
    }

    /**
     * get SimleXmlElement created from AndroidManifest.xml
     *
     * @param mixed $className
     * @return ManifestXmlElement|\SimpleXMLElement
     * @throws Exceptions\XmlParserException
     */
    public function getXmlObject($className = '\ApkParser\ManifestXmlElement')
    {
        return $this->xmlParser->getXmlObject($className);
    }

    /**
     * Get Application Permissions
     * @param string $lang
     * @return array
     * @throws Exceptions\XmlParserException
     */
    public function getPermissions($lang = 'en')
    {
        return $this->getXmlObject()->getPermissions($lang);
    }

    /**
     * Get Application Permissions
     * @return array
     * @throws Exceptions\XmlParserException
     */
    public function getPermissionsRaw()
    {
        return $this->getXmlObject()->getPermissionsRaw();
    }

    /**
     * Android Package Name
     * @return string
     * @throws \Exception
     */
    public function getPackageName()
    {
        return $this->getAttribute('package');
    }

    /**
     * @param $attributeName
     * @return mixed
     * @throws \Exception
     */
    private function getAttribute($attributeName)
    {
        if ($this->attrs === null) {
            $xmlObj = $this->getXmlObject();
            $vars = get_object_vars($xmlObj->attributes());
            $this->attrs = $vars['@attributes'] ?? [];
        }

        if (!isset($this->attrs[$attributeName])) {
            throw new ApkException("缺少 AndroidManifest.xml 属性 " . $attributeName);
        }

        return $this->attrs[$attributeName];
    }

    /**
     * Application Version Name
     * @return string
     * @throws \Exception
     */
    public function getVersionName()
    {
        return $this->getAttribute('versionName');
    }

    public function getVersionNameResourceId(): ?string
    {
        return $this->xmlParser->getRootAttributeReference('versionName');
    }

    /**
     * Application Version Code
     * @return int
     * @throws \Exception
     */
    public function getVersionCode()
    {
        $code = self::parseInteger($this->getAttribute('versionCode'), 'versionCode');
        if (isset($this->attrs['versionCodeMajor'])
            && self::parseInteger($this->attrs['versionCodeMajor'], 'versionCodeMajor') !== 0) {
            throw new ApkException('不支持带非零 versionCodeMajor 的长版本码');
        }
        return $code;
    }

    /** 清单中的数字可能保留十进制原文，也可能由二进制 XML 解码为 0x 前缀。 */
    private static function parseInteger(string $value, string $name): int
    {
        if (preg_match('/^0x[0-9a-f]{1,8}$/iD', $value)) {
            $number = hexdec($value);
        } elseif (preg_match('/^[0-9]{1,10}$/D', $value)) {
            $number = (float) $value;
        } else {
            throw new ApkException("无效的清单数值 $name");
        }

        if ($number > 0x7fffffff) {
            throw new ApkException("清单数值 $name 超出 Android 整数范围");
        }
        return (int) $number;
    }

    /**
     * @return bool
     * @throws Exceptions\XmlParserException
     */
    public function isDebuggable()
    {
        $application = $this->getApplication();
        $debuggable = $application->getAttr('debuggable');

        // Keep compatibility for manifests where debuggable is exposed on root attrs.
        if ($debuggable === null && $this->attrs !== null && array_key_exists('debuggable', $this->attrs)) {
            $debuggable = $this->attrs['debuggable'];
        }

        if ($debuggable === null) {
            return false;
        }

        return $this->parseBooleanValue($debuggable);
    }

    /**
     * Parse Android boolean-ish attribute values safely.
     *
     * @param mixed $value
     * @return bool
     */
    private function parseBooleanValue($value)
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return ((int)$value) !== 0;
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return false;
            }
            if (preg_match('/^0x[0-9a-f]+$/i', $value) === 1) {
                return hexdec($value) !== 0;
            }
            if (is_numeric($value)) {
                return ((float)$value) !== 0.0;
            }

            $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($bool !== null) {
                return $bool;
            }
        }

        return (bool)$value;
    }

    /**
     * @param $name
     * @return mixed|null
     * @throws Exceptions\XmlParserException
     */
    public function getMetaData($name)
    {
        if ($this->meta === null) {
            $xmlObj = $this->getXmlObject();
            $nodes = $xmlObj->xpath('//meta-data');
            $this->meta = array();

            foreach ($nodes as $node) {
                $nodeAttrs = get_object_vars($node->attributes());
                $nodeName = $nodeAttrs['@attributes']['name'];
                if (array_key_exists('value', $nodeAttrs['@attributes'])) {
                    $this->meta[$nodeName] = $nodeAttrs['@attributes']['value'];
                } elseif (array_key_exists('resource', $nodeAttrs['@attributes'])) {
                    $this->meta[$nodeName] = $nodeAttrs['@attributes']['resource'];
                }
            }
        }
        return array_key_exists($name, $this->meta) ? $this->meta[$name] : null;
    }

    public function getMinSdk()
    {
        $level = $this->getMinSdkLevel();
        return $level === null ? null : new AndroidPlatform($level);
    }

    public function getMinSdkLevel()
    {
        return $this->sdkLevel('minSdkVersion');
    }

    public function getTargetSdk()
    {
        $level = $this->getTargetSdkLevel();
        return $level === null ? null : new AndroidPlatform($level);
    }

    public function getTargetSdkLevel()
    {
        return $this->sdkLevel('targetSdkVersion');
    }

    private function sdkLevel(string $name): ?int
    {
        $xml = $this->getXmlObject();
        if (!isset($xml->{'uses-sdk'}[$name])) {
            return null;
        }
        return self::parseInteger((string) $xml->{'uses-sdk'}[$name], $name);
    }

    /**
     * Basically string casting method.
     * @throws \Exception
     */
    public function __toString()
    {
        return $this->getXmlString();
    }

    /**
     * Returns ManifestXml as a String.
     * @return string
     * @throws \Exception
     */
    public function getXmlString()
    {
        return $this->xmlParser->getXmlString();
    }
}
