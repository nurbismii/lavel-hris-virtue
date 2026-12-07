@extends('layouts.app')
@section('title', 'Siapkan Data Payroll')
@push('styles')<link rel="stylesheet" href="{{ versioned_asset('assets/css/payroll.css') }}">@endpush
@section('content')
@php
    $scope = ['employer_id' => $company->id, 'period' => $period];
@endphp
<div class="container-fluid"><div class="page-inner salary-page payroll-page">
    <header class="salary-header"><div><span class="salary-eyebrow">{{ $company->nama_perusahaan }} · {{ $period }}</span><h1>Siapkan data karyawan</h1><p>Cut-off {{ $cutoff['start_date'] }} sampai {{ $cutoff['end_date'] }}</p></div><a class="btn btn-light" href="{{ route('payroll.index', $scope) }}">Ganti perusahaan atau periode</a></header>
    <section class="salary-card" aria-labelledby="employee-payroll-title">
        <div class="salary-card-header">
            <div><h2 id="employee-payroll-title">Karyawan periode ini</h2><p>Lengkapi Riwayat Upah untuk mengonfirmasi profil pajak dan BPJS. Saran upah BPJS Ketenagakerjaan dari potongan JHT V-Payslip dapat dilihat di isian karyawan.</p></div>
            <div class="salary-actions">
                <a class="btn btn-outline-primary" href="{{ route('employee-salaries.index') }}">Unggah Riwayat Upah</a>
                <a class="btn btn-light" href="#hitung-payroll">Lanjut ke perhitungan</a>
            </div>
        </div>
        <div class="salary-card-body">
            @if($errors->has('q'))
                <p class="alert alert-danger" role="alert">{{ $errors->first('q') }}</p>
            @endif
            <form class="d-flex flex-wrap gap-2 align-items-end" method="GET" action="{{ route('payroll.inputs') }}">
                <input type="hidden" name="employer_id" value="{{ $company->id }}"><input type="hidden" name="period" value="{{ $period }}">
                <div><label for="payroll-search" class="form-label">Cari nama atau NIK</label><input class="form-control" id="payroll-search" name="q" value="{{ $search }}" maxlength="100"></div>
                <button type="submit" class="btn btn-outline-primary">Cari</button>
            </form>
        </div>
        <div class="table-responsive"><table class="table salary-table mb-0"><thead><tr><th scope="col">Karyawan</th><th scope="col">Riwayat Upah</th><th scope="col">Profil pajak dan BPJS</th><th scope="col">Isian periode</th><th scope="col">Aksi</th></tr></thead><tbody>
            @forelse($employees as $employee)
                @php
                    $record = $inputs->forEmployee($records->get($employee->nik, collect()), $period);
                    $wage = $wages[$employee->nik] ?? null;
                    $hasWage = $wage && (float) $wage->basic_salary > 0;
                    $hasProfile = (bool) $record['profile'];
                    $profileMatchesWage = $hasProfile && $hasWage && (int) ($record['profile']['salary_history_id'] ?? 0) === (int) $wage->id;
                    $profileStatus = match (true) {
                        !$hasWage => 'Menunggu Riwayat Upah',
                        $profileMatchesWage => 'Profil tersimpan',
                        $hasProfile => 'Konfirmasi ulang',
                        default => 'Perlu konfirmasi',
                    };
                @endphp
                <tr><td data-label="Karyawan"><strong>{{ $employee->nama_karyawan }}</strong><small>{{ $employee->nik }}</small></td>
                    <td data-label="Riwayat Upah"><span class="badge {{ $hasWage ? 'bg-success' : 'bg-warning text-dark' }}">{{ $hasWage ? 'Upah tersedia' : 'Lengkapi Riwayat Upah' }}</span></td>
                    <td data-label="Profil pajak dan BPJS"><span class="badge {{ $profileMatchesWage ? 'bg-success' : 'bg-warning text-dark' }}">{{ $profileStatus }}</span></td>
                    <td data-label="Isian periode">{{ !empty($record['current']?->data['separate_reason']) ? 'Diproses terpisah' : ($record['current'] ? 'Isian tersimpan' : 'Belum ada isian tambahan') }}</td>
                    <td data-label="Aksi"><a class="btn btn-light btn-sm" href="{{ route('payroll.inputs.edit', ['nik'=>$employee->nik] + $scope) }}">Buka isian<span class="visually-hidden"> {{ $employee->nama_karyawan }}</span></a></td></tr>
            @empty
                <tr><td colspan="5" class="salary-empty">Tidak ada karyawan pada pilihan ini.</td></tr>
            @endforelse
        </tbody></table></div><div class="salary-card-body">{{ $employees->links() }}</div>
    </section>
    <section class="salary-card" id="hitung-payroll" aria-labelledby="hitung-payroll-title">
        <div class="salary-card-header"><div><h2 id="hitung-payroll-title">Hitung payroll</h2><p>Perhitungan mencakup seluruh karyawan yang memenuhi syarat untuk perusahaan dan periode ini.</p></div></div>
        <div class="salary-card-body">
            <form class="payroll-form" data-payroll-submit method="POST" action="{{ route('payroll.calculate') }}">
                @csrf
                <input type="hidden" name="employer_id" value="{{ $company->id }}">
                <input type="hidden" name="period" value="{{ $period }}">
                <div><label for="native-pay-date" class="form-label">Tanggal gajian</label><input id="native-pay-date" name="pay_date" class="form-control" type="date" min="{{ $cutoff['end_date'] }}" required></div>
                <div><label for="native-tax-period" class="form-label">Masa pajak terutang</label><input id="native-tax-period" name="tax_period" class="form-control" type="month" min="{{ config('payroll.valid_from') }}" max="{{ config('payroll.valid_through') }}" aria-describedby="native-tax-period-help" required><small id="native-tax-period-help">Pilih masa saat penghasilan dibayar atau terutang.</small></div>
                <div class="payroll-form-wide"><button type="submit" class="btn btn-primary" data-loading="Menyiapkan perhitungan...">Hitung payroll</button></div>
            </form>
        </div>
    </section>
</div></div>
@endsection
@push('scripts')<script src="{{ versioned_asset('assets/js/payroll.js') }}"></script>@endpush
