<?php

return [
    'title'         => 'Дашборд',
    'chart_title'   => 'Объём работ по типам за период',
    'chart_no_data' => 'Нет данных за выбранный период',
    'table_total'   => 'Итого',
    'plan_label'    => 'План: :name',
    'coefficient'      => 'Коэффициент',

    'filter' => [
        'users'      => 'Все сотрудники',
        'activities' => 'Все типы работ',
        'shifts'       => 'Все смены',
        'departments'  => 'Все подразделения',
        'date_from'  => 'Дата от',
        'date_to'    => 'Дата до',
        'period'     => 'Период',
    ],

    'validation' => [
        'period_order' => 'Дата конца периода не может быть раньше даты начала.',
        'period_max'   => 'Период не должен превышать :days дней.',
    ],
];
