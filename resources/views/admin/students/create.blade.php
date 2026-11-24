@extends('layouts.dashboard', ['isAdmin' => true])

@section('title', 'Tambah Siswa Baru')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                    ← Kembali ke Daftar Siswa
                </a>
                <h1 class="text-2xl font-black tracking-tight text-emerald-950 sm:text-3xl mt-1">Tambah Data Siswa Baru</h1>
                <p class="text-sm text-emerald-900/60 mt-0.5">Simpan identitas lengkap siswa madrasah ke basis data.</p>
            </div>
        </div>

        <div class="rounded-3xl border border-emerald-950/10 bg-white p-8 shadow-sm">
            <form method="POST" action="{{ route('admin.students.store') }}" class="space-y-6">
                @csrf

                @include('admin.students._form_fields')

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-emerald-100">
                    <a href="{{ route('admin.students.index') }}" class="rounded-xl border border-emerald-200 px-5 py-2.5 text-sm font-semibold text-emerald-900 hover:bg-emerald-50">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-emerald-800 px-6 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-950/15 hover:bg-emerald-900 transition">
                        Simpan Data Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
