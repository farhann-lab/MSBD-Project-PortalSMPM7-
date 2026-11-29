<x-layouts.admin
    :title="'Tinjau penonaktifan ' . $jenis"
    :active-menu="'master-' . $jenis"
    :breadcrumbs="[
        ['label' => $jenis === 'guru' ? 'Guru & Tendik' : 'Data Siswa', 'url' => $urlKembali],
        ['label' => 'Tinjau penonaktifan', 'url' => ''],
    ]"
>
    <section class="max-w-xl space-y-5 rounded-2xl border border-border-soft bg-white p-6 shadow-xs">
        <h1 class="text-xl font-semibold">Nonaktifkan {{ $nama }}?</h1>

        @if (session('error'))
            <p role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ session('error') }}</p>
        @endif

        <dl class="divide-y divide-border-soft rounded-xl border border-border-soft">
            @foreach ($dampak as $label => $jumlah)
                <div class="flex justify-between gap-4 px-4 py-3 text-sm">
                    <dt>{{ $label }}</dt>
                    <dd class="font-semibold">{{ $jumlah }}</dd>
                </div>
            @endforeach
        </dl>

        <form action="{{ $urlNonaktif }}" method="POST" class="flex flex-wrap justify-end gap-3">
            @csrf
            @method('DELETE')
            <a href="{{ $urlKembali }}" class="rounded-xl border border-border-soft px-4 py-2 text-sm font-semibold">Batal</a>
            <button type="submit" class="rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">
                Nonaktifkan {{ $jenis }}
            </button>
        </form>
    </section>
</x-layouts.admin>
