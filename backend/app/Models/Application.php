<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Application extends Model
{
    use SoftDeletes;

    public const DOCUMENT_TYPES = ['SLF', 'AMDAL', 'IMB', 'UKL-UPL', 'SIUP'];
    protected $fillable = [
    'code', 'applicant_id', 'assigned_reviewer_id',
    'title', 'description', 'document_type', 'status',
    'revision_count', 'submitted_at', 'decided_at',
];

protected function casts(): array
{
    return [
        'status'       => ApplicationStatus::class,
        'submitted_at' => 'datetime',
        'decided_at'   => 'datetime',
    ];
}

public function applicant(): BelongsTo
{
    return $this->belongsTo(User::class, 'applicant_id');
}

public function reviewer(): BelongsTo
{
    return $this->belongsTo(User::class, 'assigned_reviewer_id');
}

public function documents(): HasMany
{
    return $this->hasMany(ApplicationDocument::class);
}

public function reviews(): HasMany
{
    return $this->hasMany(ApplicationReview::class)->latest('reviewed_at');
}

public function statusLogs(): HasMany
{
    return $this->hasMany(ApplicationStatusLog::class)->latest('created_at');
}

// Query scope untuk filter
public function scopeStatus($query, ?string $status)
{
    return $query->when($status && $status !== 'all', function ($q) use ($status) {
        $allowed = array_column(ApplicationStatus::cases(), 'value');

        if (str_contains($status, ',')) {
            $statuses = array_values(array_intersect(
                array_filter(explode(',', $status)),
                $allowed
            ));
            if ($statuses !== []) {
                $q->whereIn('status', $statuses);
            }
        } elseif (in_array($status, $allowed, true)) {
            $q->where('status', $status);
        }
    });
}

public function scopeSearch($query, ?string $term)
{
    return $query->when($term, function ($q) use ($term) {
        $term = trim($term);
        if ($term === '') {
            return;
        }

        $escaped = addcslashes($term, '\\%_');
        $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $q->where(function ($sub) use ($escaped, $operator) {
            $sub->where('title', $operator, "%{$escaped}%")
                ->orWhere('code', $operator, "%{$escaped}%")
                ->orWhereHas('applicant', fn ($u) => $u->where('name', $operator, "%{$escaped}%"));
        });
    });
}
}
