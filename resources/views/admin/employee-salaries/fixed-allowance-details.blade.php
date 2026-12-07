@if(!empty($fixedAllowances))
    <details class="mt-2">
        <summary>Rincian tunjangan tetap</summary>
        <ul class="small mb-0 ps-3">
            @foreach($fixedAllowances as $column => $amount)
                <li>{{ \App\Services\Payroll\PayrollInputs::PAY_FIELDS[$column] ?? $column }} · Rp {{ number_format($amount, 0, ',', '.') }}</li>
            @endforeach
        </ul>
    </details>
@endif
