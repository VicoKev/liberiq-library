<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class ExportReportsToPdfAction
{
    /**
     * @param  array<string, mixed>  $overview
     */
    public function execute(array $overview): Response
    {
        return Pdf::loadView('reports.pdf', ['overview' => $overview])
            ->setPaper('a4')
            ->download('statistiques-'.now()->format('Y-m-d').'.pdf');
    }
}
