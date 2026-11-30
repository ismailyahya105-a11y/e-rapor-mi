@extends('layouts.dashboard', ['isAdmin' => true])

@section('title', 'Pemantauan Asisten AI — RAPORTKU')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <!-- Header Banner -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 p-6 sm:p-7 text-white shadow-xl shadow-emerald-950/15">
            <div class="absolute -right-8 -top-8 size-48 rounded-full bg-amber-400/10 blur-2xl"></div>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-300">
                        <span>🛡️</span> Monitoring Asisten AI
                    </span>
                    <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl text-white">
                        Pemantauan Aktivitas AI RAPORTKU
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-emerald-100/80 max-w-2xl leading-relaxed">
                        Pantau riwayat percakapan otomatis wali murid, ketepatan sumber data rapor resmi yang digunakan, waktu respons, dan status operasional layanan AI madrasah.
                    </p>
                </div>
                <div class="shrink-0 flex items-center gap-2 rounded-2xl bg-white/10 px-4 py-2.5 backdrop-blur border border-white/10 text-xs">
                    <span class="text-amber-300 text-base">✦</span>
                    <div>
                        <strong class="block text-white font-semibold">Jawaban AI berdasarkan data RAPORTKU</strong>
                        <span class="text-emerald-200/70 text-[11px]">Audit & Pemantauan Transparan</span>
                    </div>
                </div>
            </div>
        </div>

        @if (! $stats['is_enabled'])
            <div class="rounded-2xl border border-amber-300/80 bg-amber-50/90 p-4 text-xs sm:text-sm text-amber-950 shadow-sm flex items-start gap-3">
                <span class="text-lg">⚙️</span>
                <div>
                    <strong class="font-bold">Status Konfigurasi AI</strong>
                    <p class="mt-0.5 text-amber-900/80">
                        Fitur AI belum aktif karena AI_API_KEY belum diisi. Masukkan API key pada file .env atau Environment Variables hosting.
                    </p>
                </div>
            </div>
        @endif

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
            <!-- Status Layanan -->
            <div class="rounded-2xl bg-white border border-emerald-950/10 p-4 shadow-xs">
                <span class="text-emerald-900/60 block text-[10px] font-bold uppercase tracking-wider">Status Layanan</span>
                <div class="mt-1 flex items-center gap-2">
                    @if ($stats['is_enabled'])
                        <span class="size-2 rounded-full bg-emerald-600 animate-pulse"></span>
                        <strong class="text-sm font-black text-emerald-800">Aktif</strong>
                    @else
                        <span class="size-2 rounded-full bg-rose-500"></span>
                        <strong class="text-sm font-black text-rose-700">Nonaktif</strong>
                    @endif
                </div>
                <span class="text-[11px] text-emerald-900/50 mt-0.5 block truncate">
                    {{ $stats['provider'] }} • {{ $stats['model'] }}
                </span>
            </div>

            <!-- Pertanyaan Hari Ini -->
            <div class="rounded-2xl bg-white border border-emerald-950/10 p-4 shadow-xs">
                <span class="text-emerald-900/60 block text-[10px] font-bold uppercase tracking-wider">Pertanyaan Hari Ini</span>
                <strong class="mt-1 text-xl font-black text-emerald-950 block">{{ $stats['questions_today'] }}</strong>
                <span class="text-[11px] text-emerald-900/50 block">{{ $stats['conversations_today'] }} sesi aktif</span>
            </div>

            <!-- Rata-rata Waktu Respons -->
            <div class="rounded-2xl bg-white border border-emerald-950/10 p-4 shadow-xs">
                <span class="text-emerald-900/60 block text-[10px] font-bold uppercase tracking-wider">Waktu Respons</span>
                <strong class="mt-1 text-xl font-black text-emerald-950 block">{{ $stats['avg_response_time_ms'] }} ms</strong>
                <span class="text-[11px] text-emerald-900/50 block">Rata-rata sistem</span>
            </div>

            <!-- Pertanyaan Tanpa Data -->
            <div class="rounded-2xl bg-white border border-emerald-950/10 p-4 shadow-xs">
                <span class="text-emerald-900/60 block text-[10px] font-bold uppercase tracking-wider">Tanpa Data Rapor</span>
                <strong class="mt-1 text-xl font-black text-amber-800 block">{{ $stats['no_data_count'] }}</strong>
                <span class="text-[11px] text-amber-900/60 block">Belum terbit / kosong</span>
            </div>

            <!-- Gagal / Error -->
            <div class="rounded-2xl bg-white border border-emerald-950/10 p-4 shadow-xs">
                <span class="text-emerald-900/60 block text-[10px] font-bold uppercase tracking-wider">Log Error</span>
                <strong class="mt-1 text-xl font-black {{ $stats['failed_count'] > 0 ? 'text-rose-700' : 'text-emerald-900' }} block">
                    {{ $stats['failed_count'] }}
                </strong>
                <span class="text-[11px] text-emerald-900/50 block">Kendala provider</span>
            </div>

            <!-- Batas Laju (Rate Limit) -->
            <div class="rounded-2xl bg-white border border-emerald-950/10 p-4 shadow-xs">
                <span class="text-emerald-900/60 block text-[10px] font-bold uppercase tracking-wider">Batas Laju (Rate Limit)</span>
                <strong class="mt-1 text-xl font-black text-emerald-950 block">{{ $stats['rate_limit'] }}/menit</strong>
                <span class="text-[11px] text-emerald-900/50 block">Per akun wali</span>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white p-5 shadow-sm space-y-3">
            <form method="GET" action="{{ route('admin.asisten-ai.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end text-xs">
                <!-- Search Input -->
                <div class="lg:col-span-2">
                    <label for="searchQuery" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900/60 mb-1">
                        Pencarian Kata Kunci / Pertanyaan:
                    </label>
                    <input type="text"
                           id="searchQuery"
                           name="q"
                           value="{{ $filters['q'] ?? '' }}"
                           placeholder="Cari pertanyaan wali, jawaban, nama siswa..."
                           class="w-full rounded-2xl border border-emerald-950/15 bg-white px-3.5 py-2 text-xs text-emerald-950 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20">
                </div>

                <!-- Filter Tanggal -->
                <div>
                    <label for="filterDate" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900/60 mb-1">
                        Rentang Waktu:
                    </label>
                    <select id="filterDate" name="date_filter" onchange="this.form.submit()"
                            class="w-full rounded-2xl border border-emerald-950/15 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-950 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20">
                        <option value="all" {{ ($filters['date_filter'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Riwayat</option>
                        <option value="today" {{ ($filters['date_filter'] ?? '') === 'today' ? 'selected' : '' }}>Hari Ini</option>
                        <option value="7days" {{ ($filters['date_filter'] ?? '') === '7days' ? 'selected' : '' }}>7 Hari Terakhir</option>
                        <option value="30days" {{ ($filters['date_filter'] ?? '') === '30days' ? 'selected' : '' }}>30 Hari Terakhir</option>
                    </select>
                </div>

                <!-- Filter Kelas -->
                <div>
                    <label for="filterClass" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900/60 mb-1">
                        Filter Kelas:
                    </label>
                    <select id="filterClass" name="school_class_id" onchange="this.form.submit()"
                            class="w-full rounded-2xl border border-emerald-950/15 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-950 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua Kelas</option>
                        @foreach ($classes as $cls)
                            <option value="{{ $cls->id }}" {{ ($filters['school_class_id'] ?? '') == $cls->id ? 'selected' : '' }}>
                                {{ $cls->display_name }} ({{ $cls->academicYear?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Semester -->
                <div>
                    <label for="filterSemester" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900/60 mb-1">
                        Filter Semester:
                    </label>
                    <select id="filterSemester" name="semester_id" onchange="this.form.submit()"
                            class="w-full rounded-2xl border border-emerald-950/15 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-950 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua Semester</option>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ ($filters['semester_id'] ?? '') == $sem->id ? 'selected' : '' }}>
                                {{ $sem->name }} ({{ $sem->academicYear?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        <!-- Table / List of Conversations -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-emerald-950/10 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-emerald-950">Log Percakapan Wali Murid dengan AI</h3>
                    <p class="text-xs text-emerald-900/60 mt-0.5">Memantau dialog otomatis, sumber data resmi, dan responsivitas sistem</p>
                </div>
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                    {{ $conversations->total() }} Log Percakapan
                </span>
            </div>

            @if ($conversations->isEmpty())
                <div class="p-12 text-center text-xs text-emerald-900/60">
                    <span class="text-3xl block mb-2">📋</span>
                    Belum ada riwayat percakapan yang cocok dengan filter pemantauan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#f5fbef] border-b border-emerald-950/10 text-emerald-900/70 uppercase text-[10px] font-bold tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Waktu</th>
                                <th class="px-4 py-3">Wali Murid</th>
                                <th class="px-4 py-3">Siswa & Kelas</th>
                                <th class="px-4 py-3">Pertanyaan Terakhir</th>
                                <th class="px-4 py-3">Jawaban AI</th>
                                <th class="px-4 py-3">Sumber Data</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-emerald-950/5">
                            @foreach ($conversations as $conv)
                                @php
                                    $lastMsg = $conv->messages->first();
                                    $studentClass = $conv->student?->currentEnrollment($conv->semester)?->schoolClass;
                                @endphp
                                <tr class="hover:bg-emerald-50/50 transition">
                                    <td class="px-4 py-3 whitespace-nowrap text-emerald-900/70 font-mono text-[11px]">
                                        {{ $conv->updated_at->translatedFormat('d M Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-emerald-950 whitespace-nowrap">
                                        {{ $conv->user?->name ?? 'Wali Murid' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <strong class="block text-emerald-950">{{ $conv->student?->name ?? '-' }}</strong>
                                        <span class="text-[11px] text-emerald-900/60">
                                            {{ $studentClass?->display_name ?? 'Kelas' }} • {{ $conv->semester?->name ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 max-w-xs truncate text-emerald-950 font-medium" title="{{ $lastMsg?->message }}">
                                        {{ $lastMsg?->message ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 max-w-xs truncate text-emerald-900/80" title="{{ $lastMsg?->answer }}">
                                        {{ $lastMsg?->answer ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex rounded-md bg-[#f5fbef] border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                            {{ $lastMsg?->source_period ?? $conv->semester?->name ?? 'Rapor Resmi' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($lastMsg?->error_code === 'provider_error')
                                            <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-800">
                                                Error Provider
                                            </span>
                                        @elseif ($lastMsg?->error_code === 'unpublished' || $lastMsg?->error_code === 'no_data')
                                            <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                                Belum Ada Rapor
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                                Berhasil
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.asisten-ai.show', $conv->id) }}"
                                               class="rounded-xl border border-emerald-950/15 bg-white px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-50 transition shadow-2xs">
                                                Detail
                                            </a>
                                            <form method="POST" action="{{ route('admin.asisten-ai.destroy', $conv->id) }}"
                                                  onsubmit="return confirm('Hapus log percakapan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-xl border border-rose-200 bg-white px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-50 transition shadow-2xs">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-4 border-t border-emerald-950/10">
                    {{ $conversations->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
