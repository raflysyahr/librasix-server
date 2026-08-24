<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('book_report') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h1 { font-size: 18px; text-align: center; margin-bottom: 5px; }
        .subtitle { text-align: center; color: #666; margin-bottom: 20px; }
        .filters { background: #f5f5f5; padding: 10px; margin-bottom: 20px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #2c3e50; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .risk { padding: 3px 8px; border-radius: 3px; font-size: 10px; }
        .risk-low { background: #27ae60; color: white; }
        .risk-medium { background: #f39c12; color: white; }
        .risk-high { background: #e74c3c; color: white; }
        .available { color: #27ae60; }
        .unavailable { color: #e74c3c; }
        .footer { text-align: center; font-size: 10px; color: #666; margin-top: 30px; }
        .header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; }
        .logo { font-weight: bold; font-size: 14px; }
        .date { font-size: 10px; color: #666; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">{{ __('book_report') }}</div>
        <div class="date">
            {{ __('report_printed', ['date' => now()->format('d/m/Y H:i')]) }}
        </div>
    </div>

    @if(isset($filters['risk']) || isset($filters['category']))
        <div class="filters">
            <strong>{{ __('report_filter') }}</strong>
            @if(isset($filters['risk'])) {{ __('report_filters_risk', ['value' => ucfirst($filters['risk'])]) }} @endif
            @if(isset($filters['category'])) {{ __('report_filters_category', ['value' => $filters['category']]) }} @endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>{{ __('th_no') }}</th>
                <th>{{ __('th_title') }}</th>
                <th>{{ __('th_isbn') }}</th>
                <th>{{ __('author') }}</th>
                <th>{{ __('publisher') }}</th>
                <th>{{ __('category') }}</th>
                <th>{{ __('th_stock') }}</th>
                <th>{{ __('th_available') }}</th>
                <th>{{ __('th_risk') }}</th>
                <th>{{ __('th_fine_per_day') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($books as $i => $book)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $book->title }}</td>
                    <td>{{ $book->isbn ?? '-' }}</td>
                    <td>{{ $book->author->name ?? '-' }}</td>
                    <td>{{ $book->publisher->name ?? '-' }}</td>
                    <td>{{ $book->category->name ?? '-' }}</td>
                    <td>{{ $book->stock }}</td>
                    <td class="{{ $book->available_stock > 0 ? 'available' : 'unavailable' }}">
                        {{ $book->available_stock }}
                    </td>
                    <td>
                        <span class="risk risk-{{ $book->risk_level }}">
                            {{ $book->risk_label }}
                        </span>
                    </td>
                    <td>Rp {{ number_format($book->late_fee_per_day, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center;">{{ __('report_no_data', ['type' => 'book']) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p style="text-align: right; font-weight: bold;">
        {{ __('report_total_books', ['count' => $books->count()]) }}
    </p>

    <div class="footer">
        {{ __('report_auto_footer') }}
    </div>
</body>
</html>