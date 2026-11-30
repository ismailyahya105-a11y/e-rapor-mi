@extends('layouts.dashboard', ['isAdmin' => false])

@section('title', 'Asisten RAPORTKU — AI Chatbot')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <!-- Header Banner -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 p-6 sm:p-7 text-white shadow-xl shadow-emerald-950/15">
            <div class="absolute -right-8 -top-8 size-48 rounded-full bg-amber-400/10 blur-2xl"></div>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-300">
                        <span>🤖</span> Asisten RAPORTKU
                    </span>
                    <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl text-white">
                        Tanya Perkembangan Anak
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-emerald-100/80 max-w-2xl leading-relaxed">
                        Jawaban otomatis cerdas berdasarkan data resmi rapor yang tersimpan di RAPORTKU: nilai akademik, kehadiran, sikap, kegiatan, ekstrakurikuler, prestasi, dan catatan wali kelas.
                    </p>
                </div>
                <div class="shrink-0 flex items-center gap-2 rounded-2xl bg-white/10 px-4 py-2.5 backdrop-blur border border-white/10 text-xs">
                    <span class="text-amber-300 text-base">✦</span>
                    <div>
                        <strong class="block text-white font-semibold">Rapor Terbit Resmi</strong>
                        <span class="text-emerald-200/70 text-[11px]">Hanya data ananda terdaftar</span>
                    </div>
                </div>
            </div>
        </div>

        @if (! $isAiEnabled)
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

        @if ($students->isEmpty())
            <div class="rounded-3xl border border-dashed border-emerald-950/20 bg-white p-12 text-center">
                <span class="text-4xl">👨‍👩‍👧</span>
                <h3 class="mt-3 text-lg font-bold text-emerald-950">Belum Ada Siswa Terhubung</h3>
                <p class="mt-1 text-sm text-emerald-900/60 max-w-md mx-auto">
                    Akun wali Anda belum ditautkan dengan data siswa manapun di madrasah. Silakan hubungi pihak tata usaha / admin.
                </p>
            </div>
        @else
            <!-- Pilihan Siswa dan Semester Filter Bar -->
            <div class="rounded-3xl border border-emerald-950/10 bg-white p-4 sm:p-5 shadow-sm space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <!-- Selector Anak -->
                    <div class="space-y-1.5 flex-1">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900/60">
                            Pilih Anak:
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($students as $student)
                                <a href="{{ route('wali.chatbot.index', ['student_id' => $student->id, 'semester_id' => $selectedSemester?->id]) }}"
                                   class="inline-flex items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-bold transition shrink-0 {{ $selectedStudent && $selectedStudent->id === $student->id ? 'bg-emerald-800 text-white shadow-sm ring-2 ring-amber-300' : 'bg-[#f5fbef] border border-emerald-950/10 text-emerald-950 hover:bg-emerald-100/60' }}">
                                    <span class="grid size-6 place-items-center rounded-lg bg-amber-200 text-emerald-950 text-[11px] font-black">
                                        {{ strtoupper(mb_substr($student->name, 0, 1)) }}
                                    </span>
                                    <span>{{ $student->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Selector Semester -->
                    <div class="space-y-1.5 shrink-0 min-w-[200px]">
                        <label for="semesterSelect" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900/60">
                            Pilih Semester / Periode:
                        </label>
                        <select id="semesterSelect"
                                onchange="location.href='{{ route('wali.chatbot.index', ['student_id' => $selectedStudent?->id]) }}&semester_id=' + this.value"
                                class="w-full rounded-2xl border border-emerald-950/15 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-950 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20">
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" {{ $selectedSemester && $selectedSemester->id === $sem->id ? 'selected' : '' }}>
                                    {{ $sem->name }} ({{ $sem->academicYear?->name }}) {{ $sem->is_active ? '• Aktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Status Siswa & Rapor Terpilih -->
                @if ($selectedStudent)
                    @php
                        $targetPub = $selectedStudent->reportPublications->firstWhere('semester_id', $selectedSemester?->id) ?? $selectedStudent->reportPublications->first();
                        $enrollment = $selectedStudent->currentEnrollment($selectedSemester);
                        $schoolClass = $enrollment?->schoolClass;
                    @endphp
                    <div class="rounded-2xl border border-emerald-100 bg-[#f5fbef] p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3">
                            <span class="grid size-9 place-items-center rounded-xl bg-amber-200 text-sm font-black text-emerald-950 shadow-xs">
                                {{ strtoupper(mb_substr($selectedStudent->name, 0, 1)) }}
                            </span>
                            <div>
                                <span class="font-bold text-emerald-950">{{ $selectedStudent->name }}</span>
                                <span class="text-emerald-900/60 block sm:inline sm:ml-1">
                                    (NIS: <span class="font-mono">{{ $selectedStudent->nis }}</span> • Kelas: <strong>{{ $schoolClass?->display_name ?? 'Kelas Siswa' }}</strong>)
                                </span>
                            </div>
                        </div>

                        <div>
                            @if ($targetPub)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 font-bold text-emerald-800">
                                    <span class="size-2 rounded-full bg-emerald-600"></span>
                                    Rapor Terbit: {{ $targetPub->published_at?->translatedFormat('d M Y') ?? 'Tersedia' }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-800">
                                    <span class="size-2 rounded-full bg-amber-500"></span>
                                    Rapor periode ini belum diterbitkan
                                </span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- Main Chat Card -->
            <div class="rounded-3xl border border-emerald-950/10 bg-white shadow-sm flex flex-col overflow-hidden">
                <!-- Chat Transcript Area -->
                <div id="chatMessages" class="min-h-[380px] max-h-[540px] overflow-y-auto p-4 sm:p-6 space-y-4 bg-[#f8fdf6]/70">
                    <!-- Pesan Sambutan Bot -->
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-800 text-base font-bold text-white shadow-sm">
                            🤖
                        </span>
                        <div class="max-w-[85%] sm:max-w-[80%] rounded-2xl rounded-tl-sm bg-white p-4 shadow-sm border border-emerald-950/5 text-sm text-emerald-950 space-y-2">
                            <p class="font-medium leading-relaxed">
                                Assalamu’alaikum, Ayah/Bunda! Saya adalah <strong>Asisten RAPORTKU</strong>.
                            </p>
                            <p class="text-emerald-900/80 leading-relaxed text-xs sm:text-sm">
                                Saya siap membantu menjelaskan hasil belajar dan perkembangan ananda <strong>{{ $selectedStudent?->name ?? 'putra-putri Anda' }}</strong> pada <strong>{{ $selectedSemester?->name ?? 'semester ini' }}</strong> secara otomatis berdasarkan data rapor resmi yang tersimpan.
                            </p>
                            <p class="text-xs text-emerald-800/70 font-medium">
                                Silakan gunakan tombol pertanyaan cepat di bawah atau tuliskan pertanyaan Ayah/Bunda.
                            </p>
                        </div>
                    </div>

                    <!-- Riwayat Percakapan Sebelumnya dari Database -->
                    @if ($chatHistory->isNotEmpty())
                        <div class="relative my-4 text-center">
                            <span class="inline-block bg-[#f8fdf6] px-3 text-[10px] font-bold uppercase tracking-wider text-emerald-800/50">
                                Riwayat Percakapan Sebelumnya
                            </span>
                        </div>

                        @foreach ($chatHistory as $msg)
                            <!-- Pesan Pengguna -->
                            <div class="flex items-start justify-end gap-2">
                                <div class="max-w-[85%] sm:max-w-[80%] rounded-2xl rounded-tr-sm bg-emerald-800 p-4 text-sm text-white shadow-sm">
                                    <p class="leading-relaxed whitespace-pre-wrap">{{ $msg->message }}</p>
                                </div>
                                <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-amber-200 text-xs font-black text-emerald-950 shadow-sm">
                                    👤
                                </span>
                            </div>

                            <!-- Jawaban AI -->
                            @if ($msg->answer)
                                <div class="flex items-start gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-800 text-base font-bold text-white shadow-sm">
                                        🤖
                                    </span>
                                    <div class="max-w-[85%] sm:max-w-[80%] rounded-2xl rounded-tl-sm bg-white p-4 shadow-sm border border-emerald-950/5 text-sm text-emerald-950 space-y-2">
                                        @if ($msg->source_period)
                                            <span class="inline-flex items-center gap-1 rounded-md bg-emerald-100/80 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                                📅 {{ $msg->source_period }}
                                            </span>
                                        @endif
                                        <div class="leading-relaxed mt-1 text-emerald-950">{!! nl2br(e($msg->answer)) !!}</div>
                                        <p class="mt-3 text-[11px] text-emerald-900/60 italic border-t border-emerald-900/5 pt-2">
                                            ✦ Jawaban AI berdasarkan data RAPORTKU dan dapat dikonsultasikan dengan wali kelas.
                                        </p>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </div>

                <!-- Pertanyaan Cepat Chips -->
                <div class="border-t border-emerald-950/5 bg-[#fbfdfa] px-4 py-3 sm:px-6">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-900/50 mb-2">
                        Pertanyaan Cepat:
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Bagaimana perkembangan akademik anak saya?">
                            📊 Perkembangan akademik
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Bagaimana hasil belajar anak saya selama semester ini?">
                            📑 Hasil belajar semester ini
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Mata pelajaran apa yang paling baik?">
                            ⭐ Mata pelajaran terbaik
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Mata pelajaran apa yang perlu dikembangkan?">
                            📈 Perlu dikembangkan
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Bagaimana tingkat kehadiran anak saya?">
                            📅 Tingkat kehadiran
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Bagaimana sikap dan perilaku anak saya?">
                            🌱 Sikap & perilaku
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Anak saya aktif dalam kegiatan apa?">
                            💡 Kegiatan siswa
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Apa ekstrakurikuler yang diikuti anak saya?">
                            ⛺ Ekstrakurikuler
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Apa prestasi anak saya?">
                            🏆 Prestasi anak
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Apa catatan wali kelas untuk anak saya?">
                            ✍️ Catatan wali kelas
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Apa yang perlu dilakukan orang tua untuk membantu perkembangan anak?">
                            🤝 Saran orang tua
                        </button>
                        <button type="button" class="quick-question-btn rounded-xl border border-emerald-900/10 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100/70 transition shadow-xs"
                                data-question="Bagaimana perubahan hasil belajar anak dibanding semester sebelumnya?">
                            🔄 Perbandingan semester
                        </button>
                    </div>
                </div>

                <!-- Error Alert Box (Hidden by default) -->
                <div id="chatError" class="hidden mx-4 my-2 sm:mx-6 rounded-2xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-900 flex items-start justify-between gap-2">
                    <span id="chatErrorMessage">Terjadi kesalahan pada sistem.</span>
                    <button type="button" id="closeErrorBtn" class="text-rose-700 font-bold hover:text-rose-950">✕</button>
                </div>

                <!-- Input Form -->
                <form id="chatForm" class="border-t border-emerald-950/10 bg-white p-3 sm:p-4">
                    @csrf
                    <input type="hidden" id="studentId" value="{{ $selectedStudent?->id }}">
                    <input type="hidden" id="semesterId" value="{{ $selectedSemester?->id }}">
                    <div class="flex items-center gap-2">
                        <input type="text"
                               id="chatInput"
                               placeholder="Ketik pertanyaan mengenai hasil belajar ananda... (Tekan Enter)"
                               class="flex-1 rounded-2xl border border-emerald-950/15 bg-white px-4 py-3 text-sm text-emerald-950 placeholder:text-emerald-900/40 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20"
                               autocomplete="off"
                               maxlength="1000"
                               required>
                        <button type="submit"
                                id="sendBtn"
                                class="inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-800 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-900 focus:outline-hidden focus:ring-2 focus:ring-emerald-700/30 disabled:opacity-50 disabled:cursor-not-allowed shrink-0">
                            <span id="sendBtnText">Kirim</span>
                            <span id="sendBtnSpinner" class="hidden size-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            <span class="text-amber-300">➜</span>
                        </button>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-[11px] text-emerald-900/50 px-1">
                        <span>Jawaban didasarkan pada data rapor resmi RAPORTKU.</span>
                        <span>Maksimal 1.000 karakter</span>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <!-- Client-side Chat Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chatMessages = document.getElementById('chatMessages');
            const chatForm = document.getElementById('chatForm');
            const chatInput = document.getElementById('chatInput');
            const sendBtn = document.getElementById('sendBtn');
            const sendBtnText = document.getElementById('sendBtnText');
            const sendBtnSpinner = document.getElementById('sendBtnSpinner');
            const chatError = document.getElementById('chatError');
            const chatErrorMessage = document.getElementById('chatErrorMessage');
            const closeErrorBtn = document.getElementById('closeErrorBtn');
            const studentId = document.getElementById('studentId')?.value;
            const semesterId = document.getElementById('semesterId')?.value;
            const quickQuestionBtns = document.querySelectorAll('.quick-question-btn');

            function scrollToBottom() {
                if (chatMessages) {
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }
            }

            // Scroll to bottom on initial load
            scrollToBottom();

            function showError(message) {
                if (chatError && chatErrorMessage) {
                    chatErrorMessage.textContent = message;
                    chatError.classList.remove('hidden');
                }
            }

            function hideError() {
                if (chatError) {
                    chatError.classList.add('hidden');
                }
            }

            if (closeErrorBtn) {
                closeErrorBtn.addEventListener('click', hideError);
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function appendUserMessage(text) {
                const msgHtml = `
                    <div class="flex items-start justify-end gap-2">
                        <div class="max-w-[85%] sm:max-w-[80%] rounded-2xl rounded-tr-sm bg-emerald-800 p-4 text-sm text-white shadow-sm">
                            <p class="leading-relaxed whitespace-pre-wrap">${escapeHtml(text)}</p>
                        </div>
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-amber-200 text-xs font-black text-emerald-950 shadow-sm">
                            👤
                        </span>
                    </div>
                `;
                chatMessages.insertAdjacentHTML('beforeend', msgHtml);
                scrollToBottom();
            }

            function appendLoadingIndicator() {
                const loadingId = 'loading-' + Date.now();
                const loadingHtml = `
                    <div id="${loadingId}" class="flex items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-800 text-base font-bold text-white shadow-sm">
                            🤖
                        </span>
                        <div class="rounded-2xl rounded-tl-sm bg-white p-4 shadow-sm border border-emerald-950/5 text-xs text-emerald-800/80 flex items-center gap-2">
                            <span class="size-2 rounded-full bg-emerald-600 animate-bounce"></span>
                            <span class="size-2 rounded-full bg-emerald-600 animate-bounce" style="animation-delay: 0.15s"></span>
                            <span class="size-2 rounded-full bg-emerald-600 animate-bounce" style="animation-delay: 0.3s"></span>
                            <span class="ml-1 font-semibold">Sedang menganalisis data rapor…</span>
                        </div>
                    </div>
                `;
                chatMessages.insertAdjacentHTML('beforeend', loadingHtml);
                scrollToBottom();
                return loadingId;
            }

            function appendBotResponse(answer, period, disclaimer, isError = false) {
                const borderClass = isError ? 'border-amber-300 bg-amber-50/50' : 'border-emerald-950/5 bg-white';
                const formattedAnswer = escapeHtml(answer).replace(/\n/g, '<br>');
                const periodPill = period ? `<span class="inline-flex items-center gap-1 rounded-md bg-emerald-100/80 px-2 py-0.5 text-[10px] font-bold text-emerald-800">📅 ${escapeHtml(period)}</span>` : '';
                const disclaimerText = disclaimer ? `<p class="mt-3 text-[11px] text-emerald-900/60 italic border-t border-emerald-900/5 pt-2">✦ ${escapeHtml(disclaimer)}</p>` : '';

                const botHtml = `
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-800 text-base font-bold text-white shadow-sm">
                            🤖
                        </span>
                        <div class="max-w-[85%] sm:max-w-[80%] rounded-2xl rounded-tl-sm ${borderClass} p-4 shadow-sm text-sm text-emerald-950 space-y-2">
                            ${periodPill}
                            <div class="leading-relaxed mt-1 text-emerald-950">${formattedAnswer}</div>
                            ${disclaimerText}
                        </div>
                    </div>
                `;
                chatMessages.insertAdjacentHTML('beforeend', botHtml);
                scrollToBottom();
            }

            async function sendMessage(text) {
                const trimmed = text.trim();
                if (!trimmed) return;

                hideError();
                appendUserMessage(trimmed);
                chatInput.value = '';

                // UI Loading state
                sendBtn.disabled = true;
                chatInput.disabled = true;
                sendBtnText.classList.add('hidden');
                sendBtnSpinner.classList.remove('hidden');

                const loadingId = appendLoadingIndicator();

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const payload = {
                        message: trimmed,
                    };
                    if (studentId) {
                        payload.student_id = parseInt(studentId, 10);
                    }
                    if (semesterId) {
                        payload.semester_id = parseInt(semesterId, 10);
                    }

                    const response = await fetch("{{ route('wali.chatbot.message') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken || '',
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await response.json();
                    const loadingEl = document.getElementById(loadingId);
                    if (loadingEl) loadingEl.remove();

                    const displayPeriod = data.period || data.semester || '';
                    if (response.ok && data.success) {
                        appendBotResponse(data.answer, displayPeriod, data.disclaimer, false);
                    } else {
                        const errMsg = data.answer || data.message || 'Layanan AI sedang tidak tersedia. Silakan coba lagi atau hubungi wali kelas.';
                        appendBotResponse(errMsg, displayPeriod, data.disclaimer, true);
                    }
                } catch (err) {
                    const loadingEl = document.getElementById(loadingId);
                    if (loadingEl) loadingEl.remove();

                    showError('Gagal terhubung ke server.');
                    appendBotResponse('Layanan AI sedang tidak tersedia. Silakan coba lagi atau hubungi wali kelas.', '', '', true);
                } finally {
                    sendBtn.disabled = false;
                    chatInput.disabled = false;
                    sendBtnText.classList.remove('hidden');
                    sendBtnSpinner.classList.add('hidden');
                    chatInput.focus();
                }
            }

            if (chatForm) {
                chatForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    sendMessage(chatInput.value);
                });
            }

            quickQuestionBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    const q = this.getAttribute('data-question');
                    if (q) {
                        sendMessage(q);
                    }
                });
            });
        });
    </script>
@endsection
