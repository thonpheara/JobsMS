<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Job &amp; Internship Placement Report - {{ date('Y-m-d') }}</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Kantumruy+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', 'Kantumruy Pro', sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            background-color: #f8fafc;
            color: #0f172a;
            padding: 2rem;
            font-size: 12px;
            line-height: 1.5;
        }
        .report-card {
            max-width: 1020px;
            margin: 0 auto;
            background: #ffffff;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            transition: max-width 0.2s ease;
        }
        body.landscape .report-card {
            max-width: 1280px;
        }
        .header {
            text-align: center;
            padding-bottom: 1.25rem;
            margin-bottom: 1.25rem;
            position: relative;
            border-bottom: 1px solid #cbd5e1;
        }
        .header::after {
            content: '';
            display: block;
            position: absolute;
            left: 0;
            right: 0;
            bottom: 3px;
            height: 2.5px;
            background: linear-gradient(90deg, #059669 0%, #10b981 50%, #059669 100%);
        }
        .brand-lockup {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 12px 4px 5px;
            border-radius: 9999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            margin-bottom: 10px;
        }
        .brand-icon {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background-color: #059669;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
        }
        .brand-text {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
        }
        .brand-text span {
            color: #059669;
        }
        .university-name {
            font-size: 18px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #0f172a;
        }
        .office-name {
            font-size: 12.5px;
            color: #475569;
            font-weight: 600;
            margin-top: 3px;
        }
        .doc-title {
            font-size: 14.5px;
            font-weight: 800;
            margin-top: 10px;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .meta-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px 16px;
            font-size: 11px;
            color: #64748b;
            margin-bottom: 1.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .stat-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            text-align: center;
        }
        .stat-label {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
        }
        .stat-value {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 2px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 2rem;
        }
        thead {
            display: table-header-group;
        }
        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
            white-space: nowrap;
        }
        td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .nowrap {
            white-space: nowrap;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 9999px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-accepted {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .badge-rejected {
            background-color: #ffe4e6;
            color: #be123c;
            border: 1px solid #fecdd3;
        }
        .badge-pending {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .badge-progress {
            background-color: #e0e7ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
        }
        .badge-other {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .signature-section {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin-top: 3rem;
            padding-top: 1rem;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sig-box {
            font-size: 11px;
        }
        .sig-title {
            font-weight: 700;
            color: #334155;
            margin-bottom: 50px;
        }
        .sig-line {
            border-top: 1px dashed #94a3b8;
            margin: 0 20px 6px;
        }
        .sig-name {
            color: #0f172a;
            font-size: 11px;
            font-weight: 700;
        }
        .sig-role {
            color: #64748b;
            font-size: 10px;
        }
        .sig-date {
            color: #94a3b8;
            font-size: 9.5px;
            margin-top: 4px;
        }
        .doc-footer {
            margin-top: 2rem;
            padding-top: 0.75rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #94a3b8;
        }
        tfoot td {
            background-color: #f1f5f9 !important;
            font-weight: 700;
            color: #0f172a;
            border-top: 2px solid #cbd5e1;
        }
        .print-toolbar {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #ffffff;
            padding: 10px 14px;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgb(0 0 0 / 0.2);
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 100;
        }
        .btn-print {
            background: #059669;
            color: #ffffff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-print:hover {
            background: #047857;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 7px 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-secondary:hover {
            background: #f8fafc;
        }
        .btn-close {
            background: #f1f5f9;
            color: #475569;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-close:hover {
            background: #e2e8f0;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .report-card {
                box-shadow: none;
                padding: 0;
                max-width: 100% !important;
            }
            .print-toolbar {
                display: none !important;
            }
        }
    </style>
    <style id="page-orientation-style">
        @page {
            size: A4 portrait;
            margin: 1.5cm;
        }
    </style>
</head>
<body>

    <!-- Floating Print Controls -->
    <div class="print-toolbar">
        <button type="button" class="btn-secondary" id="btn-toggle-orientation" onclick="toggleOrientation()" title="Switch A4 Portrait / Landscape">
            <i class="fa-solid fa-arrows-left-right"></i>
            <span id="orientation-label">Portrait</span>
        </button>
        <a href="{{ route('admin.reports.exportCsv', request()->query()) }}" class="btn-secondary">
            <i class="fa-solid fa-file-excel" style="color: #059669;"></i>
            <span>CSV</span>
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Document
        </button>
        <button type="button" class="btn-close" onclick="window.close()">
            Close
        </button>
    </div>

    <div class="report-card">
        <!-- University Header -->
        <div class="header">
            <div class="brand-lockup">
                <span class="brand-icon">
                    <i class="fa-solid fa-briefcase"></i>
                </span>
                <span class="brand-text">Job<span>MS</span></span>
            </div>
            <div class="university-name">University of South-East Asia (USEA)</div>
            <div class="office-name">Faculty of Science and Technology • Office of Career &amp; Internship Placement • JobMS Portal</div>
            <div class="doc-title">Official Job &amp; Internship Placement Report</div>
        </div>

        <!-- Meta Bar -->
        <div class="meta-bar">
            <div>
                <strong>Generated On:</strong> {{ now()->format('F d, Y - h:i A') }}
            </div>
            <div>
                <strong>Scope / Filter:</strong>
                Status: {{ $status === 'all' ? 'All' : ucfirst(str_replace('_', ' ', $status)) }}
                @if(($opportunityType ?? 'all') !== 'all')
                    • Type: {{ ucfirst(str_replace('_', ' ', $opportunityType)) }}
                @endif
                • Company: {{ $selectedCompanyName ?? 'All Companies' }}
                • Dept: {{ $department === 'all' ? 'All' : $department }}
                @if(($major ?? 'all') !== 'all')
                    • Major: {{ $major }}
                @endif
                @if(($cohort ?? 'all') !== 'all')
                    • Cohort: {{ $cohort }}
                @endif
                • Year: {{ $year === 'all' ? 'All Years' : $year }}
                @if(!empty($dateFrom) || !empty($dateTo))
                    • Range: {{ $dateFrom ?: 'Start' }} to {{ $dateTo ?: 'Now' }}
                @endif
                @if(!empty($search))
                    • Search: "{{ $search }}"
                @endif
            </div>
            <div>
                <strong>Document ID:</strong> JMS-REP-{{ date('Ymd-His') }}
            </div>
        </div>

        <!-- Summary KPIs -->
        <div class="stats-summary">
            <div class="stat-box">
                <div class="stat-label">Total Applications Evaluated</div>
                <div class="stat-value">{{ number_format($totalApplications) }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Confirmed Placements (Accepted)</div>
                <div class="stat-value" style="color: #047857;">{{ number_format($totalAccepted) }}</div>
                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">{{ number_format($uniqueStudentsPlaced ?? 0) }} unique {{ \Illuminate\Support\Str::plural('student', $uniqueStudentsPlaced ?? 0) }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Placement Success Rate</div>
                <div class="stat-value">{{ $placementRate }}%</div>
            </div>
        </div>

        <!-- Report Table -->
        <table>
            <thead>
                <tr>
                    <th style="width: 30px; text-align: center;">#</th>
                    <th>Student Details</th>
                    <th>Academic Program</th>
                    <th>Company</th>
                    <th>Job Position</th>
                    <th>Stipend</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $index => $app)
                    @php
                        $student = $app->studentProfile;
                        $user = $student?->user;
                        $post = $app->internshipPost;
                        $rowCompany = $post?->companyProfile;

                        $oppLabel = match ($post?->opportunity_type ?? 'internship') {
                            'full_time' => 'Full-Time',
                            'part_time' => 'Part-Time',
                            'contract'  => 'Contract',
                            default     => 'Internship',
                        };

                        $badgeClass = match ($app->status) {
                            'accepted'                    => 'badge-accepted',
                            'rejected'                    => 'badge-rejected',
                            'pending', 'under_review'     => 'badge-pending',
                            'shortlisted', 'interviewed'  => 'badge-progress',
                            default                       => 'badge-other',
                        };
                    @endphp
                    <tr>
                        <td style="text-align: center; font-weight: 700;">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $user?->name ?? 'N/A' }}</strong><br>
                            <span style="color: #64748b; font-size: 10px;">{{ $user?->email }}</span>
                        </td>
                        <td>
                            <strong>{{ $student?->student_id_number ?: 'ID: N/A' }}</strong><br>
                            <span>{{ $student?->major ?: 'N/A' }}</span><br>
                            <span style="color: #64748b; font-size: 10px;">GPA: {{ $student?->gpa !== null ? number_format($student->gpa, 2) : 'N/A' }}</span>
                        </td>
                        <td>
                            <strong>{{ $rowCompany?->company_name ?? 'N/A' }}</strong><br>
                            <span style="color: #64748b; font-size: 10px;">{{ $rowCompany?->location ?: 'N/A' }}</span>
                        </td>
                        <td>
                            <strong>{{ $post?->title }}</strong><br>
                            <span style="color: #64748b; font-size: 10px;">
                                {{ $oppLabel }}@if($post?->category) • {{ $post->category }}@endif
                            </span>
                        </td>
                        <td class="nowrap">
                            {{ $post?->stipend ? '$' . number_format($post->stipend, 0) . '/mo' : 'Standard' }}
                        </td>
                        <td class="nowrap">
                            <span class="badge {{ $badgeClass }}">
                                {{ ucfirst(str_replace('_', ' ', $app->status)) }}
                            </span>
                        </td>
                        <td class="nowrap">
                            {{ $app->applied_at ? $app->applied_at->format('Y-m-d') : ($app->created_at ? $app->created_at->format('Y-m-d') : 'N/A') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2rem; color: #64748b;">
                            No placement records match the specified criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($applications->isNotEmpty())
                @php
                    $stipends = $applications
                        ->map(fn ($a) => $a->internshipPost?->stipend)
                        ->filter(fn ($v) => $v !== null && $v > 0);
                    $avgStipend = $stipends->isNotEmpty() ? round($stipends->avg(), 0) : null;
                @endphp
                <tfoot>
                    <tr>
                        <td colspan="5" style="text-align: right;">
                            Summary ({{ $applications->count() }} {{ \Illuminate\Support\Str::plural('record', $applications->count()) }})
                        </td>
                        <td class="nowrap" style="color: #047857;">
                            {{ $avgStipend !== null ? 'Avg: $' . number_format($avgStipend, 0) . '/mo' : 'N/A' }}
                        </td>
                        <td colspan="2" class="nowrap" style="text-align: right; color: #475569; font-weight: 600;">
                            Accepted: {{ $totalAccepted }} / {{ $totalApplications }} ({{ $placementRate }}%)
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <!-- Signature Section -->
        <div class="signature-section">
            <div class="sig-box">
                <div class="sig-title">Prepared By (Admin)</div>
                <div class="sig-line"></div>
                <div class="sig-name">{{ Auth::user()?->name ?? 'System Administrator' }}</div>
                <div class="sig-role">Career &amp; Internship Placement Admin</div>
                <div class="sig-date">Date: {{ now()->format('d / m / Y') }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-title">Verified By</div>
                <div class="sig-line"></div>
                <div class="sig-name">&nbsp;</div>
                <div class="sig-role">Head of Academic Department</div>
                <div class="sig-date">Date: ____ / ____ / {{ now()->format('Y') }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-title">Approved By</div>
                <div class="sig-line"></div>
                <div class="sig-name">&nbsp;</div>
                <div class="sig-role">Dean / Faculty Director</div>
                <div class="sig-date">Date: ____ / ____ / {{ now()->format('Y') }}</div>
            </div>
        </div>

        <!-- Document Footer -->
        <div class="doc-footer">
            <span>Generated by JobMS • Confidential Placement Record</span>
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
