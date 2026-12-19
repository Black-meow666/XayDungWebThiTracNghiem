<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('attendance_sessions', 'created_by_role')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->string('created_by_role', 20)->default('admin');
            });
        }

        DB::table('attendance_sessions')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('giangvien')
                    ->whereColumn('giangvien.id', 'attendance_sessions.created_by');
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('admins')
                    ->whereColumn('admins.id', 'attendance_sessions.created_by');
            })
            ->update(['created_by_role' => 'teacher']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('attendance_sessions', 'created_by_role')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropColumn('created_by_role');
            });
        }
    }
};
