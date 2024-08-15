<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\Admin\SoftDeleteWorkEntity;

use App\Modules\Shared\Domain\Bus\Command\Command;

class SoftDeleteWorkEntityCommand implements Command
{
    private string $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    public function id(): string
    {
        return $this->id;
    }
}
