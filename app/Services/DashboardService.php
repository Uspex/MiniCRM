<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Данные графика и таблицы «Объём работ по типам за период».
     *
     * @param  array{user_ids: array, activity_ids: array, shifts: array, departments: array}  $filters
     * @return array{chart: array{labels: array, datasets: array}, table: array}
     */
    public function build(Carbon $dateFrom, Carbon $dateTo, array $filters): array
    {
        $dates = $this->dates($dateFrom, $dateTo);
        $rows  = $this->aggregate($dateFrom, $dateTo, $filters);

        // Индекс [activity_id][Y-m-d] => строка агрегата: один проход вместо поиска по коллекции на каждую ячейку
        $index = [];
        foreach ($rows as $row) {
            $index[(int) $row->activity_id][$row->date] = $row;
        }

        $activities = empty($index)
            ? collect()
            : Activity::whereIn('id', array_keys($index))->orderBy('id')->get();

        $datasets = [];
        $tableRows = [];

        foreach ($activities as $activity) {
            $byDate = $index[$activity->id] ?? [];
            $fact = [];
            $plan = [];

            foreach ($dates as $date) {
                $row = $byDate[$date] ?? null;
                $value = $row ? (int) $row->total : 0;
                $fact[] = $value;

                // Линия плана — ожидаемое кол-во: (runtime × 3600) / plan_time.
                // Для активностей без plan_time план приравнивается к факту (нерегулярные виды работ).
                if ($activity->plan_time) {
                    $plan[] = ($row && $row->total_runtime)
                        ? round(($row->total_runtime * 3600) / $activity->plan_time)
                        : 0;
                } else {
                    $plan[] = $value;
                }
            }

            $datasets[] = [
                'label' => $activity->name,
                'data'  => $fact,
            ];
            $datasets[] = [
                'label'  => __('dashboard.plan_label', ['name' => $activity->name]),
                'data'   => $plan,
                'isPlan' => true,
            ];

            $tableRows[] = [
                'label' => $activity->name,
                'fact'  => $fact,
                'plan'  => $plan,
            ];
        }

        return [
            'chart' => [
                'labels'   => array_map(fn ($d) => Carbon::parse($d)->format('d.m'), $dates),
                'datasets' => $datasets,
            ],
            'table' => $this->buildTable($tableRows, count($dates)),
        ];
    }

    /**
     * Все даты периода в формате Y-m-d (включительно).
     */
    private function dates(Carbon $dateFrom, Carbon $dateTo): array
    {
        $dates = [];
        foreach (CarbonPeriod::create($dateFrom->copy()->startOfDay(), '1 day', $dateTo->copy()->startOfDay()) as $day) {
            $dates[] = $day->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * SUM по типу работ и рабочему дню. Без гидратации моделей — строки stdClass.
     */
    private function aggregate(Carbon $dateFrom, Carbon $dateTo, array $filters)
    {
        $query = Task::query()
            ->select(
                'activity_id',
                'work_day as date',
                DB::raw('SUM(product_count) as total'),
                DB::raw('SUM(runtime) as total_runtime')
            )
            ->reportable()
            ->whereBetween('work_day', [$dateFrom->format('Y-m-d'), $dateTo->format('Y-m-d')])
            ->groupBy('activity_id', 'work_day');

        if (!empty($filters['user_ids'])) {
            $query->whereIn('user_id', $filters['user_ids']);
        }

        if (!empty($filters['activity_ids'])) {
            $query->whereIn('activity_id', $filters['activity_ids']);
        }

        if (!empty($filters['shifts'])) {
            $query->whereIn('shift', $filters['shifts']);
        }

        if (!empty($filters['departments'])) {
            $query->whereIn('user_id', User::select('id')->whereIn('department', $filters['departments']));
        }

        return $query->toBase()->get();
    }

    /**
     * Ячейки таблицы с итогами и коэффициентами (раньше считались в Blade).
     *
     * Ячейка: ['text' => string, 'coeff' => float|null, 'ok' => bool].
     */
    private function buildTable(array $tableRows, int $daysCount): array
    {
        $columnFact = array_fill(0, $daysCount, 0);
        $columnPlan = array_fill(0, $daysCount, 0);
        $rows = [];

        foreach ($tableRows as $tableRow) {
            $cells = [];
            foreach ($tableRow['fact'] as $i => $value) {
                $planVal = $tableRow['plan'][$i];
                $cells[] = $this->dayCell($value, $planVal);

                $columnFact[$i] += $value;
                $columnPlan[$i] += $planVal ?: 0;
            }

            $rows[] = [
                'label' => $tableRow['label'],
                'cells' => $cells,
                'total' => $this->totalCell(array_sum($tableRow['fact']), array_sum($tableRow['plan'])),
            ];
        }

        $footer = null;
        if (count($rows) > 1) {
            $footerCells = [];
            foreach ($columnFact as $i => $colFact) {
                $footerCells[] = $this->dayCell($colFact, $columnPlan[$i]);
            }

            $footer = [
                'cells' => $footerCells,
                'total' => $this->totalCell(array_sum($columnFact), array_sum($columnPlan)),
            ];
        }

        return [
            'rows'   => $rows,
            'footer' => $footer,
        ];
    }

    /**
     * Ячейка дня: «факт/план», подсветка по сравнению факта с планом.
     */
    private function dayCell($fact, $plan): array
    {
        $text = '';
        if ($fact || $plan) {
            $text = ($fact ?: 0) . ($plan ? '/' . $plan : '');
        }

        $hasCoeff = $plan && $fact;

        return [
            'text'  => $text,
            'coeff' => $hasCoeff ? round($fact / $plan, 2) : null,
            'ok'    => $hasCoeff && $fact >= $plan,
        ];
    }

    /**
     * Ячейка «Итого»: подсветка по округлённому коэффициенту.
     */
    private function totalCell($fact, $plan): array
    {
        $coeff = ($plan && $fact) ? round($fact / $plan, 2) : null;

        return [
            'text'  => $fact . ($plan ? '/' . $plan : ''),
            'coeff' => $coeff,
            'ok'    => $coeff !== null && $coeff >= 1,
        ];
    }
}
