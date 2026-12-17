<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientReminder;
use App\Models\FieldReport;
use App\Models\ReportMeeting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->hasRole(User::ROLE_ADMIN)) {
            return $this->commercialeDashboard($user);
        }

        $activeClientsCount = Client::where('status', Client::STATUS_ACTIF)->count();
        $totalReportsCount = FieldReport::count();
        $reportsToValidateCount = FieldReport::where('status', FieldReport::STATUS_A_VALIDER)->count();
        $totalMeetingsCount = ReportMeeting::count();
        $totalIncome = ReportMeeting::sum('total_income');

        $monthlyMeetings = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $count = ReportMeeting::whereYear('meeting_at', $month->year)
                ->whereMonth('meeting_at', $month->month)
                ->count();
            $monthlyMeetings[] = [
                'label' => $month->translatedFormat('M Y'),
                'count' => $count,
            ];
        }
        $maxMonthly = max(1, collect($monthlyMeetings)->max('count'));

        $reportsPerEmployee = User::where('role', User::ROLE_COMMERCIALE)
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('name')
            ->get()
            ->map(function (User $emp) {
                $emp->reports_count = FieldReport::where('employee_id', $emp->id)->count();
                return $emp;
            });

        $dueReminders = ClientReminder::with('client')
            ->where('is_done', false)
            ->whereDate('remind_at', '<=', now()->toDateString())
            ->orderBy('remind_at')
            ->get();

        $recentMeetings = ReportMeeting::with(['client', 'report.employee'])
            ->orderByDesc('meeting_at')
            ->take(6)
            ->get();

        return view('index', compact(
            'activeClientsCount',
            'totalReportsCount',
            'reportsToValidateCount',
            'totalMeetingsCount',
            'totalIncome',
            'monthlyMeetings',
            'maxMonthly',
            'reportsPerEmployee',
            'dueReminders',
            'recentMeetings'
        ));
    }

    private function commercialeDashboard(User $user): View
    {
        $myClientsCount = Client::where('assigned_agent_id', $user->id)
            ->where('status', Client::STATUS_ACTIF)
            ->count();

        $myReportsCount = FieldReport::where('employee_id', $user->id)->count();
        $myPendingReportsCount = FieldReport::where('employee_id', $user->id)
            ->whereIn('status', [FieldReport::STATUS_BROUILLON, FieldReport::STATUS_A_CORRIGER])
            ->count();

        $myMeetingsQuery = ReportMeeting::whereHas('report', fn ($q) => $q->where('employee_id', $user->id));
        $myMeetingsCount = (clone $myMeetingsQuery)->count();
        $myTotalIncome = (clone $myMeetingsQuery)->sum('total_income');

        $monthlyMeetings = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $count = (clone $myMeetingsQuery)
                ->whereYear('meeting_at', $month->year)
                ->whereMonth('meeting_at', $month->month)
                ->count();
            $monthlyMeetings[] = [
                'label' => $month->translatedFormat('M Y'),
                'count' => $count,
            ];
        }
        $maxMonthly = max(1, collect($monthlyMeetings)->max('count'));

        $myDueReminders = ClientReminder::with('client')
            ->where('user_id', $user->id)
            ->where('is_done', false)
            ->whereDate('remind_at', '<=', now()->toDateString())
            ->orderBy('remind_at')
            ->get();

        $myReportsToFix = FieldReport::with('client')
            ->where('employee_id', $user->id)
            ->where('status', FieldReport::STATUS_A_CORRIGER)
            ->latest()
            ->get();

        $myRecentMeetings = (clone $myMeetingsQuery)
            ->with(['client', 'report'])
            ->orderByDesc('meeting_at')
            ->take(6)
            ->get();

        return view('dashboard-commerciale', compact(
            'myClientsCount',
            'myReportsCount',
            'myPendingReportsCount',
            'myMeetingsCount',
            'myTotalIncome',
            'monthlyMeetings',
            'maxMonthly',
            'myDueReminders',
            'myReportsToFix',
            'myRecentMeetings'
        ));
    }
}
