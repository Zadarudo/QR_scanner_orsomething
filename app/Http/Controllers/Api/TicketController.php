<?php

namespace App\Http\Controllers\Api;

use App\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    use ApiResponse;
    public function store(Request $request, $eventId) {
        $event = Event::find($eventId);

        if (!$event) {
            return $this->errorResponse('Event not found', 404);
        }

        $user = $request->user();
        DB::beginTransaction();

        try {
            $event = Event::where('id', $eventId)->lockForUpdate()->firstOrFail();

            if ($event->date < now()) {
                DB::rollBack();
                return $this->errorResponse('Event has already started', 400);
            }

            $existingTicket = Ticket::where('user_id', $user->id)->where('event_id', $eventId)->where('is_canceled', false)->exists();
            if ($existingTicket) {
                DB::rollBack();
                return $this->errorResponse('You already have a ticket for this event', 409);
            }

            $currentBookings = $event->tickets()->where('is_canceled', false)->count();
            if ($currentBookings >= $event->max_reservation) {
                DB::rollBack();
                return $this->errorResponse('Event is fully booked', 400);
            }

            //ikutanxxxpayload
            $payload = [
                'un' => $user->name, 
                'ue' => $user->email,
                'en' => $event->name,
                'ed' => $event->date->toDateTimeString(),
            ];

            $encode = base64_encode(json_encode($payload));

            $code = 'ikutan-' . uniqid() . '-' . $encode;

            $ticket = Ticket::create([
                'user_id' => $user->id,
                'event_id' => $eventId,
                'code' => $code,
            ]);

            DB::commit();
            return $this->successResponse($ticket, 'Ticket booked successfully', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to book ticket: ' . $e->getMessage(), 500);
        }
    }
    public function indexByUser(Request $request)
    {
        $user = $request->user();
        $tickets = $user->tickets()->latest()->get();
        return $this->successResponse( $tickets, 'User tickets retrieved successfully', 200);
    }
    public function getTicketsByEvent(Request $request, $eventId)
    {
        $event = Event::find($eventId);
        if (!$event) {
            return $this->errorResponse('Event not found', 404);
        }
        $tickets = $event->tickets()->latest()->get();
        return $this->successResponse( $tickets, 'Event tickets retrieved successfully', 200);
    }

    public function indexByEvent (Request $request, $eventId)
    {
        $event = Event::find($eventId);
        if (!$event) {
            return $this->errorResponse('Event not found', 404);
        }
        $tickets = $event->tickets()->where('is_canceled', false)->latest()->get();
        return $this->successResponse( $tickets, 'Event tickets retrieved successfully', 200);
    }

    public function cancel(Request $request, $ticketId)
    {
        
        $ticket = Ticket::find($ticketId);
        if (!$ticket) {
            return $this->errorResponse('Ticket not found', 404);
        }

        if ($ticket->is_canceled) {
            return $this->errorResponse('Ticket is already canceled', 400);
        }

        $ticket->is_canceled = true;
        $ticket->save();

        return $this->successResponse(null, 'Ticket canceled successfully', 200);
    }

    public function checkin(Request $request)
    {
        $code = $request->input('code');
        $ticket = Ticket::where('code', $code)->where('is_canceled', false)->first();
        if (!$ticket) {
            return $this->errorResponse('Invalid or canceled ticket code', 404);
        }

        if ($ticket->is_canceled) {
            return $this->errorResponse('Ticket is canceled', 400);
        }

        if ($ticket->checked_at) {
            return $this->errorResponse('Ticket has already been checked in', 400);
        }

        $ticket->checked_at = now();
        $ticket->save();

        return $this->successResponse(null, 'Ticket checked in successfully', 200);
    }
}
