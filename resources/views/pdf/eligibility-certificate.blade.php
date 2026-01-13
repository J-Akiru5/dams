<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Eligibility Certificate - {{ $beneficiary->full_name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #212121;
            background: #fff;
        }
        .container {
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #1976D2;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #1976D2;
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
            font-size: 14px;
        }
        .certificate-title {
            text-align: center;
            margin: 30px 0;
        }
        .certificate-title h2 {
            font-size: 20px;
            text-transform: uppercase;
            border: 2px solid #1976D2;
            display: inline-block;
            padding: 10px 30px;
            color: #1976D2;
        }
        .content {
            margin: 30px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .info-table th {
            background: #f5f5f5;
            text-align: left;
            padding: 10px;
            width: 35%;
            border: 1px solid #e0e0e0;
            text-transform: uppercase;
            font-size: 11px;
            color: #666;
        }
        .info-table td {
            padding: 10px;
            border: 1px solid #e0e0e0;
            font-weight: bold;
        }
        .status-box {
            text-align: center;
            padding: 20px;
            margin: 30px 0;
            border-radius: 8px;
        }
        .status-eligible {
            background: #e8f5e9;
            border: 2px solid #4caf50;
        }
        .status-blocked {
            background: #ffebee;
            border: 2px solid #f44336;
        }
        .status-box h3 {
            font-size: 18px;
            margin-bottom: 10px;
        }
        .status-eligible h3 {
            color: #2e7d32;
        }
        .status-blocked h3 {
            color: #c62828;
        }
        .footer {
            margin-top: 50px;
            border-top: 1px solid #e0e0e0;
            padding-top: 20px;
        }
        .signature-line {
            margin-top: 60px;
            text-align: center;
        }
        .signature-line .line {
            border-top: 1px solid #212121;
            width: 250px;
            margin: 0 auto;
        }
        .signature-line p {
            margin-top: 5px;
            font-size: 11px;
            color: #666;
        }
        .meta {
            margin-top: 30px;
            font-size: 10px;
            color: #999;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>2nd Congressional District Office</h1>
            <p>Province of Iloilo, Philippines</p>
        </div>

        <div class="certificate-title">
            <h2>Eligibility Certificate</h2>
        </div>

        <div class="content">
            <p>This is to certify that the following beneficiary:</p>

            <table class="info-table">
                <tr>
                    <th>Full Name</th>
                    <td>{{ $beneficiary->full_name }}</td>
                </tr>
                <tr>
                    <th>Birthdate</th>
                    <td>{{ $beneficiary->birthdate->format('F d, Y') }}</td>
                </tr>
                <tr>
                    <th>Age</th>
                    <td>{{ $beneficiary->birthdate->age }} years old</td>
                </tr>
                <tr>
                    <th>Sex</th>
                    <td>{{ $beneficiary->sex }}</td>
                </tr>
                <tr>
                    <th>Address</th>
                    <td>{{ $beneficiary->barangay }}, {{ $beneficiary->municipality === 'OTHER' ? $beneficiary->municipality_other : $beneficiary->municipality }}</td>
                </tr>
                @if($beneficiary->contact_number)
                <tr>
                    <th>Contact Number</th>
                    <td>{{ $beneficiary->contact_number }}</td>
                </tr>
                @endif
            </table>

            <div class="status-box {{ $eligibility->isEligible() ? 'status-eligible' : 'status-blocked' }}">
                <h3>{{ $eligibility->status }}</h3>
                <p>{{ $eligibility->message }}</p>
                @if(!$eligibility->isEligible() && $eligibility->refreshDate)
                <p style="margin-top: 10px;">
                    <strong>Eligibility Refresh Date:</strong> {{ $eligibility->refreshDate->format('F d, Y') }}<br>
                    <strong>Days Remaining:</strong> {{ $eligibility->daysRemaining }}
                </p>
                @endif
            </div>
        </div>

        <div class="signature-line">
            <div class="line"></div>
            <p>Authorized Signatory</p>
        </div>

        <div class="footer">
            <div class="meta">
                <p>
                    Generated on: {{ $generatedAt->format('F d, Y h:i A') }}<br>
                    Generated by: {{ $generatedBy }}<br>
                    Reference: DAMS-{{ str_pad($beneficiary->id, 6, '0', STR_PAD_LEFT) }}
                </p>
            </div>
        </div>
    </div>
</body>
</html>
