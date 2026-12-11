<?php

namespace App\Services\Severance;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class SeveranceCalculator
{
    public function usesCurrentRules(string $terminationDate): bool
    {
        return $terminationDate >= config('severance.effective_from');
    }

    public function resolveArticle(string $article, string $terminationDate): ?string
    {
        if ($this->usesCurrentRules($terminationDate)) {
            $article = config('severance.current_aliases')[$article] ?? $article;
            return isset(config('severance.current_articles')[$article]) ? $article : null;
        }

        return isset(config('severance.articles')[$article]) ? $article : null;
    }

    public function requireArticle(string $article, string $terminationDate): string
    {
        $resolved = $this->resolveArticle($article, $terminationDate);
        if ($resolved === null) {
            $message = $this->usesCurrentRules($terminationDate)
                ? 'Pasal ' . $article . ' belum dapat dihitung untuk tanggal akhir kerja ini. Periksa alasan PHK dan pilih pasal yang sesuai dengan UU 27/2026.'
                : 'Pilih pasal PP 35/2021 yang tersedia untuk tanggal akhir kerja sebelum 28 Oktober 2026.';
            throw ValidationException::withMessages(['article' => $message]);
        }

        return $resolved;
    }

    public function calculate(array $input): array
    {
        $start = CarbonImmutable::parse($input['calculation_start'])->startOfDay();
        $end = CarbonImmutable::parse($input['termination_date'])->startOfDay();
        if ($end->lt($start)) { $this->invalid('Tanggal akhir kerja mendahului awal perhitungan.'); }
        $article = $this->requireArticle((string) $input['article'], $end->toDateString());
        $current = $this->usesCurrentRules($end->toDateString());
        $rule = $current ? config('severance.current_articles')[$article] : [];
        $afterEnd = $end->addDay();
        $interval = $start->diff($afterEnd);
        $years = $interval->y;
        $months = $years * 12 + $interval->m;
        $days = $interval->d;
        $salary = $input['salary'];
        $basic = $this->cents($salary['basic_salary']);
        $tenure = $this->cents($salary['tenure_allowance']);
        $position = $this->cents($salary['position_allowance']);
        $wage = $basic + $tenure + $position;
        if ($basic <= 0 || !isset($input['leave_days']) || !is_numeric($input['leave_days'])
            || $input['leave_days'] < 0 || $input['leave_days'] > 366) {
            $this->invalid('Gaji pokok harus positif dan sisa cuti wajib diisi 0–366 hari.');
        }
        $fare = $this->cents($input['return_fare']);
        $lines = [];
        $isCompensation = in_array($article, ['16', '88'], true);
        if ($isCompensation) {
            $payableMonths = $months;
            $formula = (string) $months;
            if ($current) {
                $months = ($afterEnd->year - $start->year) * 12 + $afterEnd->month - $start->month;
                if ($start->addMonthsNoOverflow($months)->gt($afterEnd)) {
                    $months--;
                }
                $monthStart = $start->addMonthsNoOverflow($months);
                $days = $monthStart->diff($afterEnd)->days;
                $monthDays = $monthStart->diff($start->addMonthsNoOverflow($months + 1))->days;
                $years = intdiv($months, 12);
                $payableMonths = $months + $days / $monthDays;
                $formula = $days ? '(' . $months . ' + ' . $days . ' / ' . $monthDays . ')' : (string) $months;
            }
            if ($months < 1) { $this->invalid('Kompensasi PKWT memerlukan masa kerja paling sedikit satu bulan.'); }
            $lines[] = $this->line('compensation', 'Kompensasi PKWT', $formula . ' / 12 × total upah', $wage * $payableMonths / 12);
        } elseif (!empty($rule['separation']) || in_array($article, ['50', '51', '52(2)'], true)) {
            $lines[] = $this->separationLine($article, $tenure, $basic, $wage, $current, $input['separation_policy_amount'] ?? 0);
        } else {
            $severanceFactor = $current ? ($rule['severance'] ?? 0) : ['40' => 1, '52(1)' => 0.5, '55' => 2, '56' => 1.75][$article];
            $awardFactor = $current ? ($rule['award'] ?? 0) : 1;
            if ($severanceFactor) {
                $units = min($years + 1, 9);
                $lines[] = $this->line('severance', 'Pesangon', $units . ' × ' . $severanceFactor . ' × total upah', $wage * $units * $severanceFactor);
            }
            if ($awardFactor) {
                $awardUnits = $years < 3 ? 0 : ($years >= 24 ? 10 : intdiv($years, 3) + 1);
                $formula = $awardUnits . ($awardFactor == 1 ? '' : ' × ' . $awardFactor);
                $lines[] = $this->line('service_award', 'Penghargaan masa kerja', $formula . ' × total upah', $wage * $awardUnits * $awardFactor);
            }
        }
        if (!$isCompensation) {
            $lines[] = $this->line('leave', 'Penggantian hak cuti', $input['leave_days'] . ' / 25 × gaji pokok', $basic * (float) $input['leave_days'] / 25);
            $lines[] = $this->line('return_fare', 'Ongkos pulang', 'Sesuai pengajuan yang diperiksa HI', $fare);
            if ($current && ($otherRights = $this->cents($input['other_rights'] ?? 0)) > 0) {
                $lines[] = $this->line('other_rights', 'Penggantian hak lainnya', 'Sesuai perjanjian atau peraturan yang diperiksa HI', $otherRights);
            }
        }
        return [
            'rules_version' => config($current ? 'severance.current_rules_version' : 'severance.rules_version'),
            'article' => $article,
            'years' => $years, 'months' => $months % 12, 'days' => $days, 'total_months' => $months,
            'wage' => $wage / 100, 'leave_days' => (float) $input['leave_days'], 'lines' => $lines,
            'total' => array_sum(array_column($lines, 'amount_cents')) / 100,
        ];
    }

    private function separationLine(string $article, int $tenure, int $basic, int $wage, bool $current, $policyAmount): array
    {
        $masterArticle = ['242' => '50', '243(3)' => '51'][$article] ?? $article;
        $tenureUnits = $tenure / 5000000;
        $masterFactor = match ($masterArticle) {
            '50' => $tenureUnits >= 6 ? 2.5 : ($tenureUnits >= 3 ? 1.5 : 0),
            '51' => $tenureUnits >= 3 ? 0.25 : 0,
            '52(2)' => 0.25,
            default => 0,
        };
        $master = $basic * $masterFactor;
        if (!$current) {
            return $this->line('separation', 'Uang pisah', $masterFactor . ' × gaji pokok', $master);
        }

        $verifiedPolicy = $this->cents($policyAmount);
        return $this->line(
            'separation',
            'Uang pisah',
            'Nilai tertinggi antara 1 bulan upah dan ketentuan perusahaan (Pasal 233)',
            max($wage, $master, $verifiedPolicy)
        );
    }

    public function cents($value): int
    {
        if (!is_scalar($value) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $value)) {
            $this->invalid('Komponen upah/ongkos harus angka nonnegatif dengan maksimal dua desimal. Perbaiki sumber datanya.');
        }
        $parts = explode('.', (string) $value);
        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    private function line(string $code, string $label, string $formula, $cents): array
    {
        $rounded = (int) round($cents);
        return ['code' => $code, 'label' => $label, 'formula' => $formula, 'amount_cents' => $rounded, 'amount' => $rounded / 100];
    }

    private function invalid(string $message): void
    {
        throw ValidationException::withMessages(['calculation' => $message]);
    }
}
