<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\OutboundMessage;
use App\Models\Payment;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

final class DashboardController extends Controller
{
    public function __invoke(TenantContext $context): JsonResponse
    {
        $timezone = $context->tenant()->timezone;
        $now = CarbonImmutable::now($timezone);
        $monthStart = $now->startOfMonth()->utc();
        $todayStart = $now->startOfDay()->utc();
        $todayEnd = $now->endOfDay()->utc();

        $upcoming = Booking::query()
            ->with(['service', 'professional', 'customer', 'payment'])
            ->where('status', BookingStatus::Confirmed)
            ->where('starts_at', '>=', CarbonImmutable::now())
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        return response()->json([
            'data' => [
                'revenue_month_cents' => (int) Payment::query()
                    ->where('status', PaymentStatus::Paid)
                    ->where('paid_at', '>=', $monthStart)
                    ->sum('amount_cents'),
                'bookings_today' => Booking::query()
                    ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
                    ->whereBetween('starts_at', [$todayStart, $todayEnd])
                    ->count(),
                'pending_payments' => Payment::query()->where('status', PaymentStatus::Pending)->count(),
                'refunds_pending' => Payment::query()->where('status', PaymentStatus::RefundPending)->count(),
                'upcoming' => BookingResource::collection($upcoming),
                'recent_messages' => OutboundMessage::query()
                    ->latest('id')
                    ->limit(6)
                    ->get(['id', 'channel', 'template', 'recipient', 'body', 'sent_at']),
            ],
        ]);
    }
}
