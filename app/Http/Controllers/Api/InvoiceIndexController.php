<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceIndexController extends Controller
{
    public function __invoke(
        Request $request,
        AdminController $admin,
        CustomerController $customer,
        EmployeeController $employee
    ): JsonResponse {
        return match ($request->user()->role) {
            'admin' => $admin->payments($request),
            'pegawai' => $employee->payments($request),
            'pelanggan' => $customer->bills($request),
            default => response()->json(['message' => 'Role akun tidak valid.'], 403),
        };
    }
}
