<?php

namespace WhatsApp\Psr7StreamDecorators\Test\Decorator;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use WhatsApp\Psr7StreamDecorators\Decorator\DecryptingStreamDecorator;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;
use WhatsApp\Psr7StreamDecorators\Exception\DecryptionException;

class DecryptingStreamDecoratorTest extends TestCase
{
    public function testStreamDecryption(): void
    {
        // Исходные данные
        $originalData = 'secret message';
        $mediaKey = random_bytes(32);
        $mediaType = 'AUDIO';

        // Создаём зашифрованные данные напрямую через WhatsAppCrypto
        $crypto = new WhatsAppCrypto();
        $encryptedData = $crypto->encrypt($originalData, $mediaKey, $mediaType);

        // Мокаем поток с зашифрованными данными
        $encryptedStream = $this->createMock(StreamInterface::class);
        $encryptedStream->method('getContents')->willReturn($encryptedData);

        // Создаём декоратор дешифрования
        $decorator = new DecryptingStreamDecorator(
            $encryptedStream,
            $crypto,
            $mediaKey,
            $mediaType
        );

        // Дешифруем
        $decrypted = $decorator->getContents();

        // Проверяем, что дешифрованные данные совпадают с оригиналом
        $this->assertEquals($originalData, $decrypted);
    }

    public function testDecryptionFailsWithInvalidKey(): void
    {
        $this->expectException(DecryptionException::class);

        $originalData = 'protected data';
        $validMediaKey = random_bytes(32);
        $invalidMediaKey = random_bytes(32); // другой ключ
        $mediaType = 'VIDEO';

        // Шифруем с одним ключом
        $crypto = new WhatsAppCrypto();
        $encryptedData = $crypto->encrypt($originalData, $validMediaKey, $mediaType);

        // Мокаем поток
        $encryptedStream = $this->createMock(StreamInterface::class);
        $encryptedStream->method('getContents')->willReturn($encryptedData);

        // Пытаемся дешифровать с другим ключом
        $decorator = new DecryptingStreamDecorator(
            $encryptedStream,
            $crypto,
            $invalidMediaKey,
            $mediaType
        );

        $decorator->getContents(); // вызовет исключение
    }

    public function testDecryptionFailsWithTamperedData(): void
    {
        $this->expectException(DecryptionException::class);

        $originalData = 'important data';
        $mediaKey = random_bytes(32);
        $mediaType = 'IMAGE';

        // Шифруем
        $crypto = new WhatsAppCrypto();
        $encryptedData = $crypto->encrypt($originalData, $mediaKey, $mediaType);

        // Модифицируем зашифрованные данные (портим MAC)
        $tamperedData = $encryptedData . 'extra_bytes';

        // Мокаем поток с испорченными данными
        $encryptedStream = $this->createMock(StreamInterface::class);
        $encryptedStream->method('getContents')->willReturn($tamperedData);

        // Создаём декоратор
        $decorator = new DecryptingStreamDecorator(
            $encryptedStream,
            $crypto,
            $mediaKey,
            $mediaType
        );

        $decorator->getContents(); // вызовет исключение из‑за неверного MAC
    }
}

