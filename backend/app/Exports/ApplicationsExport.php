<?php

namespace App\Exports;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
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

    public function query(): Builder|EloquentBuilder|Relation
    {
        $query = Application::query()
            ->with('applicant:id,name');

        if ($this->user->hasRole('pemohon')) {
            $query->where('applicant_id', $this->user->id);
        } elseif ($this->user->hasRole('penilai')) {
            $query->where('status', '!=', ApplicationStatus::Draft->value);
        } else {
            // Fail closed if caller lacks a recognized visibility role.
            $query->whereRaw('1 = 0');
        }

        return $query
            ->status($this->filters['status'] ?? null)
            ->orderBy('id');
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

    /** Neutralize Excel/CSV formula injection (=, +, -, @, leading whitespace/control chars). */
    private function safe(string $value): string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
