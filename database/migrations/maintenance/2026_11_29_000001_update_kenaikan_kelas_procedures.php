<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql');
        if ($db->getDriverName() !== 'mysql') {
            throw new RuntimeException('Pembaruan prosedur kenaikan kelas memerlukan koneksi mysql.');
        }

        $definitions = [];
        foreach (['sp_kenaikan_kelas_pratinjau', 'sp_kenaikan_kelas_commit'] as $name) {
            $definition = file_get_contents(database_path("sql/kenaikan_kelas/{$name}.sql"));
            if ($definition === false || trim($definition) === '') {
                throw new RuntimeException("Definisi prosedur {$name} tidak ditemukan.");
            }
            $definitions[$name] = $definition;
        }

        foreach ($definitions as $name => $definition) {
            $db->unprepared("DROP PROCEDURE IF EXISTS `{$name}`");
            $db->unprepared($definition);
        }
    }

    public function down(): void
    {
        // Pulihkan definisi sebelumnya dari cadangan database jika diperlukan.
    }
};
