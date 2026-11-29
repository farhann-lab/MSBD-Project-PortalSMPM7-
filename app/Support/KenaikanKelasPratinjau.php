<?php

namespace App\Support;

final class KenaikanKelasPratinjau
{
    public function __construct(public readonly array $baris)
    {
    }

    public function siap(): bool
    {
        if ($this->baris === []) {
            return false;
        }

        foreach ($this->baris as $siswa) {
            if ($siswa->status_pratinjau !== 'SIAP') {
                return false;
            }
        }

        return true;
    }

    public function fingerprint(): string
    {
        $penempatan = [];
        foreach ($this->baris as $siswa) {
            $penempatan[(int) $siswa->id_siswa] = [
                (int) $siswa->kelas_asal,
                $siswa->kelas_tujuan === null ? null : (int) $siswa->kelas_tujuan,
                $siswa->status_pratinjau,
            ];
        }
        ksort($penempatan, SORT_NUMERIC);

        return hash('sha256', json_encode($penempatan, JSON_THROW_ON_ERROR));
    }
}
