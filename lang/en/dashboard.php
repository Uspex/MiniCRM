<?php

return [
    'title'         => 'Dashboard',
    'chart_title'   => 'Production Output by Day',
    'chart_no_data' => 'No data for the selected period',
    'table_total'   => 'Total',
    'plan_label'    => 'Plan: :name',
    'coefficient'      => 'Coefficient',

    'filter' => [
        'users'       => 'All Employees',
        'activities'  => 'All Activities',
        'shifts'      => 'All Shifts',
        'departments' => 'All Departments',
        'date_from'   => 'Date From',
        'date_to'     => 'Date To',
        'period'      => 'Period',
    ],

    'validation' => [
        'period_order' => 'The period end date cannot be earlier than the start date.',
        'period_max'   => 'The period must not exceed :days days.',
    ],
];
