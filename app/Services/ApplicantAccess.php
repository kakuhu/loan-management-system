<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Applicant;

class ApplicantAccess
{
    public function canView(Applicant $applicant): bool
    {
        $staffId = session('staff_id');
        $staffRole = session('staff_role');

        if ($staffId && in_array($staffRole, ['loan_officer', 'field_agent', 'credit_officer'], true)) {
            $staff = Admin::query()
                ->whereKey($staffId)
                ->where('role', $staffRole)
                ->first();

            if ($staff) {
                return $staffRole === 'credit_officer'
                    || (int) $applicant->created_by === (int) $staff->id;
            }
        }

        $adminId = session('admin_id');

        return (bool) ($adminId && Admin::query()
            ->whereKey($adminId)
            ->where('role', 'admin')
            ->exists());
    }
}
