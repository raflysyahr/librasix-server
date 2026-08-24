<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('loan_report') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h1 { font-size: 18px; text-align: center; margin-bottom: 5px; }
        .subtitle { text-align: center; color: #666; margin-bottom: 20px; }
        .filters { background: #f5f5f5; padding: 10px; margin-bottom: 20px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #2c3e50; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .status { padding: 3px 8px; border-radius: 3px; font-size: 10px; }
        .status-pending { background: #f39c12; color: white; }
        .status-active { background: #3498db; color: white; }
        .status-overdue { background: #e74c3c; color: white; }
        .status-returned { background: #27ae60; color: white; }
        .footer { text-align: center; font-size: 10px; color: #666; margin-top: 30px; }
        .header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; }
        .logo { font-weight: bold; font-size: 14px; }
        .date { font-size: 10px; color: #666; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">{{ __('loan_report') }}</div>
        <div class="date">
           {{ __('report_printed', ['date' => now()->format('d/m/Y H:i')]) }}<br>
           @if(isset($filters['date_from']) && isset($filters['date_to']))
                {{ __('report_period', ['from' => $filters['date_from'], 'to' => $filters['date_to']]) }}
            @else
                {{ __('report_all_data') }}
            @endif
        </div>
    </div>

    @if(isset($filters['status']) && $filters['status'] !== 'all')
        <div class="filters">
            <strong>{{ __('report_filter') }}</strong> {{ __('report_filters_status', ['value' => ucfirst($filters['status'])]) }}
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
                <th>{{ __('th_due_date') }}</th>
                <th>{{ __('th_return_date') }}</th>
                <th>{{ __('th_status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loans as $i => $loan)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $loan->user->name }}</td>
                    <td>{{ $loan->user->email }}</td>
                    <td>{{ $loan->book->title }}</td>
                    <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                    <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                    <td>{{ $loan->return_date ? $loan->return_date->format('d/m/Y') : '-' }}</td>
                    <td>
                        <span class="status status-{{ $loan->status }}">
                            @switch($loan->status)
                                @case('pending') {{ __('status_pending') }} @break
                                @case('active') {{ __('status_active') }} @break
                                @case('overdue') {{ __('status_overdue') }} @break
                                @case('returned') {{ __('status_returned') }} @break
                                @case('cancelled') {{ __('report_cancelled') }} @break
                            @endswitch
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">{{ __('report_no_data', ['type' => 'loan']) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p style="text-align: right; font-weight: bold;">
        {{ __('report_total_loans', ['count' => $loans->count()]) }}
    </p>

    <div class="footer">
        {{ __('report_auto_footer') }}
    </div>
</body>
</html>
