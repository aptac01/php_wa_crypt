<?php

namespace WhatsApp\Psr7StreamDecorators\Decorator;

use Psr\Http\Message\StreamInterface;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;
use WhatsApp\Psr7StreamDecorators\Exception\CryptoException;
use WhatsApp\Psr7StreamDecorators\Exception\DecryptionException;

class DecryptingStreamDecorator implements StreamInterface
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
            $encryptedData = $this->stream->getContents();
            try {
                $this->buffer = $this->crypto->decrypt(
                    $encryptedData,
                    $this->mediaKey,
                    $this->mediaType
                );
            } catch (CryptoException $e) {
                throw new DecryptionException('Failed to decrypt stream: ' . $e->getMessage());
            }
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
        // После дешифрования размер может быть вычислен
        if ($this->buffer !== null) {
            return strlen($this->buffer);
        }
        return null;
    }

    public function tell(): int
    {
        throw new \RuntimeException('Cannot tell position in decrypted stream');
    }

    public function eof(): bool
    {
        return $this->buffer === '' || $this->buffer === null;
    }

    public function seek($offset, $whence = SEEK_SET): void
    {
        throw new \RuntimeException('Decrypted stream is not seekable in this implementation');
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
        throw new \RuntimeException('Decrypted stream is not writable');
    }

    public function getContents(): string
    {
        if ($this->buffer === null) {
            $encryptedData = $this->stream->getContents();
            try {
                $this->buffer = $this->crypto->decrypt(
                    $encryptedData,
                    $this->mediaKey,
                    $this->mediaType
                );
            } catch (CryptoException $e) {
                throw new DecryptionException(
                    'Failed to decrypt stream: ' . $e->getMessage(),
                    $e->getCode(),
                    $e
                );
            }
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

