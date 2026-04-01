<?php

namespace WhatsApp\Psr7StreamDecorators\Decorator;

use Psr\Http\Message\StreamInterface;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;
use WhatsApp\Psr7StreamDecorators\Exception\CryptoException;

class EncryptingStreamDecorator implements StreamInterface
{
    private StreamInterface $stream;
    private WhatsAppCrypto $crypto;
    private string $mediaKey;
    private string $mediaType;
    private ?string $buffer = null;

    public function __construct(
        StreamInterface $stream,
        WhatsAppCrypto $crypto,
        string $mediaKey,
        string $mediaType
    ) {
        $this->stream = $stream;
        $this->crypto = $crypto;
        $this->mediaKey = $mediaKey;
        $this->mediaType = $mediaType;
    }

    public function read($length): string
    {
        if ($this->buffer === null) {
            $this->buffer = $this->crypto->encrypt(
                $this->stream->getContents(),
                $this->mediaKey,
                $this->mediaType
            );
        }

        $result = substr($this->buffer, 0, $length);
        $this->buffer = substr($this->buffer, $length);

        return $result;
    }

    public function close(): void
    {
        $this->stream->close();
    }

    public function detach()
    {
        return $this->stream->detach();
    }

    public function getSize(): ?int
    {
        // Размер зашифрованных данных неизвестен заранее
        return null;
    }

    public function tell(): int
    {
        throw new \RuntimeException('Cannot tell position in encrypted stream');
    }

    public function eof(): bool
    {
        return $this->buffer === '' || $this->buffer === null;
    }

    public function seek($offset, $whence = SEEK_SET): void
    {
        throw new \RuntimeException('Encrypted stream is not seekable');
    }

    public function isReadable(): bool
    {
        return true;
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function write($string): int
    {
        throw new \RuntimeException('Encrypted stream is not writable');
    }

    public function getContents(): string
    {
        if ($this->buffer === null) {
            $this->buffer = $this->crypto->encrypt(
                $this->stream->getContents(),
                $this->mediaKey,
                $this->mediaType
            );
        }
        return $this->buffer;
    }

    public function getMetadata($key = null)
    {
        return $this->stream->getMetadata($key);
    }

    public function __toString(): string
    {
        try {
            return $this->getContents();
        } catch (\Exception $e) {
            trigger_error('Exception during __toString(): ' . $e->getMessage(), E_USER_WARNING);
            return '';
        }
    }

    public function rewind(): void
    {
        throw new \RuntimeException('Stream is not rewindable');
    }
}

