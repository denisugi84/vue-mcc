<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>MSAO Report</title>
    <style>
        @page {
            size: landscape;
            margin: 15mm;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #2c3e50;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid {{ $primaryColor }};
        }
        .header h1 {
            color: {{ $primaryColor }};
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header .subtitle {
            color: #546e7a;
            font-size: 12px;
            font-weight: 500;
        }
        .meta-info {
            margin-bottom: 15px;
            font-size: 9px;
            color: #607d8b;
            background-color: #eceff1;
            padding: 8px 12px;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background-color: {{ $primaryColor }};
            color: white;
            padding: 8px 5px;
            text-align: left;
            font-size: 9px;
            font-weight: 600;
        }
        td {
            padding: 6px 5px;
            border-bottom: 1px solid #cfd8dc;
            font-size: 9px;
        }
        tr:nth-child(even) {
            background-color: #f5f7fa;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: 600;
        }
        .badge-info { background-color: #1976d2; color: white; }
        .badge-warning { background-color: #fb8c00; color: white; }
        .badge-success { background-color: #388e3c; color: white; }
        .badge-error { background-color: #d32f2f; color: white; }
        .badge-secondary { background-color: #616161; color: white; }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #78909c;
            padding: 10px;
            border-top: 2px solid #b0bec5;
            background-color: #fafafa;
        }
        .page-number:after {
            content: "Page " counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>MSAO Report</h1>
        <div class="subtitle">Maintenance Support - MCC CGK</div>
    </div>

    <div class="meta-info">
        <strong>Generated:</strong> {{ $generatedAt }} | <strong>Total Records:</strong> {{ $msaos->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 9%;">MSAO #</th>
                <th style="width: 7%;">AC TYPE</th>
                <th style="width: 9%;">AC REG</th>
                <th style="width: 20%;">SUBJECT</th>
                <th style="width: 9%;">CUSTOMER</th>
                <th style="width: 6%;">CATEGORY</th>
                <th style="width: 9%;">CREATED BY</th>
                <th style="width: 8%;">CREATE DATE</th>
                <th style="width: 8%;">CLOSE DATE</th>
                <th style="width: 8%;">STATUS</th>
                <th style="width: 7%;">DFP</th>
            </tr>
        </thead>
        <tbody>
            @foreach($msaos as $msao)
            <tr>
                <td>{{ $msao->msao_number }}</td>
                <td>{{ $msao->aircraft->type ?? '-' }}</td>
                <td>{{ $msao->aircraft->registration ?? '-' }}</td>
                <td>{{ \Str::limit($msao->description, 55) }}</td>
                <td>{{ $msao->aircraft->customer->name ?? '-' }}</td>
                <td>
                    @if($msao->category)
                        {{ $msao->category->code }}
                    @else
                        -
                    @endif
                </td>
                <td>{{ $msao->creator->username ?? '-' }}</td>
                <td>{{ $msao->create_date ? \Carbon\Carbon::parse($msao->create_date)->format('d M Y') : '-' }}</td>
                <td>{{ $msao->close_date ? \Carbon\Carbon::parse($msao->close_date)->format('d M Y') : '-' }}</td>
                <td>
                    @php
                        $status = strtolower($msao->status->description ?? '');
                        $badgeClass = 'badge-secondary';
                        if ($status === 'open') $badgeClass = 'badge-info';
                        if ($status === 'progress') $badgeClass = 'badge-warning';
                        if ($status === 'waiting dfp') $badgeClass = 'badge-warning';
                        if ($status === 'closed') $badgeClass = 'badge-success';
                        if ($status === 'cancel') $badgeClass = 'badge-error';
                    @endphp
                    <span class="badge {{ $badgeClass }}">{{ strtoupper($msao->status->description ?? '-') }}</span>
                </td>
                <td style="font-size: 8px; text-align: center;">
                    @if($msao->dfp_path)
                        <span class="badge badge-success">Avail</span>
                    @else
                        <span class="badge badge-secondary">-</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <div>© 2025 Maintenance Support - MCC CGK | <span class="page-number"></span></div>
    </div>
</body>
</html>
