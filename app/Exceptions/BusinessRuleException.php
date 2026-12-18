<?php

namespace App\Exceptions;

use RuntimeException;

/** A rule was broken (out of stock, illegal status change…). Message is safe to show. */
class BusinessRuleException extends RuntimeException {}
