<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="student_field_nis" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
            Nomor Induk Siswa (NIS) <span class="text-rose-500">*</span>
        </label>
        <input type="text"
               id="student_field_nis"
               name="nis"
               value="{{ old('nis') }}"
               placeholder="Contoh: 010123"
               class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('nis') border-rose-400 bg-rose-50/30 @enderror"
               required>
        <span class="text-[11px] text-emerald-900/50 mt-1 block">Disimpan sebagai teks agar angka 0 di awal tetap utuh.</span>
        @error('nis')
            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="student_field_nisn" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
            NISN (Nomor Induk Siswa Nasional) <span class="text-xs font-normal text-emerald-900/40">(Opsional)</span>
        </label>
        <input type="text"
               id="student_field_nisn"
               name="nisn"
               value="{{ old('nisn') }}"
               placeholder="Contoh: 0081234567"
               class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('nisn') border-rose-400 bg-rose-50/30 @enderror">
        <span class="text-[11px] text-emerald-900/50 mt-1 block">Wajib unik jika diisi.</span>
        @error('nisn')
            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
        @enderror
    </div>
</div>

<div>
    <label for="student_field_name" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
        Nama Lengkap Siswa <span class="text-rose-500">*</span>
    </label>
    <input type="text"
           id="student_field_name"
           name="name"
           value="{{ old('name') }}"
           placeholder="Contoh: Ahmad Faiz Al-Faruq"
           class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('name') border-rose-400 bg-rose-50/30 @enderror"
           required>
    @error('name')
        <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
    @enderror
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="student_field_gender" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
            Jenis Kelamin <span class="text-rose-500">*</span>
        </label>
        <select id="student_field_gender"
                name="gender"
                class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('gender') border-rose-400 bg-rose-50/30 @enderror"
                required>
            <option value="">-- Pilih Jenis Kelamin --</option>
            <option value="Laki-laki" {{ old('gender') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
            <option value="Perempuan" {{ old('gender') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
        </select>
        @error('gender')
            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="student_field_status" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
            Status Siswa <span class="text-rose-500">*</span>
        </label>
        <select id="student_field_status"
                name="status"
                class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('status') border-rose-400 bg-rose-50/30 @enderror"
                required>
            <option value="aktif" {{ old('status', 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="lulus" {{ old('status') === 'lulus' ? 'selected' : '' }}>Lulus</option>
            <option value="mutasi" {{ old('status') === 'mutasi' ? 'selected' : '' }}>Mutasi</option>
            <option value="nonaktif" {{ old('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
        </select>
        @error('status')
            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="student_field_birth_place" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
            Tempat Lahir
        </label>
        <input type="text"
               id="student_field_birth_place"
               name="birth_place"
               value="{{ old('birth_place') }}"
               placeholder="Contoh: Jakarta"
               class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('birth_place') border-rose-400 bg-rose-50/30 @enderror">
        @error('birth_place')
            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="student_field_birth_date" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
            Tanggal Lahir
        </label>
        <input type="date"
               id="student_field_birth_date"
               name="birth_date"
               value="{{ old('birth_date') }}"
               class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('birth_date') border-rose-400 bg-rose-50/30 @enderror">
        @error('birth_date')
            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
        @enderror
    </div>
</div>

<div>
    <label for="student_field_address" class="block text-xs font-bold uppercase tracking-wider text-emerald-900/70">
        Alamat Tempat Tinggal
    </label>
    <textarea id="student_field_address"
              name="address"
              rows="3"
              placeholder="Alamat lengkap siswa..."
              class="mt-1.5 w-full rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 @error('address') border-rose-400 bg-rose-50/30 @enderror">{{ old('address') }}</textarea>
    @error('address')
        <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
    @enderror
</div>
