<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('fine_report') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h1 { font-size: 18px; text-align: center; margin-bottom: 5px; }
        .subtitle { text-align: center; color: #666; margin-bottom: 20px; }
        .filters { background: #f5f5f5; padding: 10px; margin-bottom: 20px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #2c3e50; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .paid { background: #27ae60; color: white; padding: 3px 8px; border-radius: 3px; font-size: 10px; }
        .unpaid { background: #e74c3c; color: white; padding: 3px 8px; border-radius: 3px; font-size: 10px; }
        .footer { text-align: center; font-size: 10px; color: #666; margin-top: 30px; }
        .header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; }
        .logo { font-weight: bold; font-size: 14px; }
        .date { font-size: 10px; color: #666; text-align: right; }
        .summary { background: #f5f5f5; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .summary-grid { display: flex; gap: 30px; }
        .summary-item { text-align: center; }
        .summary-value { font-size: 18px; font-weight: bold; }
        .summary-label { font-size: 10px; color: #666; }
        .total { color: #2c3e50; }
        .paid-color { color: #27ae60; }
        .unpaid-color { color: #e74c3c; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">{{ __('fine_report') }}</div>
        <div class="date">
            {{ __('report_printed', ['date' => now()->format('d/m/Y H:i')]) }}
        </div>
    </div>

    <div class="summary">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-value total">Rp {{ number_format($totalFines, 0, ',', '.') }}</div>
                <div class="summary-label">{{ __('report_total_fines_summary') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-value paid-color">Rp {{ number_format($paidFines, 0, ',', '.') }}</div>
                <div class="summary-label">{{ __('report_paid_summary') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-value unpaid-color">Rp {{ number_format($unpaidFines, 0, ',', '.') }}</div>
                <div class="summary-label">{{ __('report_unpaid_summary') }}</div>
            </div>
        </div>
    </div>

    @if(isset($filters['paid']) || isset($filters['date_from']))
        <div class="filters">
            <strong>{{ __('report_filter') }}</strong>
            @if(isset($filters['paid'])) {{ __('report_filters_status', ['value' => $filters['paid'] === 'paid' ? __('report_status_paid') : __('report_status_unpaid')]) }} @endif
            @if(isset($filters['date_from']) && isset($filters['date_to']))
                {{ __('report_period', ['from' => $filters['date_from'], 'to' => $filters['date_to']]) }}
            @endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>{{ __('th_no') }}</th>
                <th>{{ __('report_user') }}</th>
                <th>{{ __('auth_email') }}</th>
                <th>{{ __('th_book') }}</th>
                <th>{{ __('th_loan_date') }}</th>
                <th>{{ __('th_return_date') }}</th>
                <th>{{ __('th_fine_amount') }}</th>
                <th>{{ __('th_status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($fines as $i => $fine)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $fine->user->name }}</td>
                    <td>{{ $fine->user->email }}</td>
                    <td>{{ $fine->book->title }}</td>
                    <td>{{ $fine->loan_date->format('d/m/Y') }}</td>
                    <td>{{ $fine->return_date ? $fine->return_date->format('d/m/Y') : '-' }}</td>
                    <td>Rp {{ number_format($fine->fine_amount, 0, ',', '.') }}</td>
                    <td>
                        @if($fine->fine_paid)
                            <span class="paid">{{ __('report_status_paid') }}</span>
                        @else
                            <span class="unpaid">{{ __('report_status_unpaid') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">{{ __('report_no_data', ['type' => 'fine']) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p style="text-align: right; font-weight: bold;">
        {{ __('report_total_fines', ['count' => $fines->count()]) }}
    </p>

    <div class="footer">
        {{ __('report_auto_footer') }}
    </div>
</body>
</html>