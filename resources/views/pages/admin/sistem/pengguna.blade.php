<x-layouts.admin
    title="Manajemen Pengguna"
    activeMenu="sistem-pengguna"
    :breadcrumbs="[
        ['label' => 'Akun & Sistem', 'url' => route('admin.sistem.pengguna')],
        ['label' => 'Manajemen Pengguna', 'url' => ''],
    ]"
>
    <div class="space-y-5">
        <h2 class="text-xl font-bold text-darkgreen">Manajemen Pengguna</h2>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <section class="flex flex-col items-start gap-3 rounded-2xl border border-border-soft bg-white p-5">
                <x-icon name="user-group" class="h-6 w-6 text-forest" />
                <h3 class="font-bold text-darkgreen">Akun Siswa</h3>
                <p class="grow text-sm text-muted-text">Buat akun satuan atau massal dengan NIS sebagai username.</p>
                <x-button :href="route('admin.master.siswa.index')" icon="arrow-right" icon-position="right">Kelola Akun Siswa</x-button>
            </section>

            <section class="flex flex-col items-start gap-3 rounded-2xl border border-border-soft bg-white p-5">
                <x-icon name="users" class="h-6 w-6 text-forest" />
                <h3 class="font-bold text-darkgreen">Akun Guru</h3>
                <p class="grow text-sm text-muted-text">Buat akun guru atau atur ulang kata sandinya.</p>
                <x-button :href="route('admin.master.guru.index')" icon="arrow-right" icon-position="right">Kelola Akun Guru</x-button>
            </section>

            @if (auth()->user()->isAdminUtama())
                <section class="flex flex-col items-start gap-3 rounded-2xl border border-border-soft bg-white p-5">
                    <x-icon name="shield-check" class="h-6 w-6 text-forest" />
                    <h3 class="font-bold text-darkgreen">Akun Admin</h3>
                    <p class="grow text-sm text-muted-text">Buat dan kelola akun administrator.</p>
                    <x-button :href="route('admin.manajemen-admin.index')" icon="arrow-right" icon-position="right">Kelola Akun Admin</x-button>
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
