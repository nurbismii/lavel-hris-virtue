@extends('layouts.app')
@section('title', 'Detail Pengajuan Pesangon')
@push('styles')
<link rel="stylesheet" href="{{ versioned_asset('assets/css/severance.css') }}">@endpush
@section('content')
@php
$actor = auth()->user();
@endphp
<div class="container-fluid">
    <div class="page-inner salary-page severance-page">
        <header class="salary-header">
            <div><span class="salary-eyebrow">{{ $entry->employee_nik }} · Pengajuan #{{ $entry->id }}</span>
                <h1>{{ $entry->employee_name }}</h1><span class="severance-badge severance-badge--{{ $entry->status }}">{{ \App\Models\SeveranceRequest::statuses()[$entry->status] }}</span>
            </div><a class="btn btn-light" href="{{ route('severance.batch', $entry->import_history_id) }}">Kembali ke batch</a>
        </header>
        <section class="salary-card severance-next-step" aria-labelledby="next-step-title">
            <div class="salary-card-body">
                <h2 id="next-step-title">Langkah berikutnya</h2>
                @if($needsArticleReview && $entry->status !== 'approved')
                    @if($canEdit)
                        <p>Periksa pasal yang sesuai dengan tanggal dan alasan berakhirnya hubungan kerja, lalu simpan draf.</p>
                        <a class="btn btn-primary" href="#severance-basis" data-action-loading-ignore>Periksa dasar pengajuan</a>
                    @elseif($canPayroll || $canHi)
                        <p>Kembalikan pengajuan agar staf HI meninjau dasar perhitungannya.</p>
                        <a class="btn btn-outline-danger" href="#severance-revision" data-action-loading-ignore>Kembalikan untuk revisi</a>
                    @else
                        <p>Dasar perhitungan perlu ditinjau oleh staf HI.</p>
                    @endif
                @elseif($entry->status === 'draft')
                    @if($canEdit)
                        <p>Lengkapi dan simpan draf di bawah, lalu buka batch untuk mengirim draf ke Supervisor Comben/Payroll.</p>
                        <a class="btn btn-primary" href="{{ route('severance.batch', $entry->import_history_id) }}">Buka batch dan kirim draf</a>
                    @else
                        <p>Draf masih disiapkan oleh staf pengaju. Persetujuan dimulai setelah draf dikirim ke Supervisor Comben/Payroll.</p>
                    @endif
                @elseif($entry->status === 'payroll_review')
                    @if($canPayroll)
                        @if($salary)
                            <p>Periksa gaji pokok, tunjangan jabatan, dan tunjangan masa kerja, lalu setujui upah untuk meneruskan pengajuan ke Supervisor HI.</p>
                            <a class="btn btn-primary" href="#payroll-review" data-action-loading-ignore>Periksa dan setujui upah</a>
                        @else
                            <p>Sumber upah V Payslip belum tersedia untuk disetujui. Periksa keterangan pada bagian verifikasi upah, lalu muat ulang sumber setelah diperbaiki.</p>
                            <a class="btn btn-outline-primary" href="#payroll-review" data-action-loading-ignore>Lihat kendala sumber upah</a>
                        @endif
                    @elseif((string) $entry->created_by === (string) $actor->id)
                        <p>Anda adalah pembuat pengajuan ini. Persetujuan upah harus dilakukan oleh akun Supervisor Comben/Payroll yang berbeda.</p>
                        <p>Masuk dengan akun Supervisor Comben/Payroll, lalu buka batch dan pengajuan ini untuk memeriksa serta menyetujui upah.</p>
                    @else
                        <p>Pengajuan menunggu persetujuan Supervisor Comben/Payroll. Akun Anda dapat memantau pengajuan, tetapi tidak memiliki akses persetujuan upah.</p>
                    @endif
                @elseif($entry->status === 'hi_review')
                    @if($canHi)
                        @if($currentRules && $isCompensation)
                            <p>Periksa periode kontrak, tampilkan pratinjau, lalu setujui hasil kompensasi untuk membuka hasil kepada staf HI.</p>
                            <a class="btn btn-primary" href="#hi-approval" data-action-loading-ignore>Periksa kompensasi</a>
                        @else
                            <p>Isi sisa cuti secara manual, tampilkan pratinjau, lalu periksa dan setujui hasil perhitungan untuk membuka hasil kepada staf HI.</p>
                            <a class="btn btn-primary" href="#hi-approval" data-action-loading-ignore>Isi cuti dan periksa hasil</a>
                        @endif
                    @elseif((string) $entry->created_by === (string) $actor->id)
                        <p>Anda adalah pembuat pengajuan ini. Persetujuan akhir harus dilakukan oleh akun Supervisor HI yang berbeda dari pembuat dan penyetuju Payroll.</p>
                        <p>Masuk dengan akun Supervisor HI untuk mengisi sisa cuti dan menyetujui hasil perhitungan.</p>
                    @elseif((string) $entry->payroll_approved_by === (string) $actor->id)
                        <p>Anda sudah menyetujui tahap Payroll. Persetujuan akhir harus dilakukan oleh akun Supervisor HI yang berbeda.</p>
                        <p>Supervisor HI perlu mengisi sisa cuti dan memeriksa hasil perhitungan sebelum menyetujui.</p>
                    @else
                        <p>Pengajuan menunggu persetujuan Supervisor HI. Akun Anda dapat memantau pengajuan, tetapi tidak memiliki akses persetujuan akhir.</p>
                    @endif
                @elseif($entry->status === 'approved')
                    <p>Pengajuan sudah disetujui final. Hasil tersedia di bawah dan staf HI pengaju dapat mencetak atau mengexport hasilnya.</p>
                    <a class="btn btn-primary" href="#final-result" data-action-loading-ignore>Lihat hasil final</a>
                @endif
            </div>
        </section>
        <section class="salary-card" id="severance-basis">
            <div class="salary-card-header">
                <div>
                    <h2>Dasar pengajuan</h2>
                    <p>Tanggal masuk HRIS {{ $entry->entry_date->format('d M Y') }}. Untuk kompensasi PKWT, gunakan tanggal mulai kontrak atau perpanjangan yang kompensasinya belum dibayar.</p>
                </div>
            </div>
            <div class="salary-card-body">
                @if($needsArticleReview && $entry->status !== 'approved')
                    <p class="alert alert-warning" role="status">Pasal {{ $entry->article }} perlu ditinjau untuk tanggal akhir kerja ini. {{ $canEdit ? 'Pilih pasal yang sesuai dengan alasan berakhirnya hubungan kerja, lalu simpan draf.' : 'Kembalikan pengajuan ke staf HI untuk meninjau dasar perhitungannya.' }}</p>
                @endif
                @if($canEdit)<form class="severance-form" data-severance-form data-article-cutoff="{{ config('severance.effective_from') }}" action="{{ route('severance.update', $entry) }}" method="POST">@csrf<input type="hidden" name="revision" value="{{ $entry->revision }}">@else<div class="severance-form">@endif
                        <div><label for="end-date" class="form-label">Tanggal akhir kerja (termasuk hari terakhir)</label><input id="end-date" type="date" name="termination_date" class="form-control" value="{{ $entry->termination_date->format('Y-m-d') }}" required @readonly(!$canEdit)></div>
                        <div>
                            <label for="article" class="form-label">Pasal yang dipilih staf HI</label>
                            @if($canEdit)
                                <select id="article" name="article" class="form-select" required aria-describedby="article-help">
                                    <option value="">Pilih pasal</option>
                                    <optgroup label="UU 27/2026" data-regime="current" @disabled(!$currentRules) @if(!$currentRules) hidden @endif>
                                        @foreach(config('severance.current_articles') as $value => $rule)
                                            <option value="{{ $value }}" @selected($currentRules && !$needsArticleReview && $selectedArticle === (string) $value)>{{ $rule['label'] }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="PP 35/2021" data-regime="legacy" @disabled($currentRules) @if($currentRules) hidden @endif>
                                        @foreach(config('severance.articles') as $value => $label)
                                            <option value="{{ $value }}" data-current-article="{{ config('severance.current_aliases')[$value] ?? '' }}" @selected(!$currentRules && !$needsArticleReview && $selectedArticle === (string) $value)>{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                                <small id="article-help">Daftar mengikuti tanggal akhir kerja. Untuk tanggal mulai 28 Oktober 2026, gunakan pasal UU 27/2026.</small>
                            @else
                                @php($shownArticle = $entry->calculation['article'] ?? $selectedArticle ?? $entry->article)
                                <input id="article" class="form-control" readonly value="{{ config('severance.current_articles')[$shownArticle]['label'] ?? config('severance.articles')[$shownArticle] ?? $shownArticle ?? 'Belum diisi' }}">
                            @endif
                        </div>
                        <div><label for="start-date" class="form-label">Awal perhitungan</label><input id="start-date" type="date" name="calculation_start" class="form-control" min="{{ $entry->entry_date->format('Y-m-d') }}" value="{{ $entry->calculation_start->format('Y-m-d') }}" required @readonly(!$canEdit)></div>
                        <div><label for="fare" class="form-label">Ongkos pulang (Rp)</label><input id="fare" type="number" min="0" max="999999999" step="0.01" name="return_fare" class="form-control" value="{{ $entry->return_fare }}" required @readonly(!$canEdit)></div>
                        <div class="severance-wide"><label for="reason" class="form-label">Pelanggaran / alasan</label><textarea id="reason" name="reason" class="form-control" maxlength="2000" rows="3" required @readonly(!$canEdit)>{{ $entry->reason }}</textarea></div>
                        @if($canEdit)<div class="severance-wide"><button class="btn btn-primary" type="submit">Simpan draf</button>
                            <p data-form-error class="severance-error" role="alert"></p>
                        </div>@endif
                        @if($canEdit)</form>@else</div>@endif
    </div>
    </section>
    <section class="salary-card" id="payroll-review">
        <div class="salary-card-header">
            <div>
                <h2>Verifikasi upah Supervisor Payroll</h2>
                <p>V Payslip FULL terakhir dengan akhir periode pada/sebelum tanggal akhir kerja. Tunjangan jabatan menggunakan Tunjangan Pengawas saja.</p>
            </div>
        </div>
        <div class="salary-card-body">
            <h3 class="severance-employee-title">Detail karyawan</h3>
            <dl class="severance-employee">
                <div><dt>NIK</dt><dd>{{ $entry->employee_nik }}</dd></div>
                <div><dt>Nama</dt><dd>{{ $entry->employee_name }}</dd></div>
                <div><dt>Perusahaan / area kerja</dt><dd>{{ $employee->area_kerja ?? '—' }}</dd></div>
                <div><dt>Departemen</dt><dd>{{ $employee->departemen->departemen ?? '—' }}</dd></div>
                <div><dt>Divisi</dt><dd>{{ $employee->divisi->nama_divisi ?? '—' }}</dd></div>
                <div><dt>Posisi</dt><dd>{{ optional($employee)->posisi ?: '—' }}</dd></div>
                <div><dt>Jabatan</dt><dd>{{ optional($employee)->jabatan ?: '—' }}</dd></div>
                <div><dt>Status karyawan</dt><dd>{{ optional($employee)->status_karyawan ?: '—' }}</dd></div>
                <div><dt>Status kerja</dt><dd>{{ optional($employee)->status_resign ?: '—' }}</dd></div>
                <div><dt>Tanggal masuk</dt><dd>{{ $entry->entry_date->format('d M Y') }}</dd></div>
                <div><dt>Tanggal akhir kerja</dt><dd>{{ $entry->termination_date->format('d M Y') }}</dd></div>
                <div><dt>Masa kerja s.d. akhir kerja</dt><dd>{{ $tenure->y }} tahun {{ $tenure->m }} bulan {{ $tenure->d }} hari</dd></div>
            </dl>
            <p class="salary-note">Identitas dan tanggal mengikuti pengajuan. @if($employee) Unit, posisi, jabatan, dan status mengikuti data HRIS saat ini.@else Data organisasi karyawan belum tersedia di HRIS.@endif</p>
            @if($salary)<dl class="severance-money mt-4">
                <div>
                    <dt>Gaji pokok</dt>
                    <dd>Rp {{ number_format($salary['basic_salary'], 2, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Tunjangan jabatan</dt>
                    <dd>Rp {{ number_format($salary['position_allowance'], 2, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Tunjangan masa kerja</dt>
                    <dd>Rp {{ number_format($salary['tenure_allowance'], 2, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Total upah dasar</dt>
                    <dd>Rp {{ number_format($salary['basic_salary'] + $salary['position_allowance'] + $salary['tenure_allowance'], 2, ',', '.') }}</dd>
                </div>
            </dl>
            <p class="salary-note">Sumber: V Payslip FULL periode {{ $salary['period'] }}; akhir periode {{ $salary['period_end'] }}.</p>
            @elseif($sourceError)<p class="severance-error" role="alert">{{ $sourceError }}</p><a class="btn btn-light" href="{{ route('severance.show', $entry) }}">Muat ulang sumber upah</a>
            @else<p class="salary-note">Nominal terisi otomatis setelah Supervisor Payroll menyetujui data upah.</p>@endif
            @if($canPayroll && $salary)<form class="mt-4" data-severance-form data-confirm="Setujui upah FULL ini dan teruskan pengajuan ke Supervisor HI?" action="{{ route('severance.payroll', $entry) }}" method="POST">@csrf<input type="hidden" name="revision" value="{{ $entry->revision }}"><input type="hidden" name="source_hash" value="{{ $salary['hash'] }}"><label class="form-check"><input class="form-check-input" type="checkbox" name="reviewed" value="1" required><span>Saya telah memeriksa gaji pokok, Tunjangan Pengawas, dan tunjangan masa kerja pada slip FULL ini.</span></label><button class="btn btn-primary mt-3" type="submit">Setujui upah dan kirim ke Supervisor HI</button>
                <p data-form-error class="severance-error" role="alert"></p>
            </form>@endif
        </div>
    </section>
    @if($canHi && !$needsArticleReview)
    <section class="salary-card" id="hi-approval">
        <div class="salary-card-header">
            <div>
                <h2>Persetujuan akhir Supervisor HI</h2>
                @if($currentRules && $isCompensation)
                    <p>Periksa masa kontrak yang belum dibayar. Pratinjau mencakup bulan penuh dan sisa hari yang dihitung secara proporsional.</p>
                @else
                    <p>Isi sisa cuti, tampilkan pratinjau, lalu periksa pasal, masa kerja, upah, dan ongkos sebelum menyetujui.</p>
                @endif
            </div>
        </div>
        <div class="salary-card-body">
            @if($currentRules)
                <p class="salary-note">Jika gugatan PHI didaftarkan sebelum 28 Oktober 2026, periksa aturan peralihan Pasal 300.</p>
                @if($isCompensation)
                    <p class="salary-note">Pastikan pekerja memenuhi syarat kompensasi. Untuk kontrak yang diakhiri lebih awal, periksa ganti rugi sisa kontrak dan pihak yang wajib membayar menurut Pasal 90.</p>
                @else
                    <p class="salary-note">Untuk upah harian atau satuan hasil, periksa konversi upah bulanan menurut Pasal 234.</p>
                    @if($selectedArticle === '247')
                        <p class="salary-note">Hasil pensiun menunjukkan hak bruto. Periksa manfaat pensiun yang dapat diperhitungkan menurut Pasal 248 secara terpisah.</p>
                    @endif
                @endif
            @endif
            <form data-severance-form data-hi-form action="{{ route('severance.hi', $entry) }}" method="POST">@csrf<input type="hidden" name="revision" value="{{ $entry->revision }}"><input type="hidden" name="preview_hash" value="">
                @if($currentRules && $isCompensation)
                    <input type="hidden" name="leave_days" value="0">
                @else
                    <div class="severance-leave"><label for="leave-days" class="form-label">Sisa cuti yang disahkan (hari)</label><input id="leave-days" name="leave_days" type="number" class="form-control" min="0" max="366" step="0.01" required aria-describedby="leave-help"><small id="leave-help">Isi 0 bila tidak ada. Penggantian cuti = gaji pokok ÷ 25 × sisa cuti.</small></div>
                @endif
                @if($currentRules && !$isCompensation)
                    <div class="severance-leave mt-3">
                        <label for="other-rights" class="form-label">Penggantian hak lain (Rp)</label>
                        <input id="other-rights" name="other_rights" type="number" class="form-control" min="0" max="9999999999.99" step="0.01" aria-describedby="other-rights-help">
                        <small id="other-rights-help">Opsional. Isi hak lain sesuai perjanjian kerja, peraturan perusahaan, atau perjanjian kerja bersama.</small>
                    </div>
                    @if($isSeparation)
                        <div class="severance-leave mt-3">
                            <label for="separation-policy-amount" class="form-label">Uang pisah menurut ketentuan perusahaan (Rp)</label>
                            <input id="separation-policy-amount" name="separation_policy_amount" type="number" class="form-control" min="0" max="9999999999.99" step="0.01" aria-describedby="separation-amount-help">
                            <small id="separation-amount-help">Opsional. Cantumkan nominal yang lebih menguntungkan sesuai perjanjian kerja, peraturan perusahaan, atau perjanjian kerja bersama.</small>
                        </div>
                    @endif
                @endif
                <button class="btn btn-outline-primary mt-3" type="submit" name="intent" value="preview" formnovalidate>Tampilkan pratinjau</button>
                <div data-hi-preview class="severance-preview" hidden aria-live="polite">
                    <h3>Pratinjau untuk Supervisor HI</h3>
                    <p data-preview-tenure></p>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Komponen</th>
                                    <th>Perhitungan</th>
                                    <th>Nominal (Rp)</th>
                                </tr>
                            </thead>
                            <tbody data-preview-lines></tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="2"><span data-preview-total-label></span><small>Bruto sebelum pajak</small></th>
                                    <th data-preview-total></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @if(!$currentRules && $isCompensation)<p class="salary-note">Kompensasi PKWT pada periode ini memakai bulan penuh. Periksa sisa hari sebelum menyetujui.</p>@endif
                </div>
                <label class="form-check mt-4"><input type="checkbox" class="form-check-input" name="reviewed" value="1"><span>Saya telah memeriksa dasar pasal, periode perhitungan, upah, dan seluruh hak yang berlaku pada pengajuan ini.</span></label>
                <button class="btn btn-primary mt-3" type="submit" name="intent" value="approve" data-hi-approve disabled>Setujui dan buka hasil untuk staf HI</button>
                <p data-form-error class="severance-error" role="alert"></p>
            </form>
        </div>
    </section>
    @endif
    @if($entry->status === 'approved')
    <section class="salary-card" id="final-result">
        <div class="salary-card-header">
            <div>
                <h2>Hasil perhitungan final</h2>
                <p>{{ $entry->calculation['years'] }} tahun {{ $entry->calculation['months'] }} bulan {{ $entry->calculation['days'] }} hari. Versi {{ $entry->calculation['rules_version'] }}.</p>
            </div>
        </div>
        <div class="salary-card-body">
            @include('admin.severance.result', ['result' => $entry->calculation])
            @if($canManage)<div class="salary-actions mt-4"><a class="btn btn-primary" href="{{ route('severance.print', ['history' => $entry->import_history_id, 'ids' => [$entry->id]]) }}">Cetak / simpan PDF</a>
                <form data-severance-form action="{{ route('severance.export', $entry->import_history_id) }}" method="POST">@csrf<input type="hidden" name="ids[]" value="{{ $entry->id }}"><button class="btn btn-outline-primary" type="submit">Export Excel</button>
                    <p data-form-error class="severance-error" role="alert"></p>
                </form>
            </div>@endif
        </div>
    </section>
    @else<div class="alert alert-info">Hasil final, cetak, dan export tersedia setelah Supervisor HI menyetujui.</div>@endif
    @if($canPayroll || $canHi)
    <details class="salary-card" id="severance-revision">
        <summary class="salary-card-header">Kembalikan ke staf HI untuk revisi</summary>
        <div class="salary-card-body">
            <form data-severance-form data-confirm="Kembalikan pengajuan? Setelah staf memperbaiki, persetujuan Payroll dan HI harus diulang." action="{{ route('severance.reject', $entry) }}" method="POST">@csrf<input type="hidden" name="revision" value="{{ $entry->revision }}"><label for="return-note" class="form-label">Alasan pengembalian</label><textarea id="return-note" class="form-control" name="note" maxlength="500" rows="3" required></textarea><button class="btn btn-outline-danger mt-3" type="submit">Kembalikan untuk revisi</button>
                <p data-form-error class="severance-error" role="alert"></p>
            </form>
        </div>
    </details>
    @endif
    @if($entry->decisions)<section class="salary-card">
        <div class="salary-card-header">
            <h2>Riwayat tindakan</h2>
        </div>
        <div class="salary-card-body">
            <ol class="severance-history">@foreach(array_reverse($entry->decisions) as $decision)<li><strong>{{ ['edited' => 'Draf diperbaiki', 'payroll_approved' => 'Upah disetujui Payroll', 'hi_approved' => 'Disetujui final oleh HI', 'returned' => 'Dikembalikan untuk revisi'][$decision['action']] ?? $decision['action'] }}</strong><small>{{ $decision['actor'] }} · {{ \Carbon\Carbon::parse($decision['at'])->timezone('Asia/Makassar')->format('d M Y H:i') }} WITA</small>@if($decision['note'])<p>{{ $decision['note'] }}</p>@endif</li>@endforeach</ol>
        </div>
    </section>@endif
</div>
</div>
@endsection
@push('scripts')<script src="{{ versioned_asset('assets/js/severance.js') }}"></script>@endpush
