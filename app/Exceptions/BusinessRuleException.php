<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan bisnis (mis. transisi status tidak valid, data masih dipakai). */
class BusinessRuleException extends RuntimeException
{
}
