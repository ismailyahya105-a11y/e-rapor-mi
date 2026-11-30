@extends('layouts.dashboard', ['isAdmin' => true])

@section('title', 'Detail Percakapan AI — RAPORTKU')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <!-- Top bar navigation -->
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.asisten-ai.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-800 hover:text-emerald-950 transition">
                <span>←</span> Kembali ke Pemantauan AI
            </a>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('admin.asisten-ai.destroy', $conversation->id) }}"
                      onsubmit="return confirm('Hapus seluruh riwayat percakapan ini secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50 transition shadow-2xs">
                        Hapus Log Percakapan
                    </button>
                </form>
            </div>
        </div>

        <!-- Meta Card Percakapan -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/10 pb-4">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-900/60 block">Sesi Percakapan #{{ $conversation->id }}</span>
                    <h2 class="text-lg font-bold text-emerald-950">
                        Wali: {{ $conversation->user?->name ?? 'Pengguna' }} • Siswa: {{ $conversation->student?->name ?? '-' }}
                    </h2>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="rounded-full bg-emerald-100 px-3 py-1 font-bold text-emerald-800">
                        {{ $conversation->messages->count() }} Pertanyaan
                    </span>
                    <span class="rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-900">
                        {{ $conversation->provider }} ({{ $conversation->model }})
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div>
                    <span class="text-emerald-900/60 block text-[10px] uppercase font-bold">Email Wali</span>
                    <span class="font-medium text-emerald-950 truncate block">{{ $conversation->user?->email ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-emerald-900/60 block text-[10px] uppercase font-bold">NIS Siswa</span>
                    <span class="font-medium font-mono text-emerald-950">{{ $conversation->student?->nis ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-emerald-900/60 block text-[10px] uppercase font-bold">Semester Terpilih</span>
                    <span class="font-medium text-emerald-950">{{ $conversation->semester?->name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-emerald-900/60 block text-[10px] uppercase font-bold">Waktu Percakapan</span>
                    <span class="font-medium text-emerald-950">{{ $conversation->created_at->translatedFormat('d M Y H:i') }}</span>
                </div>
            </div>
        </div>

        <!-- Dialog Messages Feed -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white p-6 shadow-sm space-y-5">
            <h3 class="text-sm font-bold text-emerald-950 border-b border-emerald-950/5 pb-2">
                Dialog Percakapan Lengkap
            </h3>

            <div class="space-y-4">
                @forelse ($conversation->messages as $msg)
                    <!-- Pertanyaan Wali -->
                    <div class="flex items-start justify-end gap-2">
                        <div class="max-w-[85%] rounded-2xl rounded-tr-sm bg-emerald-800 p-4 text-xs sm:text-sm text-white shadow-xs space-y-1">
                            <span class="text-[10px] font-bold text-emerald-200 block">
                                Wali Murid • {{ $msg->created_at->translatedFormat('H:i:s') }}
                            </span>
                            <p class="leading-relaxed whitespace-pre-wrap">{{ $msg->message }}</p>
                        </div>
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-amber-200 text-xs font-black text-emerald-950 shadow-xs">
                            👤
                        </span>
                    </div>

                    <!-- Respon AI -->
                    <div class="flex items-start gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-emerald-800 text-xs font-bold text-white shadow-xs">
                            🤖
                        </span>
                        <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-[#f8fdf6] p-4 shadow-xs border border-emerald-950/5 text-xs sm:text-sm text-emerald-950 space-y-2">
                            <div class="flex flex-wrap items-center gap-2 text-[10px] text-emerald-900/60 border-b border-emerald-950/5 pb-1.5">
                                <span class="font-bold text-emerald-800">Asisten RAPORTKU</span>
                                @if ($msg->source_period)
                                    <span>• Periode: <strong>{{ $msg->source_period }}</strong></span>
                                @endif
                                @if ($msg->response_time_ms)
                                    <span>• Durasi: <strong>{{ $msg->response_time_ms }} ms</strong></span>
                                @endif
                                @if ($msg->error_code)
                                    <span class="text-rose-700 font-bold">• Error: {{ $msg->error_code }}</span>
                                @endif
                            </div>

                            <div class="leading-relaxed text-emerald-950">{!! nl2br(e($msg->answer)) !!}</div>

                            @if ($msg->context_summary)
                                <div class="mt-2 rounded-xl bg-white border border-emerald-100 p-2 text-[11px] text-emerald-900/70">
                                    <strong class="block text-[10px] uppercase font-bold text-emerald-800/80">Konteks Sumber Data:</strong>
                                    {{ $msg->context_summary }}
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-emerald-900/50 italic text-center py-4">Belum ada pesan dalam percakapan ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Form Catatan Internal Admin -->
        <div class="rounded-3xl border border-emerald-950/10 bg-white p-6 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-emerald-950">Catatan Internal Administrator</h3>
                    <p class="text-xs text-emerald-900/60">Catatan ini hanya dapat dilihat oleh admin dan tidak mengubah respon AI asli.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.asisten-ai.note', $conversation->id) }}" class="space-y-3">
                @csrf
                <textarea name="notes"
                          rows="3"
                          placeholder="Tambahkan catatan tindak lanjut atau telaah untuk percakapan ini..."
                          class="w-full rounded-2xl border border-emerald-950/15 bg-white p-3 text-xs text-emerald-950 focus:border-emerald-600 focus:outline-hidden focus:ring-2 focus:ring-emerald-600/20">{{ old('notes', $conversation->notes) }}</textarea>
                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-2xl bg-emerald-800 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-emerald-900 transition">
                        Simpan Catatan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
