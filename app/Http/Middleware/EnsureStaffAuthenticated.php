<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffAuthenticated
{
    public function handle(Request $request, Closure $next, string $loginRoute, string ...$roles): Response
    {
        $staffId = $request->session()->get('staff_id');
        $role = $request->session()->get('staff_role');
        $staff = $staffId ? Admin::query()->find($staffId) : null;

        if (! $staff || $staff->role !== $role || ! in_array($staff->role, $roles, true)) {
            $request->session()->forget(['staff_id', 'staff_name', 'staff_role']);

            return redirect()->route($loginRoute);
        }

        return $next($request);
    }
}
