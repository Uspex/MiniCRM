<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Покрывающие индексы для агрегатов дашборда и отчётов (SUM по типу работ и рабочему дню).
 *
 * Все колонки запроса есть в индексе — строки таблицы (с TEXT/JSON-полями) не читаются.
 * - by_day:  период без фильтра сотрудников (root) + отчёт «Коэффициент»;
 * - by_user: фильтр по сотрудникам / отделу и не-root (только свои операции), список операций не-root.
 *
 * tasks_work_day_index удаляется — он левый префикс by_day и полностью им заменяется.
 * tasks_user_id_foreign (индекс FK user_id) тоже удаляется — внешний ключ обслуживает by_user (начинается с user_id).
 * Замеры на 1 млн операций: docs/reports/27-11-2026-dashboard-performance.md.
 */
return new class extends Migration
{
    private const COVERING_TAIL = ['shift', 'request_type', 'request_status', 'product_count', 'runtime'];

    public function up(): void
    {
        // Проверки hasIndex — повторный запуск после частично выполненной миграции не падает на дублях
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasIndex('tasks', 'tasks_dashboard_by_day_index')) {
                $table->index(
                    array_merge(['work_day', 'activity_id', 'user_id'], self::COVERING_TAIL),
                    'tasks_dashboard_by_day_index'
                );
            }
            if (! Schema::hasIndex('tasks', 'tasks_dashboard_by_user_index')) {
                $table->index(
                    array_merge(['user_id', 'work_day', 'activity_id'], self::COVERING_TAIL),
                    'tasks_dashboard_by_user_index'
                );
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasIndex('tasks', 'tasks_work_day_index')) {
                $table->dropIndex('tasks_work_day_index');
            }
            // Неявный индекс FK InnoDB удаляет сам; если он был создан явно (например, после отката) —
            // удаляем, чтобы состояние везде было одинаковым: FK user_id обслуживает by_user
            if (Schema::hasIndex('tasks', 'tasks_user_id_foreign')) {
                $table->dropIndex('tasks_user_id_foreign');
            }
        });
    }

    public function down(): void
    {
        // Проверки hasIndex — чтобы откат проходил и из частично откаченного состояния
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasIndex('tasks', 'tasks_work_day_index')) {
                $table->index('work_day', 'tasks_work_day_index');
            }
            // InnoDB при up() сам удалил неявный индекс FK user_id (его заменил by_user) —
            // без него by_user удалить нельзя: «needed in a foreign key constraint»
            if (! Schema::hasIndex('tasks', 'tasks_user_id_foreign')) {
                $table->index('user_id', 'tasks_user_id_foreign');
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasIndex('tasks', 'tasks_dashboard_by_day_index')) {
                $table->dropIndex('tasks_dashboard_by_day_index');
            }
            if (Schema::hasIndex('tasks', 'tasks_dashboard_by_user_index')) {
                $table->dropIndex('tasks_dashboard_by_user_index');
            }
        });
    }
};
