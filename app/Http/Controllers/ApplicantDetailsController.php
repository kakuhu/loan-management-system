<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Applicant;
use App\Services\ApplicantAccess;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicantDetailsController extends Controller
{
    public function show(Request $request, Applicant $applicant, ApplicantAccess $access): View
    {
        abort_unless($access->canView($applicant), 403);

        app(AuditLogger::class)->record('applicant_details_viewed', 'applicant', $applicant->id);
        $creator = $applicant->created_by
            ? Admin::query()->find($applicant->created_by)
            : null;

        return view('applications.show', compact('applicant', 'creator'));
    }
}
