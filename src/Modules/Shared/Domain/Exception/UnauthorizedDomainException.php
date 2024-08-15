<?php
declare(strict_types=1);

namespace App\Modules\Shared\Domain\Exception;

class UnauthorizedDomainException extends DomainException
{
    public function __construct(string $description)
    {
        parent::__construct($description, self::$codes['UNAUTHORIZED']);
    }
}
