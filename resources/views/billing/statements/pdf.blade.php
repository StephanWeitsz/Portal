<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $statement->statement_number }}</title>
    <style>
        body { color: #172033; font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; line-height: 1.45; margin: 30px; }
        h1, h2, h3, p { margin: 0; }
        .header { border-bottom: 2px solid #26364f; display: table; margin-bottom: 24px; padding-bottom: 16px; width: 100%; }
        .header > div { display: table-cell; vertical-align: top; width: 50%; }
        .right, .number { text-align: right; }
        .muted { color: #667085; }
        .account { margin-bottom: 22px; }
        table { border-collapse: collapse; margin-top: 10px; width: 100%; }
        th { background: #eef2f7; color: #26364f; font-weight: 700; text-align: left; }
        th, td { border-bottom: 1px solid #d8dee8; padding: 8px; }
        .totals { margin-left: auto; margin-top: 18px; width: 330px; }
        .totals td { border: 0; padding: 5px 8px; }
        .closing { border-top: 2px solid #26364f !important; font-size: 14px; font-weight: 700; }
        .aging { margin-top: 26px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Statement</h1>
            <p class="muted">{{ config('app.name') }}</p>
        </div>
        <div class="right">
            <p><strong>{{ $statement->statement_number }}</strong></p>
            <p>{{ $statement->period_start->format('d M Y') }} to {{ $statement->period_end->format('d M Y') }}</p>
            <p class="muted">Generated {{ optional($statement->generated_at)->format('d M Y') }}</p>
        </div>
    </div>

    <div class="account">
        <h2>{{ $statement->account->owner_name }}</h2>
        <p>Account {{ $statement->account->account_number }}</p>
        @if ($statement->account->property_reference)
            <p>{{ $statement->account->property_reference }}</p>
        @endif
        @if ($statement->account->owner_email)
            <p class="muted">{{ $statement->account->owner_email }}</p>
        @endif
    </div>

    <h3>Transactions</h3>
    <table>
        <thead>
            <tr><th>Date</th><th>Description</th><th class="number">Debit</th><th class="number">Credit</th></tr>
        </thead>
        <tbody>
            @forelse ($statement->transactions ?? [] as $transaction)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($transaction['date'])->format('d M Y') }}</td>
                    <td>{{ $transaction['description'] }}</td>
                    <td class="number">{{ number_format((float) $transaction['debit'], 2) }}</td>
                    <td class="number">{{ number_format((float) $transaction['credit'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No transactions for this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Opening balance</td><td class="number">{{ number_format((float) $statement->opening_balance, 2) }}</td></tr>
        <tr><td>Charges</td><td class="number">{{ number_format((float) $statement->charges_total, 2) }}</td></tr>
        <tr><td>Payments</td><td class="number">{{ number_format((float) $statement->payments_total, 2) }}</td></tr>
        <tr><td class="closing">Closing balance</td><td class="number closing">{{ number_format((float) $statement->closing_balance, 2) }}</td></tr>
    </table>

    <div class="aging">
        <h3>Account Aging</h3>
        <table>
            <thead>
                <tr><th>Current</th><th>1-30 days</th><th>31-60 days</th><th>61-90 days</th><th>120+ days</th><th class="number">Total</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ number_format((float) data_get($statement->aging, 'current', 0), 2) }}</td>
                    <td>{{ number_format((float) data_get($statement->aging, 'days_30', 0), 2) }}</td>
                    <td>{{ number_format((float) data_get($statement->aging, 'days_60', 0), 2) }}</td>
                    <td>{{ number_format((float) data_get($statement->aging, 'days_90', 0), 2) }}</td>
                    <td>{{ number_format((float) data_get($statement->aging, 'days_120_plus', 0), 2) }}</td>
                    <td class="number">{{ number_format((float) data_get($statement->aging, 'total', 0), 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
