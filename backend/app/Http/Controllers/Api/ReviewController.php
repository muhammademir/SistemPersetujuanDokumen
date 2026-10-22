<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\ApplicationReview;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $service) {}

    public function store(Request $request, Application $application)
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in([
                ApplicationStatus::Approved->value,
                ApplicationStatus::Rejected->value,
                ApplicationStatus::RevisionRequired->value,
            ])],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $updatedApp = $this->service->decide(
                $application,
                $request->user(),
                $validated['decision'],
                $validated['note'] ?? ''
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new ApplicationResource($updatedApp);
    }

    public function history(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 10), 100));
        $reviews = ApplicationReview::with('application', 'reviewer')
            ->where('reviewer_id', $request->user()->id)
            ->latest('reviewed_at')
            ->paginate($perPage);

        return response()->json($reviews);
    }
}
