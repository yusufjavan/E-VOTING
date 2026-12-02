<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar ketika sebuah aksi admin melanggar ketentuan pelaksanaan pemilihan
 * (mis. mengubah pengaturan saat pemilihan berlangsung).
 */
class AturanPemilihanException extends RuntimeException {}
