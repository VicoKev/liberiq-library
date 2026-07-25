<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Borrowing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class BorrowingOverdueDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Borrowing $borrowing) {}
}
