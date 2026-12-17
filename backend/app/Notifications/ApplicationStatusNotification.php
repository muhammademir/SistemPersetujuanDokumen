<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApplicationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $applicationId,
        public readonly string $applicationCode,
        public readonly string $applicationTitle,
        public readonly string $status,
        public readonly string $title,
        public readonly string $message,
        public readonly string $actorName,
        public readonly string $actionUrl,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'application_id'    => $this->applicationId,
            'application_code'  => $this->applicationCode,
            'application_title' => $this->applicationTitle,
            'status'            => $this->status,
            'title'             => $this->title,
            'message'           => $this->message,
            'actor_name'        => $this->actorName,
            'action_url'        => $this->actionUrl,
        ];
    }

    public static function notifyReviewersOnSubmit(Application $application, User $actor, ApplicationStatus $previousStatus): void
    {
        $isResubmit = $previousStatus === ApplicationStatus::RevisionRequired;
        $title = $isResubmit ? 'Pengajuan Ulang Revisi' : 'Permohonan Baru Masuk';
        $message = "{$application->code} — {$application->title}";

        $payload = json_encode([
            'application_id'    => $application->id,
            'application_code'  => $application->code,
            'application_title' => $application->title,
            'status'            => ApplicationStatus::Submitted->value,
            'title'             => $title,
            'message'           => $message,
            'actor_name'        => $actor->name,
            'action_url'        => '/penilai/review',
        ], JSON_THROW_ON_ERROR);

        $reviewerIdsQuery = User::role('penilai')->where('is_active', true);
        if ($application->assigned_reviewer_id) {
            $assignedActive = User::role('penilai')
                ->where('id', $application->assigned_reviewer_id)
                ->where('is_active', true)
                ->exists();
            if ($assignedActive) {
                $reviewerIdsQuery = User::where('id', $application->assigned_reviewer_id);
            }
        }

        $now = now();
        $reviewerIdsQuery->select('id')->chunkById(500, function ($users) use ($payload, $now) {
            $rows = $users->map(fn ($u) => [
                'id'              => (string) Str::uuid(),
                'type'            => self::class,
                'notifiable_type' => User::class,
                'notifiable_id'   => $u->id,
                'data'            => $payload,
                'read_at'         => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ])->all();

            if ($rows !== []) {
                DB::table('notifications')->insert($rows);
            }
        });
    }

    public static function notifyApplicantOnDecision(Application $application, User $reviewer, ApplicationStatus $decision): void
    {
        $applicant = $application->applicant;
        if (! $applicant || ! $applicant->is_active) {
            return;
        }

        $title = match ($decision) {
            ApplicationStatus::Approved         => 'Permohonan Disetujui',
            ApplicationStatus::RevisionRequired => 'Permohonan Perlu Revisi',
            ApplicationStatus::Rejected         => 'Permohonan Ditolak',
            default                             => 'Pembaruan Status Permohonan',
        };

        $actionUrl = $decision === ApplicationStatus::RevisionRequired
            ? "/pemohon/submit?edit={$application->id}"
            : '/pemohon/dashboard';

        $applicant->notifyNow(new self(
            applicationId: $application->id,
            applicationCode: $application->code,
            applicationTitle: $application->title,
            status: $decision->value,
            title: $title,
            message: "{$application->code} — {$application->title}",
            actorName: $reviewer->name,
            actionUrl: $actionUrl,
        ));
    }
}

