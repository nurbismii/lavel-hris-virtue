<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\Epayslip\Karyawan;
use App\Models\Perusahaan;
use App\Services\Presensi\AttendancePeriodLockService;
use App\Support\SafeExceptionLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Throwable;

class PayslipBpjsWage
{
    public function __construct(private AttendancePeriodLockService $periods) {}

    /** @return array{amount: int, period: string}|null */
    public function suggest(Employee $employee, Perusahaan $company, string $period): ?array
    {
        $cutoff = $this->periods->periodForMonth($period);
        if ($cutoff['start_date']->year !== $cutoff['end_date']->year) {
            return null;
        }

        $companyKeys = array_filter([
            $this->companyKey((string) $company->kode_perusahaan),
            $this->companyKey((string) $company->nama_perusahaan),
        ]);
        if (!filled($employee->no_ktp) || !$companyKeys) {
            return null;
        }

        try {
            $matches = Karyawan::where('nik', $employee->nik)
                ->where('no_ktp', $employee->no_ktp)
                ->limit(2)->get(['id', 'nm_perusahaan']);
            if ($matches->count() !== 1 || !in_array($this->companyKey((string) $matches->first()->nm_perusahaan), $companyKeys, true)) {
                return null;
            }

            $sourcePeriod = $period;
            $slips = $this->fullSlips($matches->first(), $cutoff);
            if ($slips->isEmpty()) {
                $sourcePeriod = $cutoff['end_date']->copy()->subMonthNoOverflow()->format('Y-m');
                $slips = $this->fullSlips($matches->first(), $this->periods->periodForMonth($sourcePeriod));
            }
        } catch (Throwable $exception) {
            app(SafeExceptionLogger::class)->warning('payroll.payslip_jht', $exception);

            return null;
        }

        $deduction = $slips->count() === 1 ? trim((string) $slips->first()->jht) : '';
        if (!preg_match('/\A[0-9]+(?:\.0+)?\z/', $deduction)) {
            return null;
        }

        $rate = PayrollCalculator::EMPLOYEE_JHT_RATE_BPS;
        $jht = (int) $deduction;
        if ($jht <= 0 || $jht > intdiv(100_000_000_000 * $rate, 10_000)) {
            return null;
        }

        return ['amount' => intdiv($jht * 10_000, $rate), 'period' => $sourcePeriod];
    }

    private function fullSlips(Karyawan $employee, array $cutoff): Collection
    {
        return $employee->komponenGaji()
            ->whereRaw('UPPER(TRIM(status_gaji)) = ?', ['FULL'])
            ->whereDate('mulai_periode', $cutoff['start_date']->toDateString())
            ->whereDate('akhir_periode', $cutoff['end_date']->toDateString())
            ->limit(2)->get(['jht']);
    }

    private function companyKey(string $name): string
    {
        $name = Str::slug(preg_replace('/^\s*pt[.\s]+/i', '', $name));

        return match ($name) {
            'virtue-dragon-nickel-industry' => 'vdni',
            'virtue-dragon-nickel-industrial-park' => 'vdnip',
            default => $name,
        };
    }
}
