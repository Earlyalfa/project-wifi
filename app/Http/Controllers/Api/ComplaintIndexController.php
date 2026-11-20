<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplaintIndexController extends Controller
{
    public function __invoke(
        Request $request,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->complaints($request)
            : $employee->complaints($request);
    }

    public function show(
        Request $request,
        int $complaint,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->showComplaint($complaint)
            : $employee->showComplaint($complaint);
    }

    public function updateStatus(
        Request $request,
        int $complaint,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->updateComplaintStatus($request, $complaint)
            : $employee->updateComplaintStatus($request, $complaint);
    }
}
