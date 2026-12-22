<?php

namespace ApkParser;

/**
 * This file is part of the Apk Parser package.
 *
 * (c) Tufan Baris Yildirim <tufanbarisyildirim@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
class Stream
{
    /**
     * file strem, like "fopen"
     *
     * @var resource
     */
    private $stream;

    /**
     * @param resource $stream File stream.
     * @return \ApkParser\Stream
     * @throws \Exception
     */
    public function __construct($stream)
    {
        if (!is_resource($stream)) {
            // TODO : the resource type must be a regular file stream resource.
            throw new \Exception("Invalid stream");
        }

        $this->stream = $stream;
    }

    /**
     * Jump to the index!
     * @param int $offset
     */
    public function seek($offset)
    {
        fseek($this->stream, $offset);
    }

    /**
     * fetch the remaining byte into an array
     *
     * @param mixed $count Byte length.
     * @return array
     */
    public function getByteArray($count = null)
    {
        $data = stream_get_contents($this->stream, $count ?? -1);
        if ($data === false) {
            throw new \RuntimeException('读取二进制流失败');
        }

        // 分块展开，避免同时保留两份完整的 PHP 字节数组。
        $bytes = [];
        $size = strlen($data);
        for ($offset = 0; $offset < $size; $offset += 16384) {
            array_push($bytes, ...unpack('C*', substr($data, $offset, 16384)));
        }
        return $bytes;
    }

    /**
     * check if end of filestream
     */
    public function feof()
    {
        return feof($this->stream);
    }

    /**
     * Read the next byte
     * @return int
     */
    public function readByte()
    {
        $byte = $this->read();
        if ($byte === false || $byte === '') {
            throw new \UnexpectedValueException('读取字节时意外到达流末尾');
        }

        return ord($byte);
    }

    /**
     * Read the next character from stream.
     *
     * @param mixed $length
     * @return string
     */
    public function read($length = 1)
    {
        return fread($this->stream, $length);
    }

    /**
     * Write a byte to the stream
     *
     * @param mixed $byte
     */
    public function writeByte($byte)
    {
        $this->write(chr($byte));
    }

    /**
     * Write a string to the stream
     *
     * @param mixed $str
     */
    public function write($str)
    {
        fwrite($this->stream, $str);
    }

    /**
     * Write the stream to the given destionation directly without using extra memory like storing in an array etc.
     *
     * @param mixed $destination file path.
     * @throws \Exception
     */
    public function save($destination)
    {
        $openedInternally = !is_resource($destination);
        $destinationStream = $openedInternally ? fopen($destination, 'w+') : $destination;

        if (!is_resource($destinationStream)) {
            throw new \Exception("Invalid destination stream");
        }

        $destination = new Stream($destinationStream);
        while (!$this->feof()) {
            $destination->write($this->read());
        }

        if ($openedInternally) { // Close only streams opened internally.
            $destination->close();
        }
    }

    /**
     * Close the stream
     */
    public function close()
    {
        fclose($this->stream);
    }
}
