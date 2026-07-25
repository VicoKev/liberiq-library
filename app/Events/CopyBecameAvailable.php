<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Copy;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CopyBecameAvailable
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Copy $copy) {}
}
