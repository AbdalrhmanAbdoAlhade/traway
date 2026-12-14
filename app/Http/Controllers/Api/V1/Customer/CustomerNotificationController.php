<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerNotificationController extends Controller
{
    public function __construct(private readonly CustomerNotificationService $service)
    {
    }

    /** قائمة الإشعارات (فلترة بالنوع / المقروء / غير المقروء) */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'type'     => ['nullable', 'string', 'in:system,booking,payment,promotion,visa,hotel,trip,esim,support,account'],
            'unread'   => ['nullable', 'in:0,1'],
            'read'     => ['nullable', 'in:0,1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $rows = $this->service->list(
            $request->user('customer'),
            $request->only(['type', 'unread', 'read', 'per_page'])
        );

        return response()->json(['data' => $rows]);
    }

    /** إحصائيات الإشعارات للشريط العلوي */
    public function stats(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->stats($request->user('customer')),
        ]);
    }

    /** تفاصيل إشعار */
    public function show(Request $request, int $id): JsonResponse
    {
        $n = $this->service->show($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->format($n),
        ]);
    }

    /** وضع علامة مقروء */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $n = $this->service->markAsRead($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.notification_marked_read'),
            'data'    => $this->service->format($n),
        ]);
    }

    /** وضع علامة مقروء للكل */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $count = $this->service->markAllAsRead($request->user('customer'));

        return response()->json([
            'message' => __('messages.all_notifications_read'),
            'count'   => $count,
        ]);
    }

    /** وضع علامة غير مقروء */
    public function markAsUnread(Request $request, int $id): JsonResponse
    {
        $n = $this->service->markAsUnread($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.notification_marked_unread'),
            'data'    => $this->service->format($n),
        ]);
    }

    /** حذف إشعار */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->delete($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.notification_deleted'),
        ]);
    }

    /** مسح كل الإشعارات (أو المقروءة فقط) */
    public function clear(Request $request): JsonResponse
    {
        $request->validate([
            'only_read' => ['nullable', 'boolean'],
        ]);

        $count = $this->service->clear(
            $request->user('customer'),
            (bool) $request->input('only_read', false)
        );

        return response()->json([
            'message' => __('messages.notifications_cleared'),
            'count'   => $count,
        ]);
    }
}
