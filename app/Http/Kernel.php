<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

/**
 * Laravel 12 usa bootstrap/app.php para registrar middleware.
 * Este archivo se conserva vacío porque hay un binding en bootstrap/app.php
 * que lo referencia, pero la configuración real está allá.
 */
class Kernel extends HttpKernel
{
    //
}
