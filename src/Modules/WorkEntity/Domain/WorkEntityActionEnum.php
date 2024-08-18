<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Domain;

enum WorkEntityActionEnum: string
{
    case OPEN = 'open';
    case CLOSE = 'close';
    case DELETE = 'delete';
    case FORCE_DELETE = 'force-delete';
}
