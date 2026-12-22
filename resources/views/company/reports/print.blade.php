<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hiring Report — {{ $company?->company_name ?? 'Company' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Kantumruy+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', 'Kantumruy Pro', sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { background: #f8fafc; color: #0f172a; padding: 2rem; font-size: 12px; line-height: 1.5; }
        .report-card { max-width: 1020px; margin: 0 auto; background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); transition: max-width 0.2s ease; }
        body.landscape .report-card { max-width: 1280px; }
        .header { text-align: center; padding-bottom: 1.25rem; margin-bottom: 1.25rem; position: relative; border-bottom: 1px solid #cbd5e1; }
        .header::after { content: ''; display: block; position: absolute; left: 0; right: 0; bottom: 3px; height: 2.5px; background: linear-gradient(90deg, #059669 0%, #10b981 50%, #059669 100%); }
        .brand-lockup { display: inline-flex; align-items: center; gap: 8px; padding: 4px 12px 4px 5px; border-radius: 9999px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 10px; }
        .brand-icon { width: 24px; height: 24px; border-radius: 7px; background: #059669; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; }
        .brand-text { font-size: 13px; font-weight: 800; letter-spacing: -0.02em; color: #0f172a; }
        .brand-text span { color: #059669; }
        .company-name { font-size: 18px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #0f172a; }
        .office-name { font-size: 12px; color: #475569; font-weight: 600; margin-top: 3px; }
        .doc-title { font-size: 15px; font-weight: 800; color: #065f46; margin-top: 8px; }
        .meta-bar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; font-size: 11px; color: #475569; background: #f8fafc; padding: 10px 14px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
        .stats-summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 1.5rem; }
        .stat-box { border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; background: #f8fafc; }
        .stat-label { font-size: 10.5px; color: #64748b; font-weight: 700; text-transform: uppercase; }
        .stat-value { font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        .stat-sub { font-size: 10px; color: #64748b; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #e2e8f0; padding: 8px 10px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: 700; color: #334155; text-transform: uppercase; font-size: 10px; }
        tfoot td { background: #f1f5f9 !important; font-weight: 700; color: #0f172a; border-top: 2px solid #cbd5e1; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: 700; border: 1px solid transparent; }
        .badge-accepted { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .badge-shortlisted, .badge-offered { background: #eef2ff; color: #4338ca; border-color: #c7d2fe; }
        .badge-interviewed { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .badge-pending, .badge-under_review { background: #f0f9ff; color: #0369a1; border-color: #bae6fd; }
        .badge-rejected, .badge-declined { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
        .badge-withdrawn { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .signature-section { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; margin-top: 2.5rem; padding-top: 1.25rem; border-top: 1px dashed #cbd5e1; page-break-inside: avoid; }
        .sig-box { text-align: center; font-size: 11px; }
        .sig-title { font-weight: 700; color: #334155; text-transform: uppercase; font-size: 10px; letter-spacing: 0.04em; }
        .sig-line { height: 42px; border-bottom: 1px solid #94a3b8; margin: 0 12px 6px; }
        .sig-name { font-weight: 800; color: #0f172a; }
        .sig-role { color: #64748b; font-size: 10px; }
        .sig-date { color: #64748b; font-size: 10px; margin-top: 2px; }
        .doc-footer { margin-top: 1.5rem; padding-top: 10px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; font-size: 10px; color: #94a3b8; }
        .print-toolbar { position: fixed; bottom: 20px; right: 20px; background: #ffffff; padding: 10px 14px; border-radius: 12px; box-shadow: 0 10px 25px -5px rgb(0 0 0 / 0.2); border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px; z-index: 100; }
        .btn-secondary { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-secondary:hover { background: #f8fafc; }
        .btn-print { background: #059669; color: #fff; border: none; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        .btn-print:hover { background: #047857; }
        .btn-close { background: #f1f5f9; color: #475569; border: none; padding: 8px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-close:hover { background: #e2e8f0; }
        @media print { body { background: #fff; padding: 0; } .report-card { box-shadow: none; padding: 0; max-width: 100% !important; } .print-toolbar { display: none !important; } }
    </style>
    <style id="page-orientation-style">
        @page { size: A4 portrait; margin: 1.5cm; }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button type="button" class="btn-secondary" onclick="toggleOrientation()" title="Switch A4 Portrait / Landscape">
            <i class="fa-solid fa-arrows-left-right"></i>
            <span id="orientation-label">Portrait</span>
        </button>
        <a href="{{ route('company.reports.exportCsv', request()->query()) }}" class="btn-secondary">
            <i class="fa-solid fa-file-excel" style="color: #059669;"></i>
            <span>CSV</span>
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Document
        </button>
        <button type="button" class="btn-close" onclick="window.close()">Close</button>
    </div>

    <div class="report-card">
        <div class="header">
            <div class="brand-lockup">
                <span class="brand-icon"><i class="fa-solid fa-briefcase"></i></span>
                <span class="brand-text">Job<span>MS</span></span>
            </div>
            <div class="company-name">{{ $company?->company_name ?? 'Host Company' }}</div>
            <div class="office-name">{{ $company?->industry ?: 'Industry Partner' }} • {{ $company?->location ?: 'Cambodia' }} • JobMS Portal</div>
            <div class="doc-title">Official Candidate Hiring &amp; Pipeline Report</div>
        </div>

        <div class="meta-bar">
            <div><strong>Generated On:</strong> {{ now()->format('F d, Y - h:i A') }}</div>
            <div>
                <strong>Scope:</strong>
                {{ $selectedPostTitle }}
                @if (($opportunityType ?? 'all') !== 'all')
                    • Type: {{ ucfirst(str_replace('_', ' ', $opportunityType)) }}
                @endif
                @if ($status !== 'all')
                    • Status: {{ ucfirst(str_replace('_', ' ', $status)) }}
                @endif
                @if (($major ?? 'all') !== 'all')
                    • Major: {{ $major }}
                @endif
                @if ($dateFrom || $dateTo)
                    • Range: {{ $dateFrom ?: 'Start' }} to {{ $dateTo ?: 'Now' }}
                @endif
            </div>
            <div><strong>Document ID:</strong> JMS-CMP-{{ date('Ymd-His') }}</div>
        </div>

        <div class="stats-summary">
            <div class="stat-box">
                <div class="stat-label">Filtered Applicants</div>
                <div class="stat-value">{{ number_format($totalFiltered) }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Shortlisted / Interview</div>
                <div class="stat-value" style="color: #4338ca;">{{ number_format($shortlistedFiltered) }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Hired / Accepted</div>
                <div class="stat-value" style="color: #047857;">{{ number_format($acceptedFiltered) }}</div>
                <div class="stat-sub">{{ number_format($uniqueHiredFiltered ?? 0) }} unique {{ \Illuminate\Support\Str::plural('candidate', $uniqueHiredFiltered ?? 0) }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Hire Conversion</div>
                <div class="stat-value">{{ $hireRate }}%</div>
                <div class="stat-sub">{{ $status === 'all' ? 'Excl. withdrawn' : 'Filtered status' }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Candidate</th>
                    <th>Major / GPA</th>
                    <th>Applied Position</th>
                    <th>Status</th>
                    <th>Interview</th>
                    <th>Applied Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $idx => $app)
                    @php
                        $interview = $app->interview;
                        $badgeClass = 'badge-' . ($app->status ?? 'pending');
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $app->studentProfile?->user?->name ?? 'N/A' }}</strong><br>
                            <span style="color: #64748b; font-size: 10px;">{{ $app->studentProfile?->user?->email }}</span>
                        </td>
                        <td>
                            {{ $app->studentProfile?->major ?: 'N/A' }}<br>
                            <span style="color: #64748b; font-size: 10px;">GPA: {{ $app->studentProfile?->gpa !== null ? number_format((float) $app->studentProfile->gpa, 2) : 'N/A' }}</span>
                        </td>
                        <td>
                            <strong>{{ $app->internshipPost?->title ?? 'N/A' }}</strong>
                            @if ($app->offer_salary !== null)
                                <br><span style="color: #047857; font-size: 10px; font-weight: 600;">Offer: ${{ number_format((float) $app->offer_salary, 0) }}/mo</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ ucfirst(str_replace('_', ' ', $app->status)) }}</span>
                        </td>
                        <td>
                            @if ($interview)
                                <strong>{{ \Carbon\Carbon::parse($interview->scheduled_at)->format('M d, h:i A') }}</strong><br>
                                <span style="color: #64748b; font-size: 10px;">{{ ucfirst(str_replace('_', ' ', $interview->status)) }}</span>
                            @else
                                <span style="color: #94a3b8;">—</span>
                            @endif
                        </td>
                        <td>{{ $app->applied_at ? \Carbon\Carbon::parse($app->applied_at)->format('M d, Y') : ($app->created_at ? $app->created_at->format('M d, Y') : 'N/A') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: #64748b;">No records found for this filter.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($applications->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right;">Summary ({{ $applications->count() }} {{ \Illuminate\Support\Str::plural('record', $applications->count()) }})</td>
                        <td colspan="3" style="text-align: right; color: #475569;">Hired: {{ $acceptedFiltered }} / {{ $totalFiltered }} ({{ $hireRate }}%)</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="signature-section">
            <div class="sig-box">
                <div class="sig-title">Prepared By</div>
                <div class="sig-line"></div>
                <div class="sig-name">{{ Auth::user()?->name ?? 'Company Representative' }}</div>
                <div class="sig-role">Recruitment Coordinator</div>
                <div class="sig-date">Date: {{ now()->format('d / m / Y') }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-title">Reviewed By</div>
                <div class="sig-line"></div>
                <div class="sig-name">&nbsp;</div>
                <div class="sig-role">HR Manager</div>
                <div class="sig-date">Date: ____ / ____ / {{ now()->format('Y') }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-title">Approved By</div>
                <div class="sig-line"></div>
                <div class="sig-name">&nbsp;</div>
                <div class="sig-role">Managing Director</div>
                <div class="sig-date">Date: ____ / ____ / {{ now()->format('Y') }}</div>
            </div>
        </div>

        <div class="doc-footer">
            <span>Generated by JobMS • Confidential Company Hiring Record</span>
            <span>Timezone: Asia/Phnom_Penh (UTC+7)</span>
        </div>
    </div>

    <script>
        let isLandscape = false;
        function toggleOrientation() {
            isLandscape = !isLandscape;
            document.body.classList.toggle('landscape', isLandscape);
            document.getElementById('orientation-label').textContent = isLandscape ? 'Landscape' : 'Portrait';
            document.getElementById('page-orientation-style').textContent =
                `@page { size: A4 ${isLandscape ? 'landscape' : 'portrait'}; margin: 1.5cm; }`;
        }
    </script>
</body>
</html>
