<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siakad_users', function (Blueprint $table) {
            if (! Schema::hasColumn('siakad_users', 'm_admin_id')) {
                $table->integer('m_admin_id')->nullable()->after('id');
                $table->foreign('m_admin_id', 'fk_siakad_users_m_admin')
                    ->references('id')
                    ->on('m_admin')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('siakad_users', function (Blueprint $table) {
            if (Schema::hasColumn('siakad_users', 'm_admin_id')) {
                $table->dropForeign('fk_siakad_users_m_admin');
                $table->dropColumn('m_admin_id');
            }
        });
    }
};
