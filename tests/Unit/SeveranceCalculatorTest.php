<?php

namespace Tests\Unit;

use App\Services\Severance\SeveranceCalculator;
use App\Services\Severance\SeveranceResultFormatter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SeveranceCalculatorTest extends TestCase
{
    private function input(array $changes = []): array
    {
        return array_replace(['article' => '52(1)', 'calculation_start' => '2016-10-28', 'termination_date' => '2026-10-27',
            'salary' => ['basic_salary' => 4000000, 'position_allowance' => 500000, 'tenure_allowance' => 300000],
            'leave_days' => 12, 'return_fare' => 30000], $changes);
    }

    public function test_severance_and_all_service_award_boundaries_use_full_numeric_tenure(): void
    {
        $calculator = new SeveranceCalculator();
        $awardMonths = [0 => 0, 1 => 0, 2 => 0, 3 => 2, 5 => 2, 6 => 3, 8 => 3, 9 => 4, 11 => 4,
            12 => 5, 14 => 5, 15 => 6, 18 => 7, 21 => 8, 23 => 8, 24 => 10, 30 => 10];
        foreach (['40' => '01-01', '244' => '10-28'] as $article => $monthDay) {
            foreach ($awardMonths as $years => $award) {
                $result = $calculator->calculate($this->input([
                    'article' => (string) $article,
                    'calculation_start' => (2026 - $years) . '-' . $monthDay,
                    'termination_date' => '2026-' . $monthDay,
                ]));
                $lines = array_column($result['lines'], 'amount', 'code');
                $this->assertEquals(min($years + 1, 9) * 4800000, $lines['severance']);
                $this->assertEquals($award * 4800000, $lines['service_award'], 'Tenure: ' . $years);
            }
        }
    }

    public function test_article_multipliers_and_basic_salary_leave_basis_match_confirmed_rules(): void
    {
        $calculator = new SeveranceCalculator();
        foreach (['52(1)' => 0.5, '55' => 2, '56' => 1.75] as $article => $multiplier) {
            $result = $calculator->calculate($this->input(['article' => $article]));
            $lines = array_column($result['lines'], 'amount', 'code');
            $this->assertEquals(9 * 4800000 * $multiplier, $lines['severance']);
            $this->assertEquals(1920000, $lines['leave']);
            $this->assertEquals(19200000, $lines['service_award']);
            $this->assertEquals(array_sum($lines), $result['total']);
        }
    }

    public function test_company_separation_thresholds_use_master_tenure_allowance_and_pkwt_has_no_two_digit_truncation(): void
    {
        $calculator = new SeveranceCalculator();
        foreach ([['50', 100000, 0], ['50', 150000, 1.5], ['50', 300000, 2.5], ['51', 100000, 0],
            ['51', 150000, 0.25], ['52(2)', 0, 0.25]] as [$article, $tenure, $factor]) {
            $input = $this->input(['article' => $article]); $input['salary']['tenure_allowance'] = $tenure;
            $lines = array_column($calculator->calculate($input)['lines'], 'amount', 'code');
            $this->assertEquals(4000000 * $factor, $lines['separation']);
        }
        $result = $calculator->calculate($this->input(['article' => '16']));
        $this->assertSame(120, $result['total_months']);
        $this->assertEquals(48000000, $result['total']);
        $this->assertCount(1, $result['lines']);
    }

    public function test_new_law_applies_from_october_28_and_uses_factors_for_each_reason(): void
    {
        $calculator = new SeveranceCalculator();
        $previous = $calculator->calculate($this->input());
        $this->assertSame('52(1)', $previous['article']);
        $this->assertSame(config('severance.rules_version'), $previous['rules_version']);
        $this->assertEquals(21600000, array_column($previous['lines'], 'amount', 'code')['severance']);

        foreach ([
            ['236(1)', '236(1)', 1, 1],
            ['236(2)', '236(2)', 2, 1],
            ['237', '237', 1, 1],
            ['238', '238', 1, 1.5],
            ['239', '239', 1, 1],
            ['240', '240', 1, 1],
            ['241(1)', '241(1)', 2, 1],
            ['52(1)', '244', 1, 1],
            ['245(4)', '245(4)', 0, 1],
            ['245(7)', '245(7)', 0, 1],
            ['246', '246', 2, 2],
            ['56', '247', 2, 1],
            ['249', '249', 2, 1],
        ] as [$submitted, $article, $severanceFactor, $awardFactor]) {
            $result = $calculator->calculate($this->input(['article' => $submitted, 'termination_date' => '2026-10-28']));
            $lines = array_column($result['lines'], 'amount', 'code');
            $this->assertSame($article, $result['article']);
            $this->assertSame(config('severance.current_rules_version'), $result['rules_version']);
            $this->assertEquals(43200000 * $severanceFactor, $lines['severance'] ?? 0);
            $this->assertEquals(19200000 * $awardFactor, $lines['service_award']);
            $this->assertEquals(1920000, $lines['leave']);
            $this->assertEquals(array_sum($lines), $result['total']);
        }
    }

    public function test_current_separation_keeps_the_monthly_wage_minimum_and_more_favorable_rights(): void
    {
        $calculator = new SeveranceCalculator();
        foreach ([
            ['241(2)', '241(2)', null, 4800000],
            ['51', '243(3)', null, 4800000],
            ['245(3)', '245(3)', null, 4800000],
            ['245(6)', '245(6)', null, 4800000],
            ['50', '242', null, 10000000],
            ['242', '242', 12000000, 12000000],
            ['242', '242', 1000000, 10000000],
        ] as [$submitted, $article, $policyAmount, $expected]) {
            $result = $calculator->calculate($this->input([
                'article' => $submitted,
                'termination_date' => '2026-10-28',
                'separation_policy_amount' => $policyAmount,
                'other_rights' => 250000,
            ]));
            $lines = array_column($result['lines'], 'amount', 'code');
            $this->assertSame($article, $result['article']);
            $this->assertEquals($expected, $lines['separation']);
            $this->assertEquals(250000, $lines['other_rights']);
            $this->assertEquals(array_sum($lines), $result['total']);
        }
    }

    public function test_current_pkwt_compensation_prorates_the_remaining_days(): void
    {
        $calculator = new SeveranceCalculator();
        $result = $calculator->calculate($this->input([
            'article' => '16',
            'calculation_start' => '2026-11-01',
            'termination_date' => '2026-12-15',
        ]));
        $this->assertSame('88', $result['article']);
        $this->assertSame(['compensation'], array_column($result['lines'], 'code'));
        $this->assertEquals(593548.39, $result['total']);
        $this->assertSame('B. TOTAL', (new SeveranceResultFormatter())->format($result)['total_label']);
    }

    public function test_missing_leave_invalid_money_and_invalid_dates_cannot_silently_become_zero(): void
    {
        foreach ([['leave_days' => null], ['leave_days' => -1], ['leave_days' => 367], ['return_fare' => '1,000'],
            ['termination_date' => '2015-01-01'], ['article' => '99'],
            ['article' => '16', 'calculation_start' => '2026-10-27'],
            ['article' => '88', 'calculation_start' => '2026-11-01', 'termination_date' => '2026-11-29'],
            ['article' => '40', 'termination_date' => '2026-10-28'],
            ['article' => '52(2)', 'termination_date' => '2026-10-28'],
            ['article' => '55', 'termination_date' => '2026-10-28'],
            ['article' => '244']] as $changes) {
            try {
                (new SeveranceCalculator())->calculate($this->input($changes));
                $this->fail('Invalid calculation was accepted: ' . json_encode($changes));
            } catch (ValidationException $exception) { $this->assertNotEmpty($exception->errors()); }
        }
        $zero = (new SeveranceCalculator())->calculate($this->input(['leave_days' => 0]));
        $this->assertEquals(0, array_column($zero['lines'], 'amount', 'code')['leave']);
    }

    public function test_master_sections_format_existing_results_without_changing_calculations(): void
    {
        foreach ([
            '52(1)' => ['A. PESANGON', 'B. PENGHARGAAN MASA KERJA', 'C. PENGGANTIAN HAK CUTI', 'D. ONGKOS PULANG', 'E. TOTAL'],
            '50' => ['A. UANG PISAH', 'C. PENGGANTIAN HAK CUTI', 'D. ONGKOS PULANG', 'E. TOTAL'],
            '16' => ['A. KOMPENSASI', 'B. TOTAL'],
        ] as $article => $labels) {
            $result = (new SeveranceCalculator())->calculate($this->input(['article' => (string) $article]));
            $snapshot = json_encode($result);
            $display = (new SeveranceResultFormatter())->format($result);
            $this->assertSame($labels, array_merge(array_column($display['lines'], 'label'), [$display['total_label']]));
            $this->assertSame($snapshot, json_encode($result));
            $this->assertSame($result['total'], $display['total']);
            foreach ($result['lines'] as $index => $line) {
                $this->assertSame($line['amount'], $display['lines'][$index]['amount']);
                $this->assertSame($line['formula'], $display['lines'][$index]['formula']);
            }
            $this->assertSame($display, (new SeveranceResultFormatter())->format($display));
        }
    }
}
