<?php

declare(strict_types=1);

namespace App\Actions\Books;

use App\Enums\CopyStatus;
use App\Exceptions\Books\CopyTransferNotAllowedException;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Shelf;

final class TransferCopyAction
{
    public function execute(Copy $copy, Branch $destinationBranch, ?Shelf $shelf = null): Copy
    {
        if ($copy->status !== CopyStatus::AVAILABLE) {
            throw new CopyTransferNotAllowedException(__('Seul un exemplaire disponible peut être transféré.'));
        }

        if ($copy->branch_id === $destinationBranch->id) {
            throw new CopyTransferNotAllowedException(__('Cet exemplaire se trouve déjà dans cette succursale.'));
        }

        if ($shelf && $shelf->branch_id !== $destinationBranch->id) {
            throw new CopyTransferNotAllowedException(__("Ce rayon n'appartient pas à la succursale de destination."));
        }

        $copy->update([
            'branch_id' => $destinationBranch->id,
            'shelf_id' => $shelf?->id,
        ]);

        return $copy;
    }
}
