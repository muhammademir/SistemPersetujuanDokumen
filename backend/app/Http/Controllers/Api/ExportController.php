<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Exports\ApplicationsExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExportController extends Controller
{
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

        if ($format === 'pdf') {
            return $export->download('applications.pdf', \Maatwebsite\Excel\Excel::DOMPDF);
        }

        return $export->download('applications.xlsx');
    }
}
