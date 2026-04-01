<?php

namespace WhatsApp\Psr7StreamDecorators\Test\Crypto;

use PHPUnit\Framework\TestCase;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;

class WhatsAppCryptoTest extends TestCase
{
    public function testEncryptionDecryptionCycle(): void
    {
        $crypto = new WhatsAppCrypto();
        $mediaKey = random_bytes(32);
        $originalData = 'Hello, WhatsApp!';
        $mediaType = 'IMAGE';

        $encrypted = $crypto->encrypt($originalData, $mediaKey, $mediaType);
        $decrypted = $crypto->decrypt($encrypted, $mediaKey, $mediaType);

        $this->assertEquals($originalData, $decrypted);
    }

    public function testMACVerificationFailsWithTamperedData(): void
    {
        $this->expectException(\WhatsApp\Psr7StreamDecorators\Exception\CryptoException::class);

        $crypto = new WhatsAppCrypto();
        $mediaKey = random_bytes(32);
        $originalData = 'Test data';
        $mediaType = 'VIDEO';

        $encrypted = $crypto->encrypt($originalData, $mediaKey, $mediaType);
        // Модифицируем зашифрованные данные
        $tampered = $encrypted . 'extra';

        $crypto->decrypt($tampered, $mediaKey, $mediaType);
    }
}

