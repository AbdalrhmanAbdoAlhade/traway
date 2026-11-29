<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Support\SupportService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SupportController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:open,pending,resolved,closed'],
            'category' => ['sometimes', 'in:booking,payment,visa,esim,other'],
            'q' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = SupportTicket::query()
            ->with(['user:id,name,email', 'booking:id,reference,service'])
            ->withCount('messages')
            ->latest('last_reply_at')
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        if (! empty($validated['q'])) {
            $term = '%'.$validated['q'].'%';
            $query->where(fn ($q) => $q->where('reference', 'like', $term)
                ->orWhere('subject', 'like', $term));
        }

        return SupportTicketResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(SupportTicket $ticket): SupportTicketResource
    {
        return new SupportTicketResource($ticket->load(['user:id,name,email', 'booking:id,reference,service', 'messages']));
    }

    public function reply(Request $request, SupportTicket $ticket): SupportTicketResource
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'internal' => ['sometimes', 'boolean'],
        ]);

        $this->support->reply(
            $ticket,
            $request->user(),
            $validated['body'],
            SupportTicketMessage::SENDER_STAFF,
            (bool) ($validated['internal'] ?? false),
        );

        return new SupportTicketResource($ticket->refresh()->load(['user:id,name,email', 'messages']));
    }

    public function status(Request $request, SupportTicket $ticket): SupportTicketResource
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,pending,resolved,closed'],
        ]);

        return new SupportTicketResource(
            $this->support->changeStatus($ticket, $validated['status'])->load('messages')
        );
    }
}
