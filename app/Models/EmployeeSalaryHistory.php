<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeSalaryHistory extends Model
{
    public const FIXED_PAYROLL_COMPONENTS = [
        'L' => 'tunjangan_pengawas',
        'M' => 'tunjangan_transport_pulsa',
        'O' => 'tunjangan_jabatan_c',
        'U' => 'tunjangan_fungsional',
        'V' => 'tunjangan_lapangan',
    ];

    protected $guarded = [];

    protected $casts = [
        'effective_from' => 'date:Y-m-d',
        'basic_salary' => 'decimal:2',
        'fixed_allowance' => 'decimal:2',
        'non_fixed_allowance' => 'decimal:2',
        'fixed_allowance_components' => 'array',
        'approved_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_nik', 'nik');
    }
}
