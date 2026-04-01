<?php

namespace WhatsApp\Psr7StreamDecorators\Crypto;

use WhatsApp\Psr7StreamDecorators\Exception\CryptoException;

class WhatsAppCrypto
{
    private const MEDIA_TYPES = [
        'IMAGE' => 'WhatsApp Image Keys',
        'VIDEO' => 'WhatsApp Video Keys',
        'AUDIO' => 'WhatsApp Audio Keys',
        'DOCUMENT' => 'WhatsApp Document Keys',
    ];

    public function expandMediaKey(string $mediaKey, string $mediaType): string
    {
        if (!isset(self::MEDIA_TYPES[$mediaType])) {
            throw new CryptoException("Unsupported media type: $mediaType");
        }

        return HKDF::expand($mediaKey, self::MEDIA_TYPES[$mediaType]);
    }

    public function splitExpandedKey(string $expandedKey): array
    {
        return [
            'iv' => substr($expandedKey, 0, 16),
            'cipherKey' => substr($expandedKey, 16, 32),
            'macKey' => substr($expandedKey, 48, 32),
        ];
    }

    public function encrypt(string $data, string $mediaKey, string $mediaType): string
    {
        $expandedKey = $this->expandMediaKey($mediaKey, $mediaType);
        $keys = $this->splitExpandedKey($expandedKey);

        // AES-CBC шифрование
        $enc = openssl_encrypt(
            $data,
            'aes-256-cbc',
            $keys['cipherKey'],
            OPENSSL_RAW_DATA,
            $keys['iv']
        );

        if ($enc === false) {
            throw new CryptoException('Encryption failed');
        }

        // HMAC-SHA256 подпись
        $mac = substr(
            hash_hmac('sha256', $keys['iv'] . $enc, $keys['macKey'], true),
            0,
            10
        );

        return $enc . $mac;
    }

    public function decrypt(string $encryptedData, string $mediaKey, string $mediaType): string
    {
        $expandedKey = $this->expandMediaKey($mediaKey, $mediaType);
        $keys = $this->splitExpandedKey($expandedKey);

        $file = substr($encryptedData, 0, -10);
        $mac = substr($encryptedData, -10);

        // Проверка подписи
        $expectedMac = substr(
            hash_hmac('sha256', $keys['iv'] . $file, $keys['macKey'], true),
            0,
            10
        );

        if (!hash_equals($expectedMac, $mac)) {
            throw new CryptoException('MAC verification failed');
        }

        // Дешифрование
        $decrypted = openssl_decrypt(
            $file,
            'aes-256-cbc',
            $keys['cipherKey'],
            OPENSSL_RAW_DATA,
            $keys['iv']
        );

        if ($decrypted === false) {
            throw new CryptoException('Decryption failed');
        }

        return $decrypted;
    }

    public function generateSidecar(string $data, string $mediaKey, string $mediaType): string
    {
        $expandedKey = $this->expandMediaKey($mediaKey, $mediaType);
        $keys = $this->splitExpandedKey($expandedKey);

        $sidecar = '';
        $chunkSize = 64 * 1024; // 64KB

        for ($offset = 0; $offset < strlen($data); $offset += $chunkSize) {
            $chunk = substr($data, $offset, $chunkSize + 16);
            $mac = substr(
                hash_hmac('sha256', $chunk, $keys['macKey'], true),
                0,
                10
            );
            $sidecar .= $mac;
        }

        return $sidecar;
    }
}

