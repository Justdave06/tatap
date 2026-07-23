<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tatap Report - {{ $period }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; color: #111; background: #fff; padding: 40px; }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 24px; font-weight: 700; color: #0A5C5A; }
        .header p { font-size: 14px; color: #666; margin-top: 4px; }
        .period { display: inline-block; background: #f3f4f6; padding: 4px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; color: #374151; margin-top: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 32px; }
        th { text-align: left; padding: 12px 16px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; background: #f9fafb; border-bottom: 2px solid #e5e7eb; }
        td { padding: 14px 16px; font-size: 14px; border-bottom: 1px solid #f3f4f6; }
        .value { font-weight: 700; font-variant-numeric: tabular-nums; }
        .label { color: #6b7280; }
        .footer { margin-top: 48px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 11px; color: #9ca3af; text-align: center; }
        @media print {
            body { padding: 20px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Tatap Financial Report</h1>
        <p>Monthly net worth & wallet summary</p>
        <div class="period">{{ $period }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Metric</th>
                <th>Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="label">Total Users</td>
                <td class="value">{{ $total_users }}</td>
            </tr>
            <tr>
                <td class="label">Total Wallet Balance</td>
                <td class="value">₱{{ $total_wallet_balance }}</td>
            </tr>
            <tr>
                <td class="label">Net Worth (2% Processing Fee)</td>
                <td class="value">₱{{ $net_worth }}</td>
            </tr>
            <tr>
                <td class="label">Generated At</td>
                <td class="value">{{ $generated_at }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Tatap &mdash; Generated on {{ $generated_at }}
    </div>

    <div class="no-print" style="text-align:center;margin-top:32px;">
        <button onclick="window.print()" style="padding:10px 28px;font-size:14px;font-weight:600;background:#0A5C5A;color:#fff;border:none;border-radius:8px;cursor:pointer;">Print / Save as PDF</button>
    </div>
</body>
</html>
