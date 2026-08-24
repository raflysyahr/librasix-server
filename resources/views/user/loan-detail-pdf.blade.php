<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }

        .ticket-card {
            max-width: 420px;
            margin: 0 auto;
            border: 1px solid #ddd;
            border-radius: 12px;
            overflow: hidden;
        }

        .ticket-header {
            background: linear-gradient(135deg, #d97706, #92400e);
            color: white;
            padding: 16px 20px;
        }

        .ticket-header h1 { font-size: 14px; font-weight: bold; margin: 0; }

        .book-info { padding: 20px; display: flex; gap: 16px; }
        .book-info img { width: 80px; height: 110px; object-fit: cover; }
        .book-info h2 { font-size: 15px; font-weight: bold; margin: 0 0 4px; }

        .divider { border-top: 2px dashed #ccc; margin: 0 20px; }

        .stub { padding: 16px 20px; }
        .grid { display: grid; grid-template-columns: 2fr 1fr; gap: 12px; }
        .label { font-size: 9px; text-transform: uppercase; letter-spacing: 0.05em; color: #888; }
        .value { font-size: 12px; font-weight: 600; }
        .overdue { color: #dc2626; }

        .barcode-section { text-align: center; border-top: 2px dashed #ccc; margin: 0 20px; padding: 16px; }
        .barcode-section code { font-size: 10px; letter-spacing: 0.2em; color: #888; }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-overdue { background: #fee2e2; color: #b91c1c; }
        .badge-active  { background: #d1fae5; color: #065f46; }
    </style>
</head>
<body>
<div class="ticket-card">

    {{-- HEADER --}}
    <div class="ticket-header">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h1>{{ __('loans_detail_title') }}</h1>
            <span class="status-badge {{ $loan->status === 'overdue' ? 'badge-overdue' : 'badge-active' }}">
                {{ $loan->status === 'overdue' ? __('loans_overdue_badge') : __('status_active') }}
            </span>
        </div>
    </div>

    {{-- OVERDUE BANNER --}}
    @if($loan->status === 'overdue')
    <div style="background:#fef2f2; padding:8px 20px; color:#b91c1c; font-size:11px; font-weight:bold;">
        {{ __('loans_overdue_badge') }} — Rp {{ number_format($loan->calculateFine(), 0, ',', '.') }}
    </div>
    @endif

    {{-- BOOK INFO --}}
    <div class="book-info">
        <img src="{{ $loan->book->cover_url }}" alt="{{ $loan->book->title }}">
        <div>
            <h2>{{ $loan->book->title }}</h2>
            <p style="margin:2px 0; color:#555;">{{ $loan->book->author->name }}</p>
            <p style="margin:2px 0; color:#888; font-size:10px;">
                {{ $loan->book->publisher->name ?? '' }} · {{ $loan->book->publish_year }}
            </p>
        </div>
    </div>

    <div class="divider"></div>

    {{-- STUB / META --}}
    <div class="stub">
        <div class="grid">
            <div>
                <p class="label">{{ __('loans_loan_code') }}</p>
                <code class="value">{{ $loan->loan_code }}</code>
            </div>
            <div>
                <p class="label">{{ __('loans_loan_date') }}</p>
                <p class="value">{{ $loan->loan_date->format('d M Y') }}</p>
            </div>
            <div>
                <p class="label">{{ __('loans_due_date') }}</p>
                <p class="value {{ $loan->status === 'overdue' ? 'overdue' : '' }}">
                    {{ $loan->due_date->format('d M Y') }}
                </p>
            </div>
            <div>
                @if($loan->status === 'overdue')
                    <p class="label overdue">{{ __('loans_fine_est') }}</p>
                    <p class="value overdue">Rp {{ number_format($loan->calculateFine(), 0, ',', '.') }}</p>
                @else
                    <p class="label">{{ __('loans_time_left') }}</p>
                    <p class="value" style="color:#059669;">{{ $loan->days_remaining }} {{ __('loans_days_left') }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- QR CODE --}}
    <div class="barcode-section">
        {!! QrCode::size(150)->backgroundColor(255,255,255)->color(0,0,0)->generate('https://laravel.com') !!}
        <br>
        <code>{{ $loan->loan_code }}</code>
    </div>

</div>
</body>
</html>
