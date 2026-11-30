<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Admin\AdminCustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCustomerController extends Controller
{
    public function __construct(
        private readonly AdminCustomerService $customerService
    ) {
    }

    /** الكروت + القائمة (مع الفلاتر) */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,suspended,deletion_requested'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        return response()->json([
            'stats' => $this->customerService->stats(),
            'data' => $this->customerService->list($request->only(['q', 'status', 'nationality', 'per_page'])),
        ]);
    }

    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'data' => $this->customerService->detail($customer),
        ]);
    }

    public function suspend(Customer $customer): JsonResponse
    {
        return response()->json([
            'message' => __('messages.customer_suspended'),
            'data' => $this->customerService->suspend($customer),
        ]);
    }

    public function activate(Customer $customer): JsonResponse
    {
        return response()->json([
            'message' => __('messages.customer_activated'),
            'data' => $this->customerService->activate($customer),
        ]);
    }

    public function approveDeletion(Customer $customer): JsonResponse
    {
        $this->customerService->approveDeletion($customer);

        return response()->json([
            'message' => __('messages.customer_deleted'),
        ]);
    }

    public function rejectDeletion(Customer $customer): JsonResponse
    {
        return response()->json([
            'message' => __('messages.customer_deletion_rejected'),
            'data' => $this->customerService->rejectDeletion($customer),
        ]);
    }

    /** تصدير CSV */
    public function export(Request $request): StreamedResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,suspended,deletion_requested'],
        ]);

        $rows = $this->customerService->exportCsv($request->only(['q', 'status']));

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="customers.csv"',
        ];

        $callback = function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel Arabic
            if ($rows->isNotEmpty()) {
                fputcsv($out, array_keys($rows->first()));
            }
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
