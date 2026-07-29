<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Company;
use App\Models\Project;

/**
 * @group Projects
 */
class ProjectController extends Controller
{
    public function index(Company $company)
    {
        $this->authorize('viewAny', [Project::class, $company]);

        return ProjectResource::collection(
            $company->projects()->latest()->paginate(20)
        );
    }

    public function store(StoreProjectRequest $request, Company $company)
    {
        $project = $company->projects()->create($request->validated());

        return new ProjectResource($project);
    }

    public function show(Company $company, Project $project)
    {
        $this->authorize('view', $project);

        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, Company $company, Project $project)
    {
        $project->update($request->validated());

        return new ProjectResource($project);
    }

    public function destroy(Company $company, Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->json(status: 204);
    }
}
