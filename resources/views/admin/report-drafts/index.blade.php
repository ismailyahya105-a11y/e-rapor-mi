@extends('layouts.dashboard', ['isAdmin' => true])

@section('title', 'Pengelolaan Rapor')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Penerbitan Rapor</p>
            <h1 class="text-2xl font-black tracking-tight text-emerald-950 sm:text-3xl mt-0.5">Pengelolaan Rapor Siswa</h1>
            <p class="text-sm text-emerald-900/60 mt-1">
                Pantau kelengkapan draf rapor per kelas, perbarui pratinjau snapshot nilai, dan terbitkan buku rapor resmi madrasah.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a href="{{ route('admin.leger.index') }}"
               class="inline-flex items-center gap-2 rounded-2xl border border-emerald-900/20 bg-white px-4 py-2.5 text-xs font-bold text-emerald-950 shadow-sm hover:bg-emerald-50 transition">
                <span>📑</span>
                <span>Buka Leger Nilai</span>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="rounded-3xl border border-emerald-950/10 bg-white p-5 shadow-sm space-y-4">
        <form method="GET" action="{{ route('admin.report-drafts.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
            <!-- Filter Semester -->
            <div>
                <label for="filter_semester" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70 mb-1">
                    Semester & Tahun Ajaran
                </label>
                <select id="filter_semester"
                        name="semester_id"
                        onchange="this.form.submit()"
                        class="w-full rounded-xl border border-emerald-950/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-emerald-950 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                    @forelse($semesters as $s)
                        <option value="{{ $s->id }}" {{ $selectedSemester && $selectedSemester->id === $s->id ? 'selected' : '' }}>
                            {{ $s->academicYear?->name ?? 'Tahun ?' }} — {{ $s->name }} {{ $s->is_active ? '(Aktif)' : '' }}
                        </option>
                    @empty
                        <option value="">Belum ada semester</option>
                    @endforelse
                </select>
            </div>

            <!-- Filter Kelas -->
            <div>
                <label for="filter_class" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70 mb-1">
                    Pilihan Kelas
                </label>
                <select id="filter_class"
                        name="school_class_id"
                        onchange="this.form.submit()"
                        class="w-full rounded-xl border border-emerald-950/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-emerald-950 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">Semua Kelas</option>
                    @foreach($availableClasses as $class)
                        <option value="{{ $class->id }}" {{ $selectedClass && $selectedClass->id === $class->id ? 'selected' : '' }}>
                            {{ $class->display_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Pencarian Siswa -->
            <div>
                <label for="filter_q" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70 mb-1">
                    Cari Nama / NIS
                </label>
                <input type="text"
                       id="filter_q"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Nama siswa atau NIS..."
                       class="w-full rounded-xl border border-emerald-950/15 bg-white px-3.5 py-2.5 text-sm font-normal text-emerald-950 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <!-- Tombol Aksi Filter -->
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-900 transition">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['semester_id', 'school_class_id', 'q']))
                    <a href="{{ route('admin.report-drafts.index') }}"
                       class="rounded-xl border border-emerald-950/15 bg-white px-3.5 py-2.5 text-xs font-bold text-emerald-900/70 hover:bg-emerald-50 transition"
                       title="Reset filter ke bawaan">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($selectedSemester)
        <!-- Ringkasan Metrik -->
        @php
            $totalStudents = $enrollments->count();
            $draftCount = $enrollments->filter(fn($e) => $drafts->has($e->student_id))->count();
            $missingDraftCount = $totalStudents - $draftCount;
            $publishedCount = $enrollments->filter(function($e) use ($drafts, $publications) {
                $d = $drafts->get($e->student_id);
                return $d && $publications->has($d->id);
            })->count();
        @endphp

        <div class="grid gap-4 grid-cols-2 sm:grid-cols-4">
            <div class="rounded-2xl border border-emerald-950/10 bg-white p-4 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-900/60">Total Siswa</span>
                <p class="text-2xl font-black text-emerald-950 mt-1">{{ $totalStudents }}</p>
                <span class="text-[11px] text-emerald-900/50">Terdaftar di rombel</span>
            </div>

            <div class="rounded-2xl border border-emerald-950/10 bg-white p-4 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Draf Tersedia</span>
                <p class="text-2xl font-black text-emerald-800 mt-1">{{ $draftCount }}</p>
                <span class="text-[11px] text-emerald-900/50">Sudah disusun snapshot</span>
            </div>

            <div class="rounded-2xl border border-amber-950/10 bg-white p-4 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-700">Belum Disusun</span>
                <p class="text-2xl font-black text-amber-800 mt-1">{{ $missingDraftCount }}</p>
                <span class="text-[11px] text-amber-900/50">Perlu dibuat draf</span>
            </div>

            <div class="rounded-2xl border border-emerald-950/10 bg-white p-4 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Rapor Terbit</span>
                <p class="text-2xl font-black text-emerald-900 mt-1">{{ $publishedCount }}</p>
                <span class="text-[11px] text-emerald-900/50">Buku rapor resmi terbit</span>
            </div>
        </div>

        <!-- Tabel Daftar Draf Rapor -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-emerald-100 bg-emerald-50/50 px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-emerald-950">Daftar Rapor Siswa</h2>
                    <p class="text-xs text-emerald-900/60">
                        Semester: <span class="font-bold text-emerald-900">{{ $selectedSemester->name }}</span>
                        @if($selectedClass)
                            • Kelas: <span class="font-bold text-emerald-900">{{ $selectedClass->display_name }}</span>
                        @else
                            • Seluruh Kelas
                        @endif
                    </p>
                </div>
                <span class="text-xs font-semibold text-emerald-900/60">
                    Menampilkan {{ $enrollments->count() }} siswa
                </span>
            </div>

            @if ($enrollments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-emerald-900/5 text-xs font-bold uppercase tracking-wider text-emerald-900/70 border-b border-emerald-950/10">
                            <tr>
                                <th class="py-3.5 px-4 text-center w-12">No</th>
                                <th class="py-3.5 px-4">Nama Siswa</th>
                                <th class="py-3.5 px-4">NIS</th>
                                <th class="py-3.5 px-4">Kelas</th>
                                <th class="py-3.5 px-4 text-center">Status Draf</th>
                                <th class="py-3.5 px-4 text-center">Status Publikasi</th>
                                <th class="py-3.5 px-4 text-center w-48">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-emerald-950/5">
                            @foreach ($enrollments as $index => $enrollment)
                                @php
                                    $student = $enrollment->student;
                                    $hasDraft = $drafts->has($student->id);
                                    $draft = $hasDraft ? $drafts->get($student->id) : null;
                                    $publication = $draft ? $publications->get($draft->id) : null;
                                @endphp
                                <tr class="hover:bg-emerald-50/40 transition">
                                    <td class="py-3.5 px-4 text-center font-bold text-xs text-emerald-900/50">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-emerald-950">
                                        {{ $student->name }}
                                        @if($student->nisn)
                                            <span class="block text-xs font-normal text-emerald-900/50">NISN: {{ $student->nisn }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-xs text-emerald-900/80">
                                        {{ $student->nis }}
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-emerald-950">
                                        {{ $enrollment->schoolClass?->display_name ?? '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if ($hasDraft)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">
                                                <span>✓</span>
                                                <span>Draf Tersedia</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">
                                                <span>⏳</span>
                                                <span>Belum Disusun</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if ($publication)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-800 px-2.5 py-1 text-xs font-bold text-white shadow-sm">
                                                <span>📄</span>
                                                <span>Terbit</span>
                                            </span>
                                        @elseif ($hasDraft)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                                                <span>📝</span>
                                                <span>Draf Belum Terbit</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-500">
                                                <span>—</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="{{ route('admin.report-drafts.show', ['student' => $student->id, 'semester_id' => $selectedSemester->id]) }}"
                                               class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-900 transition">
                                                <span>Periksa</span>
                                                <span>→</span>
                                            </a>

                                            @if ($hasDraft)
                                                <a href="{{ route('admin.report-drafts.preview', ['student' => $student->id, 'semester_id' => $selectedSemester->id]) }}"
                                                   class="inline-flex items-center gap-1 rounded-xl border border-emerald-950/15 bg-white px-2.5 py-1.5 text-xs font-bold text-emerald-900 hover:bg-emerald-50 transition"
                                                   title="Buka Pratinjau Rapor">
                                                    <span>👁</span>
                                                    <span>Pratinjau</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center">
                    <span class="text-4xl">🎒</span>
                    <h3 class="mt-3 text-base font-bold text-emerald-950">Tidak Ada Siswa</h3>
                    <p class="text-xs text-emerald-900/60 mt-1 max-w-sm mx-auto">
                        @if($search !== '')
                            Tidak ada siswa yang cocok dengan pencarian "{{ $search }}". Coba ubah kata kunci pencarian.
                        @elseif($selectedClass)
                            Belum ada siswa yang ditempatkan di {{ $selectedClass->display_name }} pada semester ini.
                        @else
                            Belum ada siswa yang ditempatkan pada semester ini.
                        @endif
                    </p>
                    @if(request()->hasAny(['school_class_id', 'q']))
                        <a href="{{ route('admin.report-drafts.index', ['semester_id' => $selectedSemester->id]) }}"
                           class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-100 px-4 py-2 text-xs font-bold text-emerald-900 hover:bg-emerald-200 transition">
                            Bersihkan Filter
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @else
        <div class="rounded-3xl border border-dashed border-emerald-950/20 bg-white p-12 text-center">
            <span class="text-4xl">⚠️</span>
            <h3 class="mt-3 text-lg font-bold text-emerald-950">Belum Ada Semester Aktif</h3>
            <p class="text-sm text-emerald-900/60 mt-1 max-w-md mx-auto">
                Silakan buat atau aktifkan semester terlebih dahulu melalui menu Tahun & Semester untuk mengelola draf rapor siswa.
            </p>
            <a href="{{ route('admin.academic-years.index') }}"
               class="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-900 transition">
                <span>🗓️</span>
                <span>Buka Pengaturan Semester</span>
            </a>
        </div>
    @endif
</div>
@endsection
