<?php

namespace App\Services;

class RespaldoTerceroService
{
    public static function disco(?string $disco = null): string
    {
        $disco ??= config('dispensacion.disco_respaldos', 'local');
        if (! in_array($disco, ['local', 's3'], true)) {
            throw new \LogicException('El disco de respaldos debe ser privado: local o s3.');
        }

        return $disco;
    }
}
