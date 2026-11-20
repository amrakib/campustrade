<?php

namespace App\Exceptions;

use RuntimeException;

/** The payment gateway was unreachable or refused the request. */
class PaymentGatewayError extends RuntimeException {}
