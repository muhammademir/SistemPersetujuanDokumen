<?php

namespace App\Exports;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\Exportable;

class ApplicationsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    use Exportable;

    public function __construct(
        private array $filters,
        private User $user,
    ) {}

    public function query()
    {
        return Application::query()
            ->with('applicant:id,name')
            ->when(
                $this->user->hasRole('pemohon'),
                fn ($q) => $q->where('applicant_id', $this->user->id)
            )
            ->when(
                $this->user->hasRole('penilai'),
                fn ($q) => $q->where('status', '!=', ApplicationStatus::Draft->value)
            )
            ->status($this->filters['status'] ?? null);
    }

    public function headings(): array
    {
        return ['Kode', 'Judul', 'Pemohon', 'Jenis', 'Status', 'Tanggal Pengajuan'];
    }

    public function map($app): array
    {
        return [
            $this->safe((string) $app->code),
            $this->safe((string) $app->title),
            $this->safe((string) ($app->applicant->name ?? '')),
            $this->safe((string) $app->document_type),
            $this->safe($app->status->label()),
            $app->submitted_at?->format('d/m/Y'),
        ];
    }

    /** Neutralize Excel/CSV formula injection (=, +, -, @). */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
