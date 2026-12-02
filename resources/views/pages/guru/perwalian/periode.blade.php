<label class="space-y-1 text-sm">
    <span>Semester</span>
    <select name="tasm" class="block rounded-lg border border-border-soft px-3 py-2">
        @foreach ($periode as $kode)
            <option value="{{ $kode }}" @selected((string) $kode === $tasm)>
                {{ substr($kode, 0, 4) }}/{{ (int) substr($kode, 0, 4) + 1 }} Semester {{ substr($kode, -1) }}
            </option>
        @endforeach
    </select>
</label>
