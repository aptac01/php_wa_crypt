<?php

namespace WhatsApp\Psr7StreamDecorators\Test\Decorator;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use WhatsApp\Psr7StreamDecorators\Decorator\EncryptingStreamDecorator;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;

class EncryptingStreamDecoratorTest extends TestCase
{
    public function testStreamEncryption(): void
    {
        $originalStream = $this->createMock(StreamInterface::class);
        $originalStream->method('getContents')->willReturn('test data');

        $crypto = new WhatsAppCrypto();
        $decorator = new EncryptingStreamDecorator(
            $originalStream,
            $crypto,
            random_bytes(32),
            'IMAGE'
        );

        $encrypted = $decorator->getContents();
        $this->assertNotEquals('test data', $encrypted);
    }
}

