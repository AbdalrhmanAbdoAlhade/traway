<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreSupportTicketRequest;
use App\Http\Requests\Customer\StoreTicketReplyRequest;
use App\Services\Customer\CustomerSupportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerSupportController extends Controller
{
    public function __construct(private readonly CustomerSupportService $service)
    {
    }

    /** قائمة تذاكر العميل */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'string', 'in:open,pending_agent,awaiting_customer,resolved,closed,reopened'],
            'priority' => ['nullable', 'string', 'in:low,normal,high,urgent'],
            'category' => ['nullable', 'string', 'in:general,booking,payment,visa,hotel,trip,esim,account,refund'],
            'q'        => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:30'],
        ]);

        $rows = $this->service->list(
            $request->user('customer'),
            $request->only(['status', 'priority', 'category', 'q', 'per_page'])
        );

        return response()->json(['data' => $rows]);
    }

    /** تفاصيل تذكرة + كل الردود */
    public function show(Request $request, int $id): JsonResponse
    {
        $ticket = $this->service->show($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->formatDetail($ticket),
        ]);
    }

    /** إنشاء تذكرة دعم جديدة */
    public function store(StoreSupportTicketRequest $request): JsonResponse
    {
        $ticket = $this->service->create(
            $request->user('customer'),
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.ticket_created'),
            'data'    => $this->service->formatDetail($ticket),
        ], 201);
    }

    /** رد العميل على التذكرة */
    public function reply(StoreTicketReplyRequest $request, int $id): JsonResponse
    {
        $reply = $this->service->reply(
            $request->user('customer'),
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.ticket_replied'),
            'data'    => $this->service->formatDetail($reply->ticket),
        ]);
    }

    /** إعادة فتح تذكرة مغلقة/محلولة */
    public function reopen(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket = $this->service->reopen(
            $request->user('customer'),
            $id,
            $request->input('reason')
        );

        return response()->json([
            'message' => __('messages.ticket_reopened'),
            'data'    => $this->service->formatDetail($ticket),
        ]);
    }

    /** تقييم التذكرة (1..5) + ملاحظة */
    public function rate(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'rating'   => ['required', 'integer', 'min:1', 'max:5'],
            'feedback' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket = $this->service->rate(
            $request->user('customer'),
            $id,
            $request->input('rating'),
            $request->input('feedback')
        );

        return response()->json([
            'message' => __('messages.ticket_rated'),
            'data'    => $this->service->formatListItem($ticket),
        ]);
    }

    /** رفع مرفق للتذكرة (multipart) */
    public function uploadAttachment(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
        ]);

        $file = $request->file('file');
        $ext  = $file->getClientOriginalExtension() ?: 'pdf';
        $content = file_get_contents($file->getRealPath());

        $path = $this->service->uploadAttachment(
            $request->user('customer'),
            $id,
            $content,
            $ext
        );

        return response()->json([
            'message' => __('messages.attachment_uploaded'),
            'data'    => [
                'path' => $path,
                'url'  => asset('storage/' . $path),
            ],
        ]);
    }
}
