<?php
declare(strict_types=1);

namespace App\Modules\Shared\Application;

use App\Modules\Shared\Application\Contract\ResponseInterface;
use App\Modules\Shared\Domain\Bus\Contract\CommandResponse;

class MessageResponse implements ResponseInterface, CommandResponse
{
    public string $message;

    public function __construct(string $message)
    {
        $this->message = $message;
    }
}
