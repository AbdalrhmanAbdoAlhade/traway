<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\Support\SupportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SupportController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:open,pending,resolved,closed'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = SupportTicket::query()
            ->with(['messages', 'booking:id,reference,service'])
            ->where('user_id', $request->user()->getKey())
            ->latest('last_reply_at')
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return SupportTicketResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'category' => ['sometimes', 'in:booking,payment,visa,esim,other'],
            'booking_id' => ['sometimes', 'nullable', 'integer', 'exists:bookings,id'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = $this->support->create($request->user(), $validated);

        return (new SupportTicketResource($ticket->load('messages')))->response()->setStatusCode(201);
    }

    public function show(Request $request, SupportTicket $ticket): SupportTicketResource
    {
        $this->authorizeOwner($request, $ticket);

        return new SupportTicketResource($ticket->load(['messages', 'booking:id,reference,service']));
    }

    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeOwner($request, $ticket);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = $this->support->reply($ticket, $request->user(), $validated['body']);

        return response()->json(['data' => [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'body' => $message->body,
            'created_at' => $message->created_at?->toISOString(),
        ]], 201);
    }

    private function authorizeOwner(Request $request, SupportTicket $ticket): void
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->getKey(), 404);
    }
}
