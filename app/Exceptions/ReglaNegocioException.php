<?php

namespace App\Exceptions;

use RuntimeException;

/** Error de una regla de negocio: el mensaje se muestra tal cual al usuario. */
class ReglaNegocioException extends RuntimeException
{
}
