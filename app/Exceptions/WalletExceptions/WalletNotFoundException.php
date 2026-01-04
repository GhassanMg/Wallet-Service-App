<?php

namespace App\Exceptions\WalletExceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class WalletNotFoundException extends Exception
{
    /**
     * @var int
     */
    protected $code = Response::HTTP_NOT_FOUND;

    /**
     * @var string
     */
    protected $message = 'Wallet not found.';

    /**
     * WalletNotFoundException constructor.
     *
     * @param string|null $message
     * @param int $code
     */
    public function __construct(?string $message = null, int $code = Response::HTTP_NOT_FOUND)
    {
        parent::__construct($message ?? $this->message, $code);
    }
}

