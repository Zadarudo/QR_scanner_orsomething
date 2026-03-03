<?php

namespace App\Http\Controllers\Api;

use App\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class EventController extends Controller
{
    use ApiResponse;
    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'date' => 'required|date',
            'max_reservation' => 'required|integer|min:1',
            'images' => 'required|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
               $path = $image->store('events', 'public');
               $paths[] = Storage::url($path);
            }
        }
        $validated['images'] = $paths;
        $event = Event::create($validated);
        return $this->successResponse($event, 'Event created successfully', 201);
    }
    
    public function index() 
    {
        $events = Event::withCount([
            'tickets' => function ($query) {
                $query->where('is_canceled', false);
            }
        ])->latest()->get();
        return $this->successResponse($events, 'Events retrieved successfully', 200);
        //ticket_count

        }
        
        public function show($eventId)
        {
            $event = Event::withCount([
                'tickets' => function ($query) {
                    $query->where('is_canceled', false);
                }
            ])->find($eventId);
            
            if (!$event) {
                return $this->errorResponse('Event not found', 404);
                }
                
                return $this->successResponse($event, 'Event retrieved successfully', 200);
                }
                public function update(Request $request, $eventId) {
            
                $event = Event::find($eventId);
            
                if (!$event) {
                    return $this->errorResponse('Event not found', 404);
                }
                    $request->validate([
                        'name' => 'required|string|max:255',
                        'description' => 'required|string',
                        'date' => 'required|date',
                        'max_reservation' => 'required|integer|min:1',
                        'images' => 'required|array',
                        'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                    ]);
            
                    if ($request->hasFile('images')) {
                        foreach ($request->file('images') as $image) {
                           $path = $image->store('events', 'public');
                           $paths[] = Storage::url($path);
                        }
                    }
                    $validated['images'] = $paths;

                    //delete old files
                    foreach ($event->images as $image) {
                        $path = str_replace('/storage/', '', $image);
                        Storage::disk('public')->delete($image);
                    }


                    $event->update($validated);
                    return $this->successResponse($event, 'Event updated successfully', 200);
                }

                public function delete($eventId)
                {
                    $event = Event::find($eventId);

                    if (!$event) {
                        return $this->errorResponse('Event not found', 404);
                    }
                    //delete old files
                    foreach ($event->images as $image) {
                        $path = str_replace('/storage/', '', $image);
                        Storage::disk('public')->delete($path);
                    }
                    $event->delete();
                    return $this->successResponse(null, 'Event deleted successfully', 200);
                }
}
