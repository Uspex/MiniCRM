<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardRequest;
use App\Models\Activity;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Routing\Controllers\Middleware;

class DashboardController extends Controller
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permission::PERMISSION_ANALYTICS_DASHBOARD, only: ['dashboard']),
        ];
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function dashboard(DashboardRequest $request, DashboardService $service)
    {
        $dateFrom = $request->dateFrom();
        $dateTo   = $request->dateTo();

        $canViewAll = auth()->user()->can(Permission::PERMISSION_ANALYTICS_ALL_USERS);

        // Без права «все пользователи» данные жёстко ограничены текущим пользователем
        $selectedUserIds = $canViewAll
            ? $request->filterValues('user_id')
            : [auth()->id()];

        $selectedActivityIds = $request->filterValues('activity_id');
        $selectedShifts      = $request->filterValues('shift');
        $selectedDepartments = $request->filterValues('department');

        $result = $service->build($dateFrom, $dateTo, [
            'user_ids'     => $selectedUserIds,
            'activity_ids' => $selectedActivityIds,
            'shifts'       => $selectedShifts,
            'departments'  => $selectedDepartments,
        ]);

        $chartData = $result['chart'];
        $tableData = $result['table'];

        // Пользователи для фильтра (только при праве «все пользователи»)
        $allUsers = $canViewAll ? User::orderBy('name')->get(['id', 'name']) : collect();

        // Все типы работ для фильтра
        $allActivities = Activity::orderBy('name')->get(['id', 'name']);

        $allShifts = collect(Setting::get(Setting::TYPE_SHIFTS, []))->map(fn($s) => [
            'id'   => (int) $s['shift'],
            'name' => $s['name'],
        ]);

        $allDepartments = collect(Setting::get(Setting::TYPE_DEPARTMENTS, []))
            ->pluck('name')
            ->filter()
            ->values();

        $maxPeriodDays = DashboardRequest::MAX_PERIOD_DAYS;

        return view('admin.dashboard', compact(
            'chartData', 'tableData', 'allUsers', 'selectedUserIds',
            'allActivities', 'selectedActivityIds',
            'allShifts', 'selectedShifts',
            'allDepartments', 'selectedDepartments',
            'dateFrom', 'dateTo', 'canViewAll', 'maxPeriodDays'
        ));
    }
}
