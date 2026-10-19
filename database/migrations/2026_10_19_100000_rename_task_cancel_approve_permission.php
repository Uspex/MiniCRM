<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Право task_cancel_approve покрывает одобрение и отклонение запросов обоих типов
     * (отмена и правка) — переименовывается в общее task_request_approve.
     * Меняется только имя строки, поэтому привязки к ролям и пользователям сохраняются.
     */
    public function up(): void
    {
        $this->rename('task_cancel_approve', 'task_request_approve');
    }

    public function down(): void
    {
        $this->rename('task_request_approve', 'task_cancel_approve');
    }

    private function rename(string $from, string $to): void
    {
        $table = config('permission.table_names.permissions', 'permissions');

        // Если новое имя уже существует (например, сидер отработал раньше миграции) — не создаём дубль
        if (DB::table($table)->where('name', $to)->where('guard_name', 'web')->exists()) {
            return;
        }

        DB::table($table)
            ->where('name', $from)
            ->where('guard_name', 'web')
            ->update(['name' => $to, 'updated_at' => now()]);

        // Права кешируются на 24 часа — без сброса будут проверяться старые имена
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
