<?php
require_once 'vendor/autoload.php';

use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;
use WhatsApp\Psr7StreamDecorators\Decorator\EncryptingStreamDecorator;
use WhatsApp\Psr7StreamDecorators\Decorator\DecryptingStreamDecorator;

function testFileGroup(string $fileGroupName): void
{
    // Инициализация криптокласса
    $crypto = new WhatsAppCrypto();

    // Пути к файлам в папке samples
    $originalFilePath = 'samples/' . $fileGroupName . '.original';
    $keyFilePath = 'samples/' . $fileGroupName . '.key';
    $expectedEncryptedFilePath = 'samples/' . $fileGroupName . '.encrypted';
    $testEncryptedFilePath = 'samples/' . $fileGroupName . '-test.encrypted';

    // Проверка существования файлов
    if (!file_exists($originalFilePath)) {
        die("Ошибка: Исходный файл не найден: $originalFilePath\n");
    }
    if (!file_exists($keyFilePath)) {
        die("Ошибка: Файл ключа не найден: $keyFilePath\n");
    }
    if (!file_exists($expectedEncryptedFilePath)) {
        die("Ошибка: Эталонный зашифрованный файл не найден: $expectedEncryptedFilePath\n");
    }

    // Чтение данных
    $originalData = file_get_contents($originalFilePath);
    $mediaKey = file_get_contents($keyFilePath);
    $expectedEncryptedData = file_get_contents($expectedEncryptedFilePath);

    $mediaType = $fileGroupName; // Тип медиа для HKDF

    echo "=== ТЕСТ ШИФРОВАНИЯ ДЛЯ WhatsApp ===\n";
    echo "Исходный файл: $originalFilePath\n";
    echo "Ключ: $keyFilePath\n";
    echo "Эталонный зашифрованный: $expectedEncryptedFilePath\n\n";

    // Шифрование исходных данных
    echo "Выполняется шифрование...\n";
    try {
        $encryptedData = $crypto->encrypt($originalData, $mediaKey, $mediaType);
        file_put_contents($testEncryptedFilePath, $encryptedData);
        echo "Зашифрованные данные сохранены в: $testEncryptedFilePath\n";
    } catch (Exception $e) {
        die("Ошибка шифрования: " . $e->getMessage() . "\n");
    }

    // Сравнение с эталонным файлом
    echo "\nВыполняется сравнение с эталонным зашифрованным файлом...\n";
    $isMatch = ($encryptedData === $expectedEncryptedData);

    if ($isMatch) {
        echo "✅ УСПЕХ: Зашифрованные данные совпадают с эталонными!\n";
    } else {
        echo "❌ ОШИБКА: Зашифрованные данные НЕ совпадают с эталонными!\n";
        echo "Размер зашифрованных данных: " . strlen($encryptedData) . " байт\n";
        echo "Размер эталонных данных: " . strlen($expectedEncryptedData) . " байт\n";

        // Дополнительная диагностика при несовпадении
        if (strlen($encryptedData) !== strlen($expectedEncryptedData)) {
            echo "Предупреждение: Разный размер файлов!\n";
        } else {
            // Побайтовое сравнение для поиска первого различия
            for ($i = 0; $i < strlen($encryptedData); $i++) {
                if ($encryptedData[$i] !== $expectedEncryptedData[$i]) {
                    echo "Первое различие на байте $i: " .
                        sprintf('%02X', ord($encryptedData[$i])) . " vs " .
                        sprintf('%02X', ord($expectedEncryptedData[$i])) . "\n";
                    break;
                }
            }
        }
    }

    // Дешифрование для дополнительной проверки целостности
    echo "\nВыполняется дешифрование зашифрованных данных для проверки...\n";
    try {
        $decryptedData = $crypto->decrypt($encryptedData, $mediaKey, $mediaType);
        if ($decryptedData === $originalData) {
            echo "✅ УСПЕХ: Дешифрование прошло успешно, данные восстановлены корректно!\n";
        } else {
            echo "❌ ОШИБКА: Дешифрованные данные не совпадают с оригиналом!\n";
        }
    } catch (Exception $e) {
        echo "❌ Ошибка дешифрования: " . $e->getMessage() . "\n";
    }

    echo "\n=== ТЕСТ ЗАВЕРШЁН ===\n";
}


testFileGroup('IMAGE');
testFileGroup('AUDIO');
testFileGroup('VIDEO');

