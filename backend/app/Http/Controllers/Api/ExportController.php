<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Exports\ApplicationsExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExportController extends Controller
{
    public const MAX_EXCEL_ROWS = 10000;
    public const MAX_PDF_ROWS = 1000;

    public function applications(Request $request)
    {
        $validated = $request->validate([
            'format' => ['sometimes', 'string', 'in:excel,pdf'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in([
                'all',
                ...array_column(ApplicationStatus::cases(), 'value'),
            ])],
        ]);

        $format = $validated['format'] ?? 'excel';
        $export = new ApplicationsExport(
            ['status' => $validated['status'] ?? null],
            $request->user()
        );

        $limit = $format === 'pdf' ? self::MAX_PDF_ROWS : self::MAX_EXCEL_ROWS;
        if ($export->query()->count() > $limit) {
            return response()->json([
                'message' => "Jumlah data melebihi batas ekspor ({$limit} baris). Silakan filter berdasarkan status.",
            ], 422);
        }

        if ($format === 'pdf') {
            return $export->download('applications.pdf', \Maatwebsite\Excel\Excel::DOMPDF);
        }

        return $export->download('applications.xlsx');
    }
}
