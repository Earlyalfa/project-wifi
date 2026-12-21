<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerRecordsIndexController extends Controller
{
    public function __invoke(
        Request $request,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->customers($request)
            : $employee->customers($request);
    }

    public function show(
        Request $request,
        string $customer,
        AdminController $admin,
        EmployeeController $employee
    ): JsonResponse {
        return $request->user()->isAdmin()
            ? $admin->showCustomer($customer)
            : $employee->showCustomer($request, $customer);
    }
}
