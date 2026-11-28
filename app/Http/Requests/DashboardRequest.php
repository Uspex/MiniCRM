<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DashboardRequest extends FormRequest
{
    // Максимальная длина периода (в днях, включительно)
    const MAX_PERIOD_DAYS = 120;

    // Период по умолчанию — последние 30 дней
    const DEFAULT_PERIOD_DAYS = 30;

    // При ошибке — на дашборд с параметрами по умолчанию (без петли редиректов на невалидный URL)
    protected $redirectRoute = 'admin.dashboard';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_from'     => ['nullable', 'date_format:d.m.Y'],
            'date_to'       => ['nullable', 'date_format:d.m.Y'],
            'user_id'       => ['nullable', 'array'],
            'user_id.*'     => ['nullable', 'integer'],
            'activity_id'   => ['nullable', 'array'],
            'activity_id.*' => ['nullable', 'integer'],
            'shift'         => ['nullable', 'array'],
            'shift.*'       => ['nullable', 'integer'],
            'department'    => ['nullable', 'array'],
            'department.*'  => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'date_from' => __('dashboard.filter.date_from'),
            'date_to'   => __('dashboard.filter.date_to'),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $dateFrom = $this->dateFrom();
                $dateTo   = $this->dateTo();

                if ($dateFrom->gt($dateTo)) {
                    $validator->errors()->add('date_to', __('dashboard.validation.period_order'));
                    return;
                }

                // Carbon 3 возвращает float — округляем, чтобы переход на летнее время не давал 119,96
                if ((int) round($dateFrom->diffInDays($dateTo)) + 1 > self::MAX_PERIOD_DAYS) {
                    $validator->errors()->add('date_to', __('dashboard.validation.period_max', [
                        'days' => self::MAX_PERIOD_DAYS,
                    ]));
                }
            },
        ];
    }

    public function dateFrom(): Carbon
    {
        return $this->filled('date_from')
            ? Carbon::createFromFormat('d.m.Y', $this->input('date_from'))->startOfDay()
            : now()->subDays(self::DEFAULT_PERIOD_DAYS - 1)->startOfDay();
    }

    public function dateTo(): Carbon
    {
        return $this->filled('date_to')
            ? Carbon::createFromFormat('d.m.Y', $this->input('date_to'))->startOfDay()
            : now()->startOfDay();
    }

    /**
     * Непустые значения фильтра-массива.
     */
    public function filterValues(string $key): array
    {
        return array_values(array_filter((array) $this->input($key, [])));
    }
}
