<?php

namespace App\Support;

use RuntimeException;

class PdfRuntime
{
    public static function assertAvailable(): void
    {
        $missing = [];

        if (! class_exists(\DOMDocument::class)) {
            $missing[] = 'DOM (extension=dom)';
        }

        if (! function_exists('mb_strlen')) {
            $missing[] = 'Mbstring (extension=mbstring)';
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'No se puede generar el PDF. Activa en el php.ini usado por Apache las extensiones: '
                .implode(', ', $missing).'. En XAMPP abre Apache > Config > PHP (php.ini), quita el ; '
                .'al inicio de la línea correspondiente y reinicia Apache.'
            );
        }
    }
}
