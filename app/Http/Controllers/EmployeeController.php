<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FieldReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $employees = User::where('role', User::ROLE_COMMERCIALE)
            ->orderBy('name')
            ->get()
            ->map(function (User $employee) {
                $employee->reports_count = FieldReport::where('employee_id', $employee->id)->count();
                $employee->validated_reports_count = FieldReport::where('employee_id', $employee->id)
                    ->where('status', FieldReport::STATUS_VALIDE)
                    ->count();

                return $employee;
            });

        return view('employees.index', compact('employees'));
    }

    public function show(User $employee): View
    {
        if ($employee->role !== User::ROLE_COMMERCIALE) {
            abort(404);
        }

        $reports = FieldReport::withCount('meetings')
            ->where('employee_id', $employee->id)
            ->orderByDesc('report_date')
            ->paginate(15);

        return view('employees.show', compact('employee', 'reports'));
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($employee->role !== User::ROLE_COMMERCIALE) {
            abort(404);
        }

        if ($employee->id === $request->user()->id) {
            return back()->withErrors(['delete' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }

        DB::table('sessions')->where('user_id', $employee->id)->delete();

        $hasData = FieldReport::where('employee_id', $employee->id)->exists()
            || Client::where('assigned_agent_id', $employee->id)->exists();

        if ($hasData) {
            $employee->status = User::STATUS_INACTIVE;
            $employee->save();
            $employee->delete();

            return redirect()->route('employees.index')
                ->with('success', 'Employé archivé (conservé pour l\'historique des rapports et clients).');
        }

        $employee->forceDelete();

        return redirect()->route('employees.index')
            ->with('success', 'Employé supprimé avec succès.');
    }
}
