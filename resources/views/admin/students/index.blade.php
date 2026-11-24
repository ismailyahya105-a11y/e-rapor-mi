@extends('layouts.dashboard', ['isAdmin' => true])

@section('title', 'Data Siswa')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 flex-1">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Master Data</p>
                <h1 class="text-2xl font-black tracking-tight text-emerald-950 sm:text-3xl mt-0.5">Data Induk Siswa</h1>
                <p class="text-sm text-emerald-900/60 mt-1">Kelola identitas resmi siswa madrasah (NIS, NISN, tempat/tanggal lahir, alamat, status, dan riwayat).</p>
            </div>

            <a href="{{ route('admin.students.create') }}"
               id="btn-open-modal"
               class="inline-flex shrink-0 items-center gap-2 rounded-2xl bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-950/15 hover:bg-emerald-900 transition self-start sm:self-auto focus:outline-none focus:ring-2 focus:ring-emerald-700/50">
                <span class="text-base font-black">+</span>
                <span>Tambah Siswa Baru</span>
            </a>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white p-4 sm:p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.students.index') }}" class="grid gap-3 sm:gap-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-emerald-900/60">Pencarian Siswa</label>
                    <div class="mt-1 flex gap-2">
                        <input type="text"
                               name="q"
                               value="{{ $search }}"
                               placeholder="Cari berdasarkan NIS, NISN, atau Nama Siswa..."
                               class="w-full min-w-0 rounded-xl border border-emerald-200 px-3.5 py-2 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        <button type="submit" class="shrink-0 rounded-xl bg-emerald-800 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-900 transition">
                            Cari
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-emerald-900/60">Filter Status</label>
                    <select name="status" onchange="this.form.submit()" class="mt-1 w-full rounded-xl border border-emerald-200 px-3.5 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $selectedStatus === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="lulus" {{ $selectedStatus === 'lulus' ? 'selected' : '' }}>Lulus</option>
                        <option value="mutasi" {{ $selectedStatus === 'mutasi' ? 'selected' : '' }}>Mutasi</option>
                        <option value="nonaktif" {{ $selectedStatus === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-emerald-900/60">Filter Jenis Kelamin</label>
                    <select name="gender" onchange="this.form.submit()" class="mt-1 w-full rounded-xl border border-emerald-200 px-3.5 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        <option value="">Semua Gender</option>
                        <option value="Laki-laki" {{ $selectedGender === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ $selectedGender === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Tabel Siswa -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white p-4 sm:p-6 shadow-sm overflow-hidden">
            <div class="overflow-x-auto overscroll-x-contain">
                <table class="w-full min-w-[720px] text-left text-sm text-emerald-950">
                    <thead class="border-b border-emerald-100 bg-emerald-50/60 text-xs uppercase font-bold text-emerald-900/70 whitespace-nowrap">
                        <tr>
                            <th class="px-4 py-3.5">NIS</th>
                            <th class="px-4 py-3.5">NISN</th>
                            <th class="px-4 py-3.5">Nama Lengkap</th>
                            <th class="px-4 py-3.5">Jenis Kelamin</th>
                            <th class="px-4 py-3.5">Kelas Semester Aktif</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Wali Terhubung</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-emerald-100/60">
                        @forelse ($students as $student)
                            @php
                                $currClass = $student->currentClass($activeSemester);
                            @endphp
                            <tr class="hover:bg-emerald-50/40">
                                <td class="px-4 py-3 font-mono font-bold text-emerald-900 whitespace-nowrap">{{ $student->nis }}</td>
                                <td class="px-4 py-3 font-mono text-emerald-900/70 whitespace-nowrap">{{ $student->nisn ?? '-' }}</td>
                                <td class="px-4 py-3 font-semibold">
                                    <a href="{{ route('admin.students.show', $student) }}" class="text-emerald-950 hover:text-emerald-700 transition">
                                        {{ $student->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $student->gender }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($currClass)
                                        <span class="inline-flex rounded-lg bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">
                                            {{ $currClass->display_name }}
                                        </span>
                                    @else
                                        <span class="text-xs text-emerald-900/40 italic">Belum ditempatkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $student->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ ucfirst($student->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($student->guardians->isNotEmpty())
                                        <span class="text-xs font-medium text-emerald-900">
                                            {{ $student->guardians->pluck('name')->join(', ') }}
                                        </span>
                                    @else
                                        <span class="text-xs text-rose-600/70 italic">Belum ada wali</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 sm:gap-2">
                                        <a href="{{ route('admin.students.show', $student) }}" class="rounded-lg border border-emerald-200 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 transition">
                                            Detail
                                        </a>
                                        <a href="{{ route('admin.students.edit', $student) }}" class="rounded-lg border border-emerald-200 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 transition">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Hapus siswa {{ $student->name }}? Jika sudah memiliki penempatan kelas atau hubungan wali, gunakan ubah status ke nonaktif.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-emerald-900/50">
                                    Tidak ada data siswa yang cocok dengan kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $students->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Tambah Siswa Baru (Pop-up) -->
    <div id="student-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="student-modal-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 {{ $errors->any() ? '' : 'hidden' }}"
         tabindex="-1">
        <!-- Backdrop Overlay -->
        <div id="student-modal-backdrop"
             class="fixed inset-0 bg-emerald-950/60 backdrop-blur-xs transition-opacity"
             aria-hidden="true"></div>

        <!-- Modal Content Card -->
        <div class="relative w-full max-w-2xl rounded-3xl bg-white shadow-2xl border border-emerald-950/10 flex flex-col max-h-[calc(100dvh-2rem)] overflow-hidden z-10 animate-in fade-in zoom-in-95 duration-150">
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-emerald-100 bg-emerald-50/60 shrink-0">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Formulir Siswa</p>
                    <h3 id="student-modal-title" class="text-lg sm:text-xl font-black text-emerald-950">
                        Tambah Data Siswa Baru
                    </h3>
                </div>
                <button type="button"
                        id="btn-close-modal-x"
                        aria-label="Tutup modal"
                        class="rounded-xl p-2 text-emerald-800/60 hover:bg-emerald-100 hover:text-emerald-950 transition focus:outline-none focus:ring-2 focus:ring-emerald-700/40">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('admin.students.store') }}" id="student-modal-form" class="flex flex-col flex-1 overflow-hidden">
                @csrf

                <!-- Scrollable Form Body -->
                <div class="p-6 overflow-y-auto overscroll-contain flex-1 space-y-5">
                    @include('admin.students._form_fields')
                </div>

                <!-- Footer Buttons (Always visible at the bottom) -->
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-emerald-100 bg-emerald-50/40 shrink-0">
                    <button type="button"
                            id="btn-close-modal-cancel"
                            class="rounded-xl border border-emerald-200 px-5 py-2.5 text-sm font-semibold text-emerald-900 hover:bg-emerald-100 transition focus:outline-none focus:ring-2 focus:ring-emerald-700/40">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-emerald-800 px-6 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-950/15 hover:bg-emerald-900 transition focus:outline-none focus:ring-2 focus:ring-emerald-700/50">
                        Simpan Data Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Modal Pengelolaan Data Siswa -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const openBtn = document.getElementById('btn-open-modal');
            const modal = document.getElementById('student-modal');
            if (!openBtn || !modal) return;

            const backdrop = document.getElementById('student-modal-backdrop');
            const closeBtnX = document.getElementById('btn-close-modal-x');
            const cancelBtn = document.getElementById('btn-close-modal-cancel');
            const nisInput = document.getElementById('student_field_nis');

            function openModal() {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');

                // Fokus ke input error pertama atau NIS
                const firstError = modal.querySelector('.border-rose-400');
                if (firstError) {
                    firstError.focus();
                } else if (nisInput) {
                    nisInput.focus();
                }
            }

            function closeModal() {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                if (openBtn) {
                    openBtn.focus();
                }
            }

            openBtn.addEventListener('click', function (e) {
                // Pertahankan fallback navigasi langsung ke /admin/siswa/tambah bila JS gagal
                e.preventDefault();
                openModal();
            });

            if (closeBtnX) closeBtnX.addEventListener('click', closeModal);
            if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
            if (backdrop) backdrop.addEventListener('click', closeModal);

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });

            // Jika halaman dimuat dengan validasi gagal, aktifkan penguncian scroll dan fokus
            if (!modal.classList.contains('hidden')) {
                document.body.classList.add('overflow-hidden');
                const firstError = modal.querySelector('.border-rose-400') || nisInput;
                if (firstError) firstError.focus();
            }
        });
    </script>
@endsection
