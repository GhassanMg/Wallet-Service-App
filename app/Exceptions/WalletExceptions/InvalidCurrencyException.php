<?php

namespace App\Exceptions\WalletExceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class InvalidCurrencyException extends Exception
{
    /**
     * @var int
     */
    protected $code = Response::HTTP_BAD_REQUEST;

    /**
     * @var string
     */
    protected $message = 'Invalid currency or currency mismatch.';

    /**
     * InvalidCurrencyException constructor.
     *
     * @param string|null $message
     * @param int $code
     */
    public function __construct(?string $message = null, int $code = Response::HTTP_BAD_REQUEST)
    {
        parent::__construct($message ?? $this->message, $code);
    }
}

