<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->route('company');

        if (! $company instanceof Company) {
            abort(404);
        }

        $role = $company->roleFor($request->user());

        if ($role === null) {
            abort(403, 'You are not a member of this company.');
        }

        $request->attributes->set('company_role', $role);

        return $next($request);
    }
}
