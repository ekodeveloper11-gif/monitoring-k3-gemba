@php
    $isEdit = $report->exists;
    $usingPpeInitial = old('using_ppe', $report->using_ppe ?? true);
    $usingPpeString = ($usingPpeInitial === true || $usingPpeInitial === 1 || $usingPpeInitial === '1') ? '1' : '0';
    $selectedClassification = old('accident_classification', $report->accident_classification ?? 'workplace_incident');
    $selectedCategory = old('accident_category', $report->accident_category ?? 'nearmiss');
    $selectedGender = old('victim_gender', $report->victim_gender ?? 'laki_laki');
    $existingPhotosList = collect($report->all_photo_paths)->map(fn (string $p) => [
        'path' => $p,
        'url' => \Illuminate\Support\Facades\Storage::disk('public')->url($p),
    ])->values()->all();
@endphp

<div x-data="accidentReportForm({
        usingPpe: '{{ $usingPpeString }}',
        existingPhotos: @js($existingPhotosList)
    })"
    class="space-y-6">

    <!-- Header Info & Relasi Kejadian Kalender K3 -->
    <div class="card-k3 p-5">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="report_number" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Nomor Laporan (Auto-generate jika kosong)
                </label>
                <input id="report_number"
                       name="report_number"
                       type="text"
                       value="{{ old('report_number', $report->report_number) }}"
                       placeholder="LKK/BM/2026/12/001"
                       class="form-input-k3 mt-1 font-mono">
            </div>

            <div>
                <label for="safety_incident_id" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Hubungkan ke Kejadian Kalender K3 (Opsional)
                </label>
                <select id="safety_incident_id" name="safety_incident_id" class="form-input-k3 mt-1">
                    <option value="">-- Tidak dihubungkan / Laporan mandiri --</option>
                    @foreach($recentIncidents as $inc)
                        <option value="{{ $inc->id }}" @selected(old('safety_incident_id', $report->safety_incident_id) == $inc->id)>
                            #{{ $inc->id }} • {{ $inc->safetyRecord?->department?->code }} • {{ $inc->safetyRecord?->record_date?->format('d/m/Y') }}
                            {{ $inc->k3_category_label ? '(' . $inc->k3_category_label . ')' : '' }}
                            — {{ \Illuminate\Support\Str::limit($inc->notes, 45) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- A. KLASIFIKASI KECELAKAAN KERJA -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            A. Klasifikasi Kecelakaan Kerja <span class="text-red-500">*</span>
        </h2>
        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach($classifications as $code => $label)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-beva-400 dark:border-slate-700 dark:bg-slate-800/50 dark:hover:border-beva-500">
                    <input type="radio"
                           name="accident_classification"
                           value="{{ $code }}"
                           @checked($selectedClassification === $code)
                           required
                           class="mt-0.5 text-beva-600 focus:ring-beva-500 dark:border-slate-600 dark:bg-slate-800">
                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <!-- B. KATEGORI KECELAKAAN KERJA -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            B. Kategori Kecelakaan Kerja <span class="text-red-500">*</span>
        </h2>
        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pilih tingkat keparahan kecelakaan sesuai standar BM-F-WM-12 R02.</p>

        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($categories as $code => $meta)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-red-400 dark:border-slate-700 dark:bg-slate-800/50 dark:hover:border-red-500">
                    <input type="radio"
                           name="accident_category"
                           value="{{ $code }}"
                           @checked($selectedCategory === $code)
                           required
                           class="mt-0.5 text-red-600 focus:ring-red-500 dark:border-slate-600 dark:bg-slate-800">
                    <div>
                        <div class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $meta['label'] }}</div>
                        <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $meta['description'] }}</div>
                    </div>
                </label>
            @endforeach
        </div>
    </div>

    <!-- C. KETERANGAN TENAGA KERJA PENDERITA -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            C. Keterangan Tenaga Kerja Penderita
        </h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-1">
                <label for="victim_name" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Nama Lengkap <span class="text-red-500">*</span>
                </label>
                <input id="victim_name" name="victim_name" type="text" required
                       value="{{ old('victim_name', $report->victim_name) }}"
                       placeholder="Nama pekerja penderita"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="victim_birth_date" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Tanggal Lahir
                </label>
                <input id="victim_birth_date" name="victim_birth_date" type="date"
                       value="{{ old('victim_birth_date', $report->victim_birth_date?->format('Y-m-d')) }}"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Jenis Kelamin <span class="text-red-500">*</span>
                </label>
                <div class="mt-2 flex items-center gap-5">
                    @foreach($genders as $gCode => $gLabel)
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            <input type="radio" name="victim_gender" value="{{ $gCode }}"
                                   @checked($selectedGender === $gCode) required
                                   class="text-beva-600 focus:ring-beva-500 dark:border-slate-600 dark:bg-slate-800">
                            <span>{{ $gLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="department_id" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Departemen <span class="text-red-500">*</span>
                </label>
                <select id="department_id" name="department_id" required class="form-input-k3 mt-1">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id', $report->department_id) == $dept->id)>
                            {{ $dept->code }} — {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="victim_position" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Jabatan <span class="text-red-500">*</span>
                </label>
                <input id="victim_position" name="victim_position" type="text" required
                       value="{{ old('victim_position', $report->victim_position) }}"
                       placeholder="Contoh: Operator Produksi / Helper Gudang"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="employment_status" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Status Kepegawaian
                </label>
                <select id="employment_status" name="employment_status" class="form-input-k3 mt-1">
                    <option value="">-- Pilih Status Kepegawaian --</option>
                    @foreach($employmentStatuses as $eCode => $eLabel)
                        <option value="{{ $eCode }}" @selected(old('employment_status', $report->employment_status) === $eCode)>{{ $eLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- D. TEMPAT DAN WAKTU TERJADINYA KECELAKAAN -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            D. Tempat dan Waktu Terjadinya Kecelakaan
        </h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="area_location" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Tempat / Area Kejadian <span class="text-red-500">*</span>
                </label>
                <input id="area_location" name="area_location" type="text" required
                       value="{{ old('area_location', $report->area_location) }}"
                       placeholder="Contoh: Line 2 Mesin TRT / Gudang Bahan Baku"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="incident_date" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Tanggal Kejadian <span class="text-red-500">*</span>
                </label>
                <input id="incident_date" name="incident_date" type="date" required
                       value="{{ old('incident_date', $report->incident_date?->format('Y-m-d')) }}"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="incident_time" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Jam Kejadian <span class="text-red-500">*</span>
                </label>
                <input id="incident_time" name="incident_time" type="time" required
                       value="{{ old('incident_time', $report->formatted_incident_time !== '-' ? $report->formatted_incident_time : '') }}"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="shift" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Shift Kerja
                </label>
                <select id="shift" name="shift" class="form-input-k3 mt-1">
                    <option value="">-- Pilih Shift --</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s }}" @selected(old('shift', $report->shift) === $s)>Shift {{ $s }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <label for="injured_body_part" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Bagian Tubuh yang Cidera
                </label>
                <input id="injured_body_part" name="injured_body_part" type="text"
                       value="{{ old('injured_body_part', $report->injured_body_part) }}"
                       placeholder="Contoh: Jari telunjuk tangan kanan / Kaki kiri / Tidak ada (jika Nearmiss / Property Damage)"
                       class="form-input-k3 mt-1">
            </div>

            <!-- Korban memakai APD (conditional Alasan Tidak Memakai APD) -->
            <div class="sm:col-span-2 lg:col-span-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="block text-xs font-bold uppercase text-slate-700 dark:text-slate-200">
                            Apakah Korban Memakai APD? <span class="text-red-500">*</span>
                        </span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Jika memilih "Tidak", wajib tuliskan alasan tidak memakai APD.</span>
                    </div>
                    <div class="flex items-center gap-5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-bold text-emerald-700 dark:text-emerald-400">
                            <input type="radio" name="using_ppe" value="1" x-model="usingPpe" class="text-emerald-600 focus:ring-emerald-500">
                            <span>Ya, Memakai APD</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-bold text-red-700 dark:text-red-400">
                            <input type="radio" name="using_ppe" value="0" x-model="usingPpe" class="text-red-600 focus:ring-red-500">
                            <span>Tidak Memakai APD</span>
                        </label>
                    </div>
                </div>

                <div x-show="usingPpe === '0'" x-cloak x-transition class="mt-3">
                    <label for="no_ppe_reason" class="block text-xs font-bold uppercase text-red-700 dark:text-red-400">
                        Alasan Tidak Memakai APD <span class="text-red-500">*</span>
                    </label>
                    <input id="no_ppe_reason"
                           name="no_ppe_reason"
                           type="text"
                           :required="usingPpe === '0'"
                           :disabled="usingPpe !== '0'"
                           value="{{ old('no_ppe_reason', $report->no_ppe_reason) }}"
                           placeholder="Jelaskan alasan korban tidak menggunakan APD..."
                           class="form-input-k3 mt-1 border-red-300 focus:border-red-500 focus:ring-red-500 dark:border-red-800">
                </div>
            </div>

            <!-- Waktu yang hilang -->
            <div>
                <label for="lost_time_value" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Waktu yang Hilang
                </label>
                <input id="lost_time_value" name="lost_time_value" type="number" step="0.5" min="0"
                       value="{{ old('lost_time_value', $report->lost_time_value !== null ? (float) $report->lost_time_value : '') }}"
                       placeholder="Contoh: 2"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="lost_time_unit" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Satuan Waktu Hilang
                </label>
                <select id="lost_time_unit" name="lost_time_unit" class="form-input-k3 mt-1">
                    <option value="">-- Pilih Satuan --</option>
                    @foreach($lostTimeUnits as $uCode => $uLabel)
                        <option value="{{ $uCode }}" @selected(old('lost_time_unit', $report->lost_time_unit) === $uCode)>{{ $uLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="damaged_property" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Property / Barang Rusak
                </label>
                <input id="damaged_property" name="damaged_property" type="text"
                       value="{{ old('damaged_property', $report->damaged_property) }}"
                       placeholder="Contoh: Bumper Forklift / Sensor Mesin"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="estimated_loss" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Estimasi Kerugian (Rp)
                </label>
                <input id="estimated_loss" name="estimated_loss" type="number" step="1000" min="0"
                       value="{{ old('estimated_loss', $report->estimated_loss !== null ? (int) $report->estimated_loss : '') }}"
                       placeholder="Contoh: 1500000"
                       class="form-input-k3 mt-1">
            </div>
        </div>
    </div>

    <!-- E. KRONOLOGI & PENYEBAB UTAMA -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            E. Kronologi &amp; Penyebab Utama <span class="text-red-500">*</span>
        </h2>
        <textarea id="chronology_and_root_cause"
                  name="chronology_and_root_cause"
                  rows="5"
                  required
                  placeholder="Uraikan kronologi terjadinya kecelakaan secara runtut (sebelum, saat, dan sesudah kejadian) serta analisa penyebab utamanya (unsafe action / unsafe condition)..."
                  class="form-input-k3 mt-3">{{ old('chronology_and_root_cause', $report->chronology_and_root_cause) }}</textarea>
    </div>

    <!-- F. TINDAKAN PERBAIKAN DAN PENCEGAHAN -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            F. Tindakan Perbaikan dan Pencegahan
        </h2>
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="corrective_action" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Tindakan Perbaikan (Corrective Action)
                </label>
                <textarea id="corrective_action"
                          name="corrective_action"
                          rows="4"
                          placeholder="Tindakan segera yang dilakukan untuk menangani korban / lokasi / kerusakan..."
                          class="form-input-k3 mt-1">{{ old('corrective_action', $report->corrective_action) }}</textarea>
            </div>
            <div>
                <label for="preventive_action" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                    Tindakan Pencegahan (Preventive Action)
                </label>
                <textarea id="preventive_action"
                          name="preventive_action"
                          rows="4"
                          placeholder="Langkah pencegahan agar kejadian serupa tidak terulang kembali (SOP, briefing, rekayasa teknik, APD)..."
                          class="form-input-k3 mt-1">{{ old('preventive_action', $report->preventive_action) }}</textarea>
            </div>
        </div>
    </div>

    <!-- G. SAKSI -->
    <div class="card-k3 p-5">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            G. Saksi
        </h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="witness_1" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Saksi 1</label>
                <input id="witness_1" name="witness_1" type="text" value="{{ old('witness_1', $report->witness_1) }}" placeholder="Nama saksi 1" class="form-input-k3 mt-1">
            </div>
            <div>
                <label for="witness_2" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Saksi 2</label>
                <input id="witness_2" name="witness_2" type="text" value="{{ old('witness_2', $report->witness_2) }}" placeholder="Nama saksi 2" class="form-input-k3 mt-1">
            </div>
            <div>
                <label for="witness_3" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Saksi 3</label>
                <input id="witness_3" name="witness_3" type="text" value="{{ old('witness_3', $report->witness_3) }}" placeholder="Nama saksi 3" class="form-input-k3 mt-1">
            </div>
        </div>
    </div>

    <!-- LAMPIRAN FOTO & PENGESAHAN -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Upload Multi-Foto -->
        <div class="card-k3 p-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                        Lampiran Foto Bukti / Sketsa Kejadian
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Bisa menambahkan lebih dari 1 foto (maks. 10 foto). Otomatis dikompresi agar cepat diunggah.</p>
                </div>
                <span class="rounded-full bg-beva-100 px-2.5 py-0.5 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200"
                      x-text="`${totalPhotosCount()} / 10 foto`"></span>
            </div>

            <!-- Marker agar server tahu existing_photos dikirim saat edit -->
            <input type="hidden" name="existing_photos[]" value="">
            <template x-for="item in existingPhotos" :key="item.path">
                <input type="hidden" name="existing_photos[]" :value="item.path">
            </template>

            <!-- Input file tersembunyi untuk form submit (multi-file) -->
            <input x-ref="fileInput" type="file" name="photos[]" accept="image/*" multiple class="hidden">
            <input x-ref="galleryPicker" type="file" accept="image/*" multiple class="hidden" @change="handleSelectedFiles($event)">
            <input x-ref="cameraPicker" type="file" accept="image/*" capture="environment" class="hidden" @change="handleSelectedFiles($event)">

            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                <button type="button"
                        :disabled="compressing || totalPhotosCount() >= 10"
                        @click="$refs.cameraPicker.click()"
                        class="flex items-center justify-center gap-2 rounded-xl border border-beva-300 bg-white px-3 py-2.5 text-xs font-bold text-beva-700 shadow-sm transition hover:bg-beva-50 disabled:opacity-50 dark:border-beva-700 dark:bg-slate-800 dark:text-beva-200 dark:hover:bg-slate-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    + Ambil Foto (Kamera HP)
                </button>
                <button type="button"
                        :disabled="compressing || totalPhotosCount() >= 10"
                        @click="$refs.galleryPicker.click()"
                        class="flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-100 disabled:opacity-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    + Pilih Foto dari Galeri / Laptop
                </button>
            </div>

            <div x-show="compressing" x-cloak class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                Mengompresi gambar otomatis (maks. 1200px, JPEG 80%)...
            </div>

            <div x-show="photoError" x-cloak class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300" x-text="photoError"></div>

            <!-- Galeri Pratinjau Multi-Foto -->
            <div x-show="totalPhotosCount() > 0" x-cloak class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <!-- Foto Existing (tersimpan di server) -->
                <template x-for="(item, idx) in existingPhotos" :key="'ex-' + item.path">
                    <div class="group relative overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <img :src="item.url"
                             alt="Foto Tersimpan"
                             @click="window.openK3Lightbox(item.url, `Foto Lampiran #${idx + 1}`)"
                             class="h-28 w-full cursor-zoom-in object-cover">
                        <button type="button"
                                @click="removeExistingPhoto(idx)"
                                title="Hapus foto ini"
                                class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-xs font-bold text-white shadow hover:bg-red-700">
                            &times;
                        </button>
                        <div class="truncate bg-slate-50 px-2 py-1 text-[10px] font-medium text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                            Tersimpan
                        </div>
                    </div>
                </template>

                <!-- Foto Baru (siap unggah) -->
                <template x-for="(item, idx) in newPhotos" :key="item.id">
                    <div class="group relative overflow-hidden rounded-xl border border-emerald-200 bg-white dark:border-emerald-800 dark:bg-slate-800">
                        <img :src="item.previewUrl"
                             alt="Foto Baru"
                             @click="window.openK3Lightbox(item.previewUrl, item.info)"
                             class="h-28 w-full cursor-zoom-in object-cover">
                        <button type="button"
                                @click="removeNewPhoto(idx)"
                                title="Hapus foto ini"
                                class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-xs font-bold text-white shadow hover:bg-red-700">
                            &times;
                        </button>
                        <div class="truncate bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300" x-text="item.info"></div>
                    </div>
                </template>
            </div>

            <div x-show="totalPhotosCount() === 0 && !compressing" class="mt-4 rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-400 dark:border-slate-700">
                Belum ada foto lampiran dipilih. Anda dapat menambahkan beberapa foto sekaligus atau satu per satu.
            </div>
        </div>

        <!-- Pengesahan -->
        <div class="card-k3 p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                Pengesahan Laporan
            </h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="report_city" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                        Kota <span class="text-red-500">*</span>
                    </label>
                    <input id="report_city" name="report_city" type="text" required
                           value="{{ old('report_city', $report->report_city ?: 'Cikarang') }}"
                           class="form-input-k3 mt-1">
                </div>
                <div>
                    <label for="report_date" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                        Tanggal Laporan <span class="text-red-500">*</span>
                    </label>
                    <input id="report_date" name="report_date" type="date" required
                           value="{{ old('report_date', $report->report_date?->format('Y-m-d') ?: now()->format('Y-m-d')) }}"
                           class="form-input-k3 mt-1">
                </div>
                <div class="sm:col-span-2">
                    <label for="reporter_name" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                        Nama Pelapor <span class="text-red-500">*</span>
                    </label>
                    <input id="reporter_name" name="reporter_name" type="text" required
                           value="{{ old('reporter_name', $report->reporter_name) }}"
                           class="form-input-k3 mt-1">
                </div>
                <div>
                    <label for="supervisor_name" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                        Nama Atasan
                    </label>
                    <input id="supervisor_name" name="supervisor_name" type="text"
                           value="{{ old('supervisor_name', $report->supervisor_name) }}"
                           placeholder="Kepala Dept / Supervisor"
                           class="form-input-k3 mt-1">
                </div>
                <div>
                    <label for="p2k3_reviewer_name" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                        Nama Komite K3
                    </label>
                    <input id="p2k3_reviewer_name" name="p2k3_reviewer_name" type="text"
                           value="{{ old('p2k3_reviewer_name', $report->p2k3_reviewer_name) }}"
                           placeholder="Perwakilan Komite K3"
                           class="form-input-k3 mt-1">
                </div>
            </div>
        </div>
    </div>

    <!-- Kotak Catatan Kontak Darurat Komite K3 -->
    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800/70 dark:bg-amber-950/30">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-sm">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                </svg>
            </span>
            <div class="flex-1">
                <h3 class="text-sm font-extrabold text-amber-900 dark:text-amber-200">
                    Kontak Darurat &amp; Koordinasi Komite K3 PT. Bevananda Mustika
                </h3>
                <p class="mt-0.5 text-xs text-amber-800 dark:text-amber-300/90">
                    Segera laporkan dan koordinasikan kondisi darurat kecelakaan kerja kepada Komite K3 berikut:
                </p>
                <div class="mt-2.5 flex flex-wrap gap-3">
                    @foreach($p2k3Contacts as $contact)
                        <div class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 shadow-xs dark:border-amber-800/60 dark:bg-slate-900 dark:text-slate-100">
                            <span>{{ $contact['name'] }}</span>
                            <span class="font-mono text-beva-700 dark:text-beva-300">{{ $contact['phone'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Submit Bar -->
    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $isEdit ? route('accident-reports.show', $report) : route('accident-reports.index') }}" class="btn-secondary">
            Batal
        </a>
        <button type="submit" :disabled="compressing" class="btn-primary px-6 py-2.5">
            <span x-show="!compressing">{{ $isEdit ? 'Simpan Perubahan Laporan' : 'Simpan Laporan Kecelakaan Kerja' }}</span>
            <span x-show="compressing" x-cloak>Mengompresi Foto...</span>
        </button>
    </div>
</div>

@push('scripts')
<script>
function accidentReportForm(config) {
    let nextPhotoUid = 1;

    return {
        usingPpe: config.usingPpe,
        existingPhotos: Array.isArray(config.existingPhotos) ? config.existingPhotos : [],
        newPhotos: [], // [{ id, file, previewUrl, info }]
        compressing: false,
        photoError: '',

        totalPhotosCount() {
            return this.existingPhotos.length + this.newPhotos.length;
        },

        async handleSelectedFiles(event) {
            const picked = Array.from(event.target.files || []);
            event.target.value = '';
            if (picked.length === 0) return;

            this.photoError = '';
            const remaining = 10 - this.totalPhotosCount();
            if (remaining <= 0) {
                this.photoError = 'Maksimal 10 foto lampiran per laporan.';
                return;
            }

            const batch = picked.slice(0, remaining);
            if (picked.length > remaining) {
                this.photoError = `Hanya ${remaining} foto tambahan yang diproses (maksimal 10 foto).`;
            }

            this.compressing = true;
            try {
                for (const file of batch) {
                    let finalFile = file;
                    let previewUrl = null;
                    let info = `${window.formatFileSize ? window.formatFileSize(file.size) : Math.round(file.size / 1024) + ' KB'}`;

                    if (typeof window.compressK3Image === 'function') {
                        const result = await window.compressK3Image(file, 1200, 0.8);
                        finalFile = result.file;
                        previewUrl = result.previewUrl;
                        info = `${window.formatFileSize(result.originalSize)} → ${window.formatFileSize(result.compressedSize)}`;
                    } else {
                        previewUrl = URL.createObjectURL(file);
                    }

                    this.newPhotos.push({
                        id: 'new-' + (nextPhotoUid++),
                        file: finalFile,
                        previewUrl,
                        info,
                    });
                }

                this.syncFileInput();
            } catch (err) {
                this.photoError = err.message || 'Gagal memproses salah satu gambar. Pastikan file berupa JPG, PNG, atau WEBP.';
            } finally {
                this.compressing = false;
            }
        },

        removeExistingPhoto(idx) {
            this.existingPhotos.splice(idx, 1);
        },

        removeNewPhoto(idx) {
            const item = this.newPhotos[idx];
            if (item?.previewUrl) {
                URL.revokeObjectURL(item.previewUrl);
            }
            this.newPhotos.splice(idx, 1);
            this.syncFileInput();
        },

        syncFileInput() {
            if (!this.$refs.fileInput) return;
            const dt = new DataTransfer();
            for (const item of this.newPhotos) {
                dt.items.add(item.file);
            }
            this.$refs.fileInput.files = dt.files;
        },
    };
}
</script>
@endpush
