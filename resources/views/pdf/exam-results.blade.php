<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Results - {{ $title }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Header / Masthead */
        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header table {
            width: 100%;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .subtitle {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }
        .meta-text {
            text-align: right;
            font-size: 11px;
            color: #64748b;
        }

        /* Stat Cards Table */
        .stats-table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: separate;
            border-spacing: 10px 0;
        }
        .stat-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px;
            text-align: center;
        }
        .stat-number {
            font-size: 16px;
            font-weight: bold;
            color: #1e293b;
        }
        .stat-label {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* Results Data Table */
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .results-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
            padding: 8px 10px;
            text-align: left;
        }
        .results-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }
        .results-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-pass {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-fail {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        /* Footer & Signatures */
        .footer-table {
            width: 100%;
            margin-top: 40px;
        }
        .signature-line {
            border-top: 1px solid #94a3b8;
            width: 180px;
            margin-top: 40px;
            text-align: center;
            padding-top: 5px;
            font-size: 11px;
            color: #475569;
        }
        .page-number {
            text-align: right;
            font-size: 10px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <!-- Header / Masthead -->
    <div class="header">
        <table>
            <tr>
                <td>
                    <h1 class="title">{{ $title }}</h1>
                    <h3 class="title">{{ $subtitle }}</h3>
                    <div class="subtitle">Official Examination Results Summary</div>
                </td>
                <td class="meta-text">
                    <strong>Date Generated:</strong> {{ now()->format('M d, Y') }}<br>
                    <strong>Total Marks:</strong> {{ $total_marks }} pts
                </td>
            </tr>
        </table>
    </div>

    <!-- Overview Stats -->
    <table class="stats-table">
        <tr>
            <td class="stat-card" width="20%">
                <div class="stat-number">{{ $stats['total'] }}</div>
                <div class="stat-label">Candidates</div>
            </td>
            <td class="stat-card" width="20%">
                <div class="stat-number" style="color: #15803d;">{{ $stats['passed'] }}</div>
                <div class="stat-label">Passed</div>
            </td>
            <td class="stat-card" width="20%">
                <div class="stat-number" style="color: #b91c1c;">{{ $stats['failed'] }}</div>
                <div class="stat-label">Failed</div>
            </td>
            <td class="stat-card" width="20%">
                <div class="stat-number" style="color: #2563eb;">{{ $stats['pass_rate'] }}%</div>
                <div class="stat-label">Pass Rate</div>
            </td>
            <td class="stat-card" width="20%">
                <div class="stat-number">{{ $stats['avg_score'] }} / {{ $total_marks }}</div>
                <div class="stat-label">Avg. Score</div>
            </td>
        </tr>
    </table>

    <!-- Main Results Table -->
    <table class="results-table">
        <thead>
            <tr>
                <th width="6%">S/N</th>
                <th width="18%">Admission Number</th>
                <th width="30%">Student Name</th>
                <th width="14%" style="text-align: center;">Score</th>
                <th width="16%" style="text-align: center;">Percentage</th>
                <th width="16%" style="text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['admission_number'] }}</td>
                    <td><strong>{{ $row['name'] }}</strong></td>
                    <td style="text-align: center;">{{ $row['score'] }} / {{ $total_marks }}</td>
                    <td style="text-align: center;">{{ $row['percentage'] }}%</td>
                    <td style="text-align: center;">
                        @if(($row['percentage'] >= 50))
                            <span class="badge badge-pass">PASSED</span>
                        @else
                            <span class="badge badge-fail">FAILED</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b; padding: 20px;">
                        No submitted attempts found for this examination.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signature / Approval Footer -->
    <table class="footer-table">
        <tr>
            <td width="50%">
                <div class="signature-line">
                    Examiner / Course Instructor
                </div>
            </td>
            <td width="50%" style="text-align: right;">
                <div class="signature-line" style="margin-left: auto;">
                    Head of Department
                </div>
            </td>
        </tr>
    </table>

</body>
</html>