<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Penalty;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PenaltyApplied
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Penalty $penalty) {}
}
