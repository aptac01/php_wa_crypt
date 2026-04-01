<?php

namespace WhatsApp\Psr7StreamDecorators\Crypto;

class HKDF
{
    /**
     * Shared secret key used for generating the HMAC variant of the message digest.
     */
    private const SHARED_KEY = 'WhatsApp Key Expansion';

    public static function expand(
        string $key,
        string $info,
        int $length = 112,
        string $hash = 'sha256'
    ): string {
        $prk = hash_hmac($hash, $key, self::SHARED_KEY, true);
        $t = '';
        $output = '';

        for ($i = 1; strlen($output) < $length; $i++) {
            $t = hash_hmac(
                $hash,
                $t . $info . chr($i),
                $prk,
                true
            );
            $output .= $t;
        }

        return substr($output, 0, $length);
    }
}

