<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #1f2937; font-size: 12px; margin: 0; padding: 32px 36px; }
        .header { width: 100%; border-bottom: 3px solid #16a34a; padding-bottom: 14px; margin-bottom: 22px; }
        .logo {
            display: inline-block; width: 54px; height: 54px; background: #16a34a; color: #fff;
            text-align: center; line-height: 54px; font-size: 22px; font-weight: bold;
            border-radius: 8px; vertical-align: middle;
        }
        .brand { display: inline-block; vertical-align: middle; margin-left: 12px; }
        .brand .name { font-size: 18px; font-weight: bold; color: #111827; }
        .brand .sub { font-size: 11px; color: #6b7280; }
        h1 { font-size: 17px; color: #111827; margin: 0 0 4px; }
        .lead { color: #4b5563; margin: 0 0 22px; }
        .section-title { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; margin: 0 0 8px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        table.info td { padding: 7px 10px; border: 1px solid #e5e7eb; font-size: 12px; }
        table.info td.label { background: #f9fafb; color: #6b7280; width: 35%; font-weight: bold; }
        .creds { border: 1px solid #16a34a; border-radius: 8px; padding: 4px 0; margin-bottom: 20px; background: #f0fdf4; }
        table.creds-tbl { width: 100%; border-collapse: collapse; }
        table.creds-tbl td { padding: 9px 16px; font-size: 13px; }
        table.creds-tbl td.k { color: #15803d; font-weight: bold; width: 35%; }
        table.creds-tbl td.v { font-family: DejaVu Sans Mono, monospace; color: #111827; }
        .note { background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; padding: 10px 14px; border-radius: 6px; margin-bottom: 26px; font-size: 12px; }
        .footer { border-top: 1px solid #e5e7eb; padding-top: 12px; color: #9ca3af; font-size: 10px; }
        .footer span { color: #6b7280; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">{{ strtoupper(substr($appName, 0, 1)) }}</div>
        <div class="brand">
            <div class="name">{{ $appName }}</div>
            <div class="sub">Student Portal Access</div>
        </div>
    </div>

    <h1>Welcome to {{ $appName }} &ndash; Student Portal Access</h1>
    <p class="lead">An account has been created for you. Use the credentials below to sign in to the student portal.</p>

    <div class="section-title">Student</div>
    <table class="info">
        <tr>
            <td class="label">Full name</td>
            <td>{{ $student->first_name }} {{ $student->last_name }}</td>
        </tr>
        <tr>
            <td class="label">Student ID</td>
            <td>{{ $student->student_number }}</td>
        </tr>
        <tr>
            <td class="label">Department / Class</td>
            <td>{{ $student->department?->value ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Email</td>
            <td>{{ $student->email }}</td>
        </tr>
    </table>

    <div class="section-title">Login credentials</div>
    <div class="creds">
        <table class="creds-tbl">
            <tr>
                <td class="k">Portal URL</td>
                <td class="v">{{ $portalUrl }}</td>
            </tr>
            <tr>
                <td class="k">Username</td>
                <td class="v">{{ $student->username }}</td>
            </tr>
            <tr>
                <td class="k">Temporary Password</td>
                <td class="v">{{ $password }}</td>
            </tr>
        </table>
    </div>

    <div class="note">
        <strong>Important:</strong> Please log in and change your password upon first access.
    </div>

    <div class="footer">
        Generated on <span>{{ $generatedAt->format('F j, Y \a\t g:i A') }}</span>.
        Need help? Contact <span>{{ $adminContact }}</span>.
    </div>
</body>
</html>
