<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IssueIndexController extends Controller
{
    public function __invoke(
        Request $request,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->complaints($request)
            : $employee->issues($request);
    }

    public function show(
        Request $request,
        int $issue,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->showComplaint($issue)
            : $employee->showIssue($issue);
    }

    public function updateStatus(
        Request $request,
        int $issue,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->updateComplaintStatus($request, $issue)
            : $employee->updateIssueStatus($request, $issue);
    }
}
