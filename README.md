# WhatsApp PSR-7 Stream Decorators

Декораторы потоков PSR-7 для шифрования и дешифрования медиапотоков WhatsApp. Оформлено в виде пакета для composer.

Тестовое задание для wanted, описание задания - в ``task.md``

## Установка

```bash
composer require aptac01/php_wa_crypt
```
Так бы оно ставилось, если бы было выложено в качестве пакета на https://packagist.org 

## Примеры использования

### Шифрование

```php
use WhatsApp\Psr7StreamDecorators\Decorator\EncryptingStreamDecorator;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;

$encryptedStream = new EncryptingStreamDecorator(
    $originalStream,
    new WhatsAppCrypto(),
    $mediaKey,
    'IMAGE' // media type
);
```

### Расшифровка

```php
use WhatsApp\Psr7StreamDecorators\Decorator\DecryptingStreamDecorator;
use WhatsApp\Psr7StreamDecorators\Crypto\WhatsAppCrypto;

$decryptedStream = new DecryptingStreamDecorator(
    $encryptedStream,
    new WhatsAppCrypto(),
    $mediaKey,
    'IMAGE'
);
```

### Инструкция по запуску в Docker

1. **Запустите образ**:
   ```bash
   docker compose up
   ```

2. **Войдите в контейнер** для выполнения команд (в другой вкладке):
   ```bash
   docker compose exec php-test /bin/bash
   ```

3. **Запустите тесты PHPUnit**:
   ```bash
   ./vendor/bin/phpunit tests/
   ```

4. **Протестируйте шифрование/дешифрование вручную**.

Для этого пункта потребуются sample-файлы переданные в архиве с заданием (`*.original`, `*.key` и т.д.), их нужно 
поместить в папку ``samples`` в корне проекта.

После этого запустите скрипт внутри контейнера:
   ```bash
   php interactive_test.php
   ```

5. **Остановите и удалите контейнер** (когда закончите):
   ```bash
   docker compose down
   ```