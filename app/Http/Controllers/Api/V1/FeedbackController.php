<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FeedbackStatus;
use App\Events\FeedbackReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeedbackRequest;
use App\Http\Resources\FeedbackResource;
use App\Models\Company;
use App\Models\Feedback;
use App\Models\Project;
use Illuminate\Http\Request;

/**
 * @group Feedback
 */
class FeedbackController extends Controller
{
    public function index(Request $request, Company $company, Project $project)
    {
        $this->authorize('viewAny', [Feedback::class, $company]);

        $feedback = $project->feedback()
            ->with('themes')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('sentiment'), fn ($q) => $q->where('sentiment', $request->query('sentiment')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->query('source')))
            ->latest()
            ->paginate(20);

        return FeedbackResource::collection($feedback);
    }

    public function store(StoreFeedbackRequest $request, Company $company, Project $project)
    {
        $feedback = $project->feedback()->create([
            ...$request->validated(),
            'company_id' => $company->id,
            'status' => FeedbackStatus::Pending,
        ]);

        FeedbackReceived::dispatch($feedback);

        return (new FeedbackResource($feedback))->response()->setStatusCode(202);
    }

    public function show(Company $company, Project $project, Feedback $feedback)
    {
        if ($feedback->project_id !== $project->id) {
            abort(404);
        }

        $this->authorize('view', $feedback);

        return new FeedbackResource($feedback->load('themes'));
    }
}
