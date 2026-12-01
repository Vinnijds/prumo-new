<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\ServiceRequestStatus;
use App\Enums\VisitStatus;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Services\ServiceAreaChecker;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Início do painel: o que precisa de atenção agora (solicitações, liberações, conclusões a conferir).
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = CarbonImmutable::today();

        $selectedDay = $today->addDays(max(0, min(6, $request->integer('dia'))));
        $days = $today->daysUntil($today->addDays(6));

        $pending = ServiceRequest::where('status', ServiceRequestStatus::Pending)->count();
        $toSchedule = ServiceRequest::where('status', ServiceRequestStatus::Accepted)->count();
        $weekVisits = Visit::whereIn('status', VisitStatus::ACTIVE)->whereBetween('starts_at', [$today, $today->addDays(6)->endOfDay()])->count();
        $completedMonth = Visit::where('status', VisitStatus::Completed)->where('finished_at', '>=', $today->startOfMonth())->count();

        $dayVisits = Visit::with(['serviceRequest.customer', 'serviceRequest.service', 'serviceRequest.location', 'professional'])
            ->whereBetween('starts_at', [$selectedDay, $selectedDay->endOfDay()])
            ->whereIn('status', [...VisitStatus::ACTIVE, VisitStatus::Completed->value])
            ->orderBy('starts_at')
            ->get();

        $oldestPending = ServiceRequest::with(['customer', 'service', 'location'])->withCount('pendingInterests')
            ->where('status', ServiceRequestStatus::Pending)->orderBy('created_at')->take(5)->get();

        $areaRestricted = app(ServiceAreaChecker::class)->restricts();

        return view('admin.dashboard', compact(
            'pending', 'toSchedule', 'weekVisits', 'completedMonth', 'dayVisits', 'selectedDay', 'days', 'oldestPending', 'areaRestricted'
        ));
    }
}
