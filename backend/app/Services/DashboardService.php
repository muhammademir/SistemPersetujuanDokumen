<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function summary(User $user): array
    {
        if ($user->hasRole('pemohon')) {
            $scope = fn ($q) => $q->where('applicant_id', $user->id);
        } elseif ($user->hasRole('penilai')) {
            $scope = fn ($q) => $q->where('status', '!=', ApplicationStatus::Draft->value);
        } else {
            abort(403, 'Akses tidak diizinkan untuk role ini.');
        }

        $key = "dashboard:summary:{$user->id}";

        $fetchData = function () use ($scope) {
            $driver = DB::connection()->getDriverName();
            $periodExpr = match ($driver) {
                'sqlite' => "strftime('%Y-%m', created_at)",
                'mysql', 'mariadb' => "DATE_FORMAT(created_at, '%Y-%m')",
                default => "TO_CHAR(created_at, 'YYYY-MM')",
            };
            $avgDaysExpr = match ($driver) {
                'sqlite' => 'AVG(julianday(decided_at) - julianday(submitted_at))',
                'mysql', 'mariadb' => 'AVG(TIMESTAMPDIFF(SECOND, submitted_at, decided_at) / 86400)',
                default => 'AVG(EXTRACT(EPOCH FROM (decided_at - submitted_at)) / 86400)',
            };

            $byStatus = Application::query()
                ->selectRaw('status, COUNT(*) as total')
                ->tap($scope)
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($val) => (int) $val)
                ->all();

            $monthly = Application::query()
                ->selectRaw("{$periodExpr} as period, COUNT(*) as total")
                ->tap($scope)
                ->where('created_at', '>=', now()->subMonths(12))
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->toArray();

            $avgDays = Application::query()
                ->whereNotNull('decided_at')
                ->whereNotNull('submitted_at')
                ->tap($scope)
                ->selectRaw("{$avgDaysExpr} as avg_days")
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