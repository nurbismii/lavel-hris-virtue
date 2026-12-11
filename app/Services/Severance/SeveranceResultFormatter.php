<?php

namespace App\Services\Severance;

class SeveranceResultFormatter
{
    private const LABELS = [
        'severance' => 'A. PESANGON',
        'separation' => 'A. UANG PISAH',
        'compensation' => 'A. KOMPENSASI',
        'service_award' => 'B. PENGHARGAAN MASA KERJA',
        'leave' => 'C. PENGGANTIAN HAK CUTI',
        'return_fare' => 'D. ONGKOS PULANG',
        'other_rights' => 'PENGGANTIAN HAK LAIN',
    ];

    public function format(array $result): array
    {
        foreach ($result['lines'] as $index => $line) {
            $result['lines'][$index]['label'] = self::LABELS[$line['code']] ?? $line['label'];
        }
        $result['total_label'] = in_array('compensation', array_column($result['lines'], 'code'), true) ? 'B. TOTAL' : 'E. TOTAL';
        return $result;
    }
}
