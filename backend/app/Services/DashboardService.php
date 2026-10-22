<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function summary(User $user): array
    {
        $key = "dashboard:summary:{$user->id}";

        $fetchData = function () use ($user) {
            $isPemohon = $user->hasRole('pemohon');

            $scope = function ($q) use ($user, $isPemohon) {
                if ($isPemohon) {
                    $q->where('applicant_id', $user->id);
                } else {
                    // Penilai: exclude drafts (same visibility as application index)
                    $q->where('status', '!=', ApplicationStatus::Draft->value);
                }
            };

            $byStatus = Application::query()
                ->selectRaw('status, COUNT(*) as total')
                ->tap($scope)
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($val) => (int) $val)
                ->all();

            $monthly = Application::query()
                ->selectRaw("TO_CHAR(created_at, 'YYYY-MM') as period, COUNT(*) as total")
                ->tap($scope)
                ->where('created_at', '>=', now()->subMonths(12))
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->toArray();

            $avgDays = Application::query()
                ->whereNotNull('decided_at')
                ->tap($scope)
                ->selectRaw('AVG(EXTRACT(EPOCH FROM (decided_at - submitted_at)) / 86400) as avg_days')
                ->value('avg_days');

            return [
                'by_status'           => $byStatus,
                'monthly'             => $monthly,
                'avg_processing_days' => $avgDays !== null ? round((float) $avgDays, 2) : 0,
            ];
        };

        try {
            return Cache::tags(['dashboard'])->remember($key, now()->addMinutes(5), $fetchData);
        } catch (\Throwable $e) {
            return Cache::remember($key, now()->addMinutes(5), $fetchData);
        }
    }
}