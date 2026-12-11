<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CancelBooking;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListBookingsRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BookingController extends Controller
{
    public function index(ListBookingsRequest $request): AnonymousResourceCollection
    {
        $bookings = Booking::query()
            ->with(['service', 'professional', 'customer', 'payment'])
            ->when($request->validated('from'), fn ($query, $from) => $query->where('starts_at', '>=', $from))
            ->when($request->validated('to'), fn ($query, $to) => $query->where('starts_at', '<=', $to))
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderBy('starts_at')
            ->paginate($request->integer('per_page', 25));

        return BookingResource::collection($bookings);
    }

    public function cancel(Booking $booking, CancelBooking $cancel): BookingResource
    {
        return BookingResource::make($cancel->handle($booking));
    }
}
