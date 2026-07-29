<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyMemberRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\UserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @group Companies
 */
class CompanyController extends Controller
{
    public function index(Request $request)
    {
        return CompanyResource::collection($request->user()->companies);
    }

    public function addMember(StoreCompanyMemberRequest $request, Company $company)
    {
        $data = $request->validated();

        $company->users()->syncWithoutDetaching([
            User::where('email', $data['email'])->value('id') => ['role' => $data['role']],
        ]);

        return UserResource::collection($company->users()->get());
    }
}
