<?php
// Updated Google Apps Script Web App URL
$studentWebAppUrl = 'https://script.google.com/macros/s/AKfycbzR5pnTWHOapSCIV798upmA2LkvVpy2T8UX8dAoCr7yK-RhI8Srzf6KuCssjBeD5I0E/exec';

function convertDrivePhotoUrl(string $url): string {
    if ($url === '') return '';
    // Google Drive share/view link ko direct thumbnail/image link mein badalna
    if (preg_match('~(?:drive\.google\.com/file/d/|id=)([a-zA-Z0-9_-]{10,})~', $url, $m)) {
        return 'https://drive.google.com/thumbnail?id=' . $m[1] . '&sz=w400';
    }
    return $url;
}

function fetchStudentsFromWebApp(string $baseUrl): array {
    $url = $baseUrl . (strpos($baseUrl, '?') !== false ? '&' : '?') . 'action=students&_t=' . time();

    $raw = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0'
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    }

    if (!$raw) {
        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'follow_location' => 1,
                'timeout'         => 25,
                'header'          => "User-Agent: Mozilla/5.0\r\n"
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false
            ]
        ]);
        $raw = @file_get_contents($url, false, $ctx) ?: '';
    }

    $trimmed = trim($raw);
    if ($trimmed === '' || str_starts_with($trimmed, '<')) {
        return [];
    }

    $decoded = json_decode($trimmed, true);
    if (!is_array($decoded)) {
        return [];
    }

    $rows = [];
    if (isset($decoded['students']) && is_array($decoded['students'])) {
        $rows = $decoded['students'];
    } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
        $rows = $decoded['data'];
    } elseif (array_is_list($decoded)) {
        $rows = $decoded;
    }

    $normalized = [];
    foreach ($rows as $r) {
        if (!is_array($r)) continue;

        $photoRaw = trim((string)($r['Photo'] ?? $r['photo'] ?? $r['Photo URL'] ?? $r['photoUrl'] ?? ''));
        $photoUrl = convertDrivePhotoUrl($photoRaw);

        $normalized[] = [
            'photo'         => $photoUrl,
            'name'          => trim((string)($r['Student Name'] ?? $r['name'] ?? $r['Name'] ?? '')),
            'rollNo'        => trim((string)($r['University Roll no'] ?? $r['Roll No'] ?? $r['rollNo'] ?? $r['roll'] ?? '')),
            'fatherName'    => trim((string)($r["Father's Name"] ?? $r['Father Name'] ?? $r['fatherName'] ?? '')),
            'subject'       => trim((string)($r['Subject'] ?? $r['subject'] ?? 'IT & Web')),
            'status'        => trim((string)($r['Status'] ?? $r['status'] ?? 'Present')),
            'attendancePct' => trim((string)($r['Attendance %'] ?? $r['attendancePct'] ?? $r['attendance'] ?? '85')) . '%',
            'date'          => trim((string)($r['Date'] ?? $r['date'] ?? date('Y-m-d')))
        ];
    }

    return $normalized;
}

$liveStudents = fetchStudentsFromWebApp($studentWebAppUrl);
$serverSyncData = ['students' => $liveStudents];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Laureate Institute of Management &amp; IT</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --sidebar-bg: #0b132b;
            --sidebar-hover: #1c2541;
            --body-bg: #f4f6f9;
            --card-bg: #ffffff;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #d97706;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: var(--body-bg); color: var(--text-dark); display: flex; min-height: 100vh; }

        .top-marquee-bar {
            position: fixed; top: 0; left: 275px; right: 0; height: 36px;
            background: linear-gradient(90deg, #0b132b, #1d4ed8); color: #ffffff;
            display: flex; align-items: center; overflow: hidden; z-index: 95;
        }
        .marquee-track {
            display: inline-flex; align-items: center; gap: 48px; white-space: nowrap;
            font-size: 12px; font-weight: 600; padding-left: 100%; animation: scrollTopNotice 22s linear infinite;
        }
        .top-marquee-bar:hover .marquee-track { animation-play-state: paused; }
        @keyframes scrollTopNotice {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }

        .sidebar {
            width: 275px; background: var(--sidebar-bg); color: #fff;
            position: fixed; top: 0; left: 0; bottom: 0;
            display: flex; flex-direction: column; z-index: 100; overflow-y: auto;
        }
        .brand-box {
            padding: 16px; border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex; align-items: center; gap: 10px;
        }
        .brand-logo-img { width: 44px; height: 44px; border-radius: 10px; object-fit: contain; flex-shrink: 0; }
        .brand-box h2 { font-size: 12px; font-weight: 700; line-height: 1.35; }
        .brand-box p { font-size: 11px; color: #93c5fd; margin-top: 2px; }

        .nav-list { list-style: none; padding: 10px 12px 16px; }
        .nav-list li { margin-bottom: 4px; }
        .nav-btn {
            width: 100%; background: transparent; border: none; color: #cbd5e1;
            padding: 10px 14px; border-radius: 8px; display: flex; align-items: center;
            justify-content: space-between; font-size: 12.5px; font-weight: 500; text-align: left;
            cursor: pointer; transition: 0.2s;
        }
        .nav-btn span.nav-left { display: flex; align-items: center; gap: 10px; }
        .nav-btn:hover { background: var(--sidebar-hover); color: #fff; }
        .nav-btn.active { background: var(--primary); color: #fff; }
        .nav-badge {
            background: #dc2626; color: #fff; font-size: 10.5px; font-weight: 700;
            padding: 2px 7px; border-radius: 999px;
        }

        .main-content { margin-left: 275px; padding: 56px 26px 40px; flex: 1; min-width: 0; }
        .page-header {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 12px; margin-bottom: 18px;
        }
        .page-header h1 { font-size: 22px; font-weight: 700; }
        .page-header p { font-size: 12.5px; color: var(--text-muted); }

        .sem-toggle-group { display: inline-flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .sem-switch-btn {
            border: 1px solid #cbd5e1; background: #ffffff; color: var(--text-dark);
            padding: 7px 14px; border-radius: 999px; font-size: 12px; font-weight: 600; cursor: pointer;
        }
        .sem-switch-btn.active {
            background: var(--primary); color: #ffffff; border-color: var(--primary);
        }

        .admin-badge {
            background: #ffffff; border: 1px solid var(--border); padding: 7px 14px;
            border-radius: 999px; font-size: 12px; font-weight: 600;
            display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;
        }

        .alert-banner {
            background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626;
            color: #991b1b; padding: 12px 16px; border-radius: 10px; margin-bottom: 18px;
            display: none; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
            font-size: 13px;
        }
        .alert-banner.show { display: flex; }

        .card {
            background: var(--card-bg); border: 1px solid var(--border);
            border-radius: 12px; padding: 20px; margin-bottom: 20px;
        }
        .card-header {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 10px; padding-bottom: 12px; margin-bottom: 16px;
            border-bottom: 1px solid var(--border);
        }
        .card-header h3 { font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 8px; }

        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }

        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group label { font-size: 12px; font-weight: 600; }
        .form-control {
            padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px;
            font-size: 13px; background: #f8fafc; color: var(--text-dark); width: 100%;
        }

        .btn {
            border: none; border-radius: 7px; padding: 8px 13px; font-size: 12px;
            font-weight: 600; color: #fff; background: var(--primary); cursor: pointer;
            display: inline-flex; align-items: center; gap: 6px; text-decoration: none;
        }
        .btn:hover { background: var(--primary-dark); }
        .btn-green { background: var(--success); }
        .btn-red { background: var(--danger); }
        .btn-slate { background: #475569; }
        .btn-amber { background: var(--warning); }
        .btn-outline { background: #eff6ff; color: var(--primary-dark); border: 1px solid #bfdbfe; }
        .btn-outline.active-filter { background: var(--primary); color: #fff; border-color: var(--primary); }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: middle; white-space: nowrap; }
        th { background: #eff6ff; color: var(--primary-dark); font-weight: 600; }

        .passport-photo {
            width: 44px; height: 44px; border-radius: 50%; object-fit: cover;
            border: 2px solid var(--primary); background: #dbeafe; display: block;
        }

        .pill { padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; display: inline-block; }
        .pill-ok { background: #dcfce7; color: #15803d; }
        .pill-warn { background: #fee2e2; color: #b91c1c; }
        .pill-info { background: #dbeafe; color: #1d4ed8; }
        .pill-amber { background: #fef3c7; color: #b45309; }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .info-box {
            background: #f8fafc; border: 1px dashed #93c5fd; border-radius: 8px;
            padding: 12px; font-size: 12.5px; line-height: 1.6;
        }

        .split-activity { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .doc-check-row {
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px;
            background: #f8fafc; margin-bottom: 8px;
        }

        .cert-preview-box {
            border: 2px solid #cbd5e1; border-radius: 10px; padding: 16px;
            background: #f8fafc; margin-top: 12px;
        }

        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55);
            display: none; align-items: center; justify-content: center; z-index: 300; padding: 16px;
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            background: #ffffff; border-radius: 14px; width: 100%; max-width: 740px;
            max-height: 88vh; overflow-y: auto; border: 1px solid var(--border);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }
        .modal-header {
            padding: 16px 20px; border-bottom: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center;
        }
        .modal-body { padding: 20px; }
        .detail-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 16px; }
        .detail-item { background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 10px 12px; }
        .detail-label { font-size: 11px; color: var(--text-muted); font-weight: 600; }
        .detail-val { font-size: 13px; font-weight: 600; margin-top: 2px; word-break: break-word; }

        @media (max-width: 960px) {
            .sidebar { width: 220px; }
            .main-content, .top-marquee-bar { left: 220px; }
            .grid-2, .grid-3, .grid-4, .detail-grid, .split-activity { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="top-marquee-bar">
        <div class="marquee-track" id="topMarqueeTrack"></div>
    </div>

    <aside class="sidebar">
        <div class="brand-box">
            <img src="images/Logo.png" alt="Logo" class="brand-logo-img" onerror="this.style.display='none';">
            <div>
                <h2>Laureate Institute of Management and Information Technology</h2>
                <p id="sidebarModeLabel">Admin Portal • Connected</p>
            </div>
        </div>
        <ul class="nav-list">
            <li><button type="button" class="nav-btn active" data-tab="overview"><span class="nav-left"><i class="fa-solid fa-gauge"></i> Dashboard Overview</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="attendance"><span class="nav-left"><i class="fa-solid fa-user-check"></i> Student Attendance</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="teacher-attendance"><span class="nav-left"><i class="fa-solid fa-user-clock"></i> Teacher Attendance</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="timetable-incharge"><span class="nav-left"><i class="fa-solid fa-user-tie"></i> Semester &amp; Incharge</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="faculty"><span class="nav-left"><i class="fa-solid fa-chalkboard-user"></i> Manage Faculty</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="students"><span class="nav-left"><i class="fa-solid fa-users"></i> Manage Student</span></button></li>
            <li>
                <button type="button" class="nav-btn" data-tab="verify-registration">
                    <span class="nav-left"><i class="fa-solid fa-id-card-clip"></i> Verify New Registration</span>
                    <span class="nav-badge" id="sidebarPendingBadge" style="display:none;">0</span>
                </button>
            </li>
            <li><button type="button" class="nav-btn" data-tab="all-activity"><span class="nav-left"><i class="fa-solid fa-right-to-bracket"></i> Login Status Overview</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="leaves"><span class="nav-left"><i class="fa-solid fa-envelope-open-text"></i> Leave Approval</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="announcements"><span class="nav-left"><i class="fa-solid fa-bullhorn"></i> Announcements</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="attendance-records"><span class="nav-left"><i class="fa-solid fa-database"></i> Attendance Records</span></button></li>
            <li><button type="button" class="nav-btn" data-tab="settings"><span class="nav-left"><i class="fa-solid fa-gear"></i> Portal Settings</span></button></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1 id="pageTitle">Dashboard Overview</h1>
                <p id="pageSubtitle">Total BCA Students: 300 • Photo, Name, Roll No, Father's Name, Subject, Status, Attendance &amp; Date</p>
            </div>
            <div class="sem-toggle-group">
                <button type="button" class="sem-switch-btn" id="switchOddSemBtn" data-term="ODD">Odd Semester (Jul–Nov)</button>
                <button type="button" class="sem-switch-btn active" id="switchEvenSemBtn" data-term="EVEN">Even Semester (Nov–Jun)</button>
            </div>
            <div class="admin-badge">
                <i class="fa-solid fa-shield-halved" style="color:var(--primary);"></i>
                <span>Jasbir Singh Jarial</span>
                <button type="button" class="btn btn-slate" id="pullScriptNowBtn" style="padding:4px 10px; font-size:11px;">
                    <i class="fa-solid fa-rotate"></i> Sync Now
                </button>
                <span class="pill pill-ok" id="saveStatusBadge"><i class="fa-solid fa-check"></i> Checking Sheet...</span>
            </div>
        </div>

        <!-- New Registration Verification Alert Banner -->
        <div class="alert-banner" id="newRegistrationAlertBanner">
            <div>
                <i class="fa-solid fa-bell"></i>
                <strong id="newRegAlertText">New Registration Pending Admin Approval!</strong>
            </div>
            <button type="button" class="btn btn-red" onclick="activateTab('verify-registration')">
                <i class="fa-solid fa-user-check"></i> Open Verify New Registration
            </button>
        </div>

        <!-- 1. OVERVIEW -->
        <section id="tab-overview" class="tab-panel active">
            <div class="grid-4" style="margin-bottom:20px;">
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('students')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Total BCA Students</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--primary);" id="kpiTotalStudents">300</div>
                </div>
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('faculty')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Active Faculty</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--primary);" id="kpiTotalFaculty">0</div>
                </div>
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('verify-registration')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Pending Registration Approval</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--danger);" id="kpiPendingVerify">0</div>
                </div>
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('all-activity')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Logged-In Users</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--success);" id="kpiLoggedInUsers">0</div>
                </div>
            </div>

            <div class="card" style="border-left:4px solid var(--warning);">
                <div class="card-header">
                    <h3><i class="fa-solid fa-triangle-exclamation" style="color:var(--warning);"></i> Bunk Students Alert</h3>
                    <span class="pill pill-warn" id="bunkAlertCountBadge">0 Bunk</span>
                </div>
                <div id="adminBunkStudentsBox" class="info-box">No bunk entries recorded yet.</div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-users-gear" style="color:var(--primary);"></i> Active Faculty &amp; Semester Incharges</h3>
                </div>
                <div id="overviewInchargeSummary"></div>
            </div>
        </section>

        <!-- 2. STUDENT ATTENDANCE -->
        <section id="tab-attendance" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-user-check" style="color:var(--primary);"></i> Student Attendance</h3>
                    <span class="pill pill-info" id="autoDateBadge">Auto Date: Today</span>
                </div>
                <div class="grid-3" style="margin-bottom:16px;">
                    <div class="form-group">
                        <label>Filter View Group</label>
                        <select id="admAttSemSelect" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <select id="admAttSubSelect" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label>Date (Auto-Updates Daily)</label>
                        <input type="date" id="admAttDateInput" class="form-control">
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Father's Name</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Attendance %</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="admStudentAttBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 3. TEACHER ATTENDANCE -->
        <section id="tab-teacher-attendance" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-user-clock" style="color:var(--primary);"></i> Teacher Attendance (Manage Faculty Only)</h3>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <select id="onlyTeacherFilterSelect" class="form-control" style="width:220px;">
                            <option value="ALL">All Managed Faculty</option>
                        </select>
                        <button type="button" class="btn btn-outline" id="onlyBtnFilter">Only Selected</button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Teacher Name</th>
                                <th>Role / Subject</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="teacherAttTableBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 4. SEMESTER & INCHARGE -->
        <section id="tab-timetable-incharge" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-user-tie" style="color:var(--primary);"></i> Assign / Change Semester Incharge</h3>
                </div>
                <form id="assignInchargeForm" class="grid-4" style="margin-bottom:18px;">
                    <div class="form-group">
                        <label>Semester</label>
                        <select id="incSemSelect" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label>Semester Incharge</label>
                        <select id="incInchargeSelect" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" id="incSubjectInput" class="form-control" value="IT & Web" required>
                    </div>
                    <div class="form-group" style="justify-content:flex-end;">
                        <button type="submit" class="btn btn-green"><i class="fa-solid fa-check-circle"></i> Update &amp; Sync</button>
                    </div>
                </form>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Semester</th><th>Incharge</th><th>Subject</th></tr>
                        </thead>
                        <tbody id="inchargeAssignmentsBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 5. MANAGE FACULTY -->
        <section id="tab-faculty" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-chalkboard-user" style="color:var(--primary);"></i> Manage Faculty</h3>
                </div>
                <form id="facultyForm" class="grid-4" style="margin-bottom:14px;">
                    <input type="hidden" id="editFacIndex" value="-1">
                    <input type="text" id="facNameInput" class="form-control" placeholder="Faculty Full Name" required>
                    <input type="text" id="facDeptInput" class="form-control" placeholder="Subject / Role" required>
                    <input type="text" id="facPhotoInput" class="form-control" placeholder="Photo URL (Optional)">
                    <div style="display:flex; gap:8px;">
                        <button type="submit" class="btn btn-green" id="saveFacBtn"><i class="fa-solid fa-plus"></i> Add / Save</button>
                        <button type="button" class="btn btn-slate" id="cancelEditFacBtn" style="display:none;">Cancel</button>
                    </div>
                </form>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>#</th><th>Photo</th><th>Faculty Name</th><th>Subject / Role</th><th>Actions</th></tr>
                        </thead>
                        <tbody id="manageFacultyBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 6. MANAGE STUDENT -->
        <section id="tab-students" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-file-spreadsheet" style="color:var(--success);"></i> Connected Student Web App</h3>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="btn btn-green" id="syncSheetStudentsBtn">
                            <i class="fa-solid fa-rotate"></i> Sync Student Data &amp; Photos
                        </button>
                        <button type="button" class="btn btn-amber" id="resetLocalCacheBtn">
                            <i class="fa-solid fa-broom"></i> Refresh Cache
                        </button>
                    </div>
                </div>
                <div class="info-box" id="sheetSyncDiagBox">
                    <b>Web App URL:</b> <?= htmlspecialchars($studentWebAppUrl) ?><br>
                    <b>Sync Status:</b> Waiting for sheet response...
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-users" style="color:var(--primary);"></i> Manage Student</h3>
                    <select id="filterStudentsSemSelect" class="form-control" style="width:240px;">
                        <option value="ALL">All Students</option>
                    </select>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Father's Name</th>
                                <th>Attendance %</th>
                                <th>More Info</th>
                            </tr>
                        </thead>
                        <tbody id="admStudentsTableBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 7. VERIFY NEW REGISTRATION -->
        <section id="tab-verify-registration" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-id-card-clip" style="color:var(--danger);"></i> Verify New Registration &amp; Documents</h3>
                </div>
                <div class="info-box" style="margin-bottom:14px;">
                    Click <b>Check Docs</b> to verify 10th Certificate, +2 / 12th Certificate, ID Proof, and other certificates before approving registration.
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Applicant Name</th>
                                <th>Father's Name</th>
                                <th>Program</th>
                                <th>Documents</th>
                                <th>Approval Status</th>
                                <th>Admin Action</th>
                            </tr>
                        </thead>
                        <tbody id="verifyRegistrationBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 8. LOGIN STATUS OVERVIEW -->
        <section id="tab-all-activity" class="tab-panel">
            <div class="split-activity">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fa-solid fa-chalkboard-user" style="color:var(--primary);"></i> Login Status Overview — Teacher Login</h3>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Photo</th><th>Teacher Name</th><th>Login Status</th></tr>
                            </thead>
                            <tbody id="teacherLoginOverviewBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><i class="fa-solid fa-graduation-cap" style="color:var(--success);"></i> Login Status Overview — Student Login</h3>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Photo</th><th>Student Name, Roll No &amp; Father</th><th>Login Status</th></tr>
                            </thead>
                            <tbody id="studentLoginOverviewBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- 9. LEAVE APPROVAL -->
        <section id="tab-leaves" class="tab-panel">
            <div class="grid-2">
                <div class="card">
                    <div class="card-header"><h3>Student Leave Requests</h3></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Photo</th><th>Student Name</th><th>Roll No</th><th>Details</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody id="admStudentLeavesBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Teacher Leave Requests</h3></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Photo</th><th>Teacher Name</th><th>Details</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody id="admTeacherLeavesBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- 10. ANNOUNCEMENTS -->
        <section id="tab-announcements" class="tab-panel">
            <div class="card">
                <div class="card-header"><h3>Post Announcement</h3></div>
                <form id="admPostAnnouncementForm" class="grid-4" style="margin-bottom:14px;">
                    <select id="admAnnTargetSelect" class="form-control">
                        <option value="All">All (Students &amp; Faculty)</option>
                        <option value="BCA Students">BCA Students</option>
                        <option value="Faculty">Faculty Only</option>
                    </select>
                    <input type="text" id="admAnnTitleInput" class="form-control" placeholder="Notice Title" required>
                    <input type="text" id="admAnnMsgInput" class="form-control" placeholder="Notice Message" required>
                    <button type="submit" class="btn btn-green"><i class="fa-solid fa-paper-plane"></i> Post Notice</button>
                </form>
                <div id="admAnnouncementsList"></div>
            </div>
        </section>

        <!-- 11. ATTENDANCE RECORDS -->
        <section id="tab-attendance-records" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-user-clock" style="color:var(--primary);"></i> Teacher Attendance Record</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Photo</th><th>Date</th><th>Teacher</th><th>Department / Subject</th><th>Status</th></tr>
                        </thead>
                        <tbody id="teacherAttendanceRecordBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-table" style="color:var(--primary);"></i> Student Attendance Record</h3>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <label style="font-size:12px; font-weight:600;">Select Date:</label>
                        <input type="date" id="vaultFilterDateInput" class="form-control" style="width:170px;">
                        <button type="button" class="btn btn-slate" id="clearVaultDateBtn">Show All Dates</button>
                        <button type="button" class="btn btn-green" id="downloadAttendanceVaultCsvBtn">
                            <i class="fa-solid fa-download"></i> Download CSV
                        </button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Father's Name</th>
                                <th>12</th>
                                <th>13</th>
                                <th>14</th>
                                <th>15</th>
                                <th>16</th>
                                <th>Attendance %</th>
                            </tr>
                        </thead>
                        <tbody id="studentAttendanceRecordBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 12. PORTAL SETTINGS -->
        <section id="tab-settings" class="tab-panel">
            <div class="card">
                <div class="card-header"><h3>Portal Rules &amp; No Dues Slip</h3></div>
                <div class="grid-4" style="margin-bottom:14px;">
                    <div class="form-group">
                        <label>Required Attendance (%)</label>
                        <input type="number" id="minAttendancePctInput" class="form-control" min="0" max="100" value="75">
                    </div>
                    <div class="form-group">
                        <label>Odd Semester Window</label>
                        <input type="text" id="oddSemWindowInput" class="form-control" value="July – November">
                    </div>
                    <div class="form-group">
                        <label>Even Semester Window</label>
                        <input type="text" id="evenSemWindowInput" class="form-control" value="November – June">
                    </div>
                    <div class="form-group">
                        <label>No Dues Slip</label>
                        <select id="noDuesSlipModeSelect" class="form-control">
                            <option value="Enabled">No Dues Slip — Enabled</option>
                            <option value="Admin Approval Required">No Dues Slip — Admin Approval Required</option>
                        </select>
                    </div>
                </div>
                <button type="button" class="btn btn-green" id="savePortalRulesBtn"><i class="fa-solid fa-save"></i> Save Portal Settings</button>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-file-circle-check" style="color:var(--primary);"></i> No Dues Slip Status</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Photo</th><th>Student</th><th>Roll No</th><th>No Dues Slip</th><th>Admin Action</th></tr>
                        </thead>
                        <tbody id="noDuesTableBody"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <!-- Student More Info Modal -->
    <div class="modal-backdrop" id="studentMoreInfoModal" role="dialog" aria-modal="true">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="studentModalTitle" style="font-size:16px; font-weight:700;">Student More Info</h3>
                <button type="button" class="btn btn-slate" id="closeStudentModalBtn" style="padding:5px 10px;">Close</button>
            </div>
            <div class="modal-body" id="studentMoreInfoBody"></div>
        </div>
    </div>

    <!-- Registration Document Verification Modal -->
    <div class="modal-backdrop" id="docVerifyModal" role="dialog" aria-modal="true">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="docVerifyModalTitle" style="font-size:16px; font-weight:700;">Verify Applicant Certificates &amp; Documents</h3>
                <button type="button" class="btn btn-slate" id="closeDocVerifyModalBtn" style="padding:5px 10px;">Close</button>
            </div>
            <div class="modal-body" id="docVerifyModalBody"></div>
        </div>
    </div>

    <script>
        const STUDENT_WEB_APP_URL = <?= json_encode($studentWebAppUrl) ?>;
        const PHP_STUDENTS = <?= json_encode($liveStudents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

        function renderPhotoCell(student) {
            const initials = (student.name || 'ST')
                .split(/\s+/)
                .slice(0, 2)
                .map(w => w[0]?.toUpperCase() || '')
                .join('');

            if (student.photo) {
                return `
                    <img
                        src="${student.photo}"
                        alt="${student.name}"
                        class="passport-photo"
                        onerror="this.outerHTML='<span class=\\'pill pill-info\\'>${initials}</span>';"
                    />
                `;
            }
            return `<span class="pill pill-info">${initials}</span>`;
        }

        (function () {
            const SERVER_SYNC_DATA = <?= json_encode($serverSyncData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
            const ADMIN_KEY = 'limit_admin_dashboard_v31_live_sheet';
            const TEACHER_PORTAL_KEY = 'limit_faculty_portal_v9';

            let onlySelectedTeacher = false;
            let activeDocRegIdx = -1;
            let lastKnownSystemDate = getTodayIso();
            let sheetLoadedCount = 0;
            let lastSyncMessage = 'Checking sheet...';

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[m]));
            }

            function makeInitialsAvatar(name) {
                const parts = String(name || 'U').trim().split(/\s+/);
                const initials = ((parts[0] && parts[0][0]) || '') + ((parts[1] && parts[1][0]) || (parts[0] && parts[0][1]) || '');
                const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96">`
                    + `<rect width="96" height="96" rx="48" fill="#dbeafe"/>`
                    + `<text x="48" y="56" font-size="30" font-family="Poppins, Arial, sans-serif" font-weight="700" fill="#1d4ed8" text-anchor="middle">${escapeHtml(initials.toUpperCase() || 'LI')}</text>`
                    + `</svg>`;
                return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
            }

            function extractDriveFileId(rawUrl) {
                const u = String(rawUrl || '').trim();
                if (!u) return '';
                const m = u.match(/[?&]id=([a-zA-Z0-9_-]{10,})/)
                    || u.match(/\/d\/([a-zA-Z0-9_-]{10,})/)
                    || u.match(/\/file\/d\/([a-zA-Z0-9_-]{10,})/);
                return (m && m[1]) ? m[1] : '';
            }

            function getPhotoCandidates(rawUrl) {
                const u = String(rawUrl || '').trim();
                if (!u) return [];
                const driveId = extractDriveFileId(u);
                if (driveId) {
                    return [
                        `https://lh3.googleusercontent.com/d/${encodeURIComponent(driveId)}=w320`,
                        `https://drive.google.com/thumbnail?id=${encodeURIComponent(driveId)}&sz=w320`,
                        `https://drive.google.com/uc?export=view&id=${encodeURIComponent(driveId)}`,
                        u
                    ];
                }
                if (/^(https?:\/\/|data:image\/|images\/|\.{0,2}\/)/i.test(u)) {
                    return [u];
                }
                return [];
            }

            function renderPhotoTag(rawUrl, name, sizePx = 44) {
                const fallback = makeInitialsAvatar(name);
                const list = getPhotoCandidates(rawUrl);
                const first = list[0] || fallback;
                const restJson = escapeHtml(JSON.stringify(list.slice(1)));
                return `<img src="${escapeHtml(first)}" alt="${escapeHtml(name)}" class="passport-photo" `
                    + `style="width:${sizePx}px;height:${sizePx}px;" `
                    + `data-fallbacks="${restJson}" data-avatar="${escapeHtml(fallback)}" `
                    + `onerror="handleImgFallback(this);">`;
            }

            window.handleImgFallback = function (imgEl) {
                try {
                    const arr = JSON.parse(imgEl.getAttribute('data-fallbacks') || '[]');
                    if (Array.isArray(arr) && arr.length > 0) {
                        const nextUrl = arr.shift();
                        imgEl.setAttribute('data-fallbacks', JSON.stringify(arr));
                        imgEl.src = nextUrl;
                        return;
                    }
                } catch (_) {}
                imgEl.onerror = null;
                imgEl.src = imgEl.getAttribute('data-avatar') || makeInitialsAvatar(imgEl.alt || 'U');
            };

            function getTodayIso() {
                const d = new Date();
                return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            }

            function normalizeStatus(raw) {
                const v = String(raw || '').trim().toLowerCase();
                if (v === 'bunk') return 'Bunk';
                if (v === 'absent') return 'Absent';
                if (v === 'on leave' || v === 'leave') return 'On Leave';
                return 'Present';
            }

            function renderStatusPill(st) {
                const s = normalizeStatus(st);
                if (s === 'Present') return `<span class="pill pill-ok">Present</span>`;
                if (s === 'On Leave') return `<span class="pill pill-amber">On Leave</span>`;
                return `<span class="pill pill-warn">${s}</span>`;
            }

            function safeParse(key, fallback) {
                try {
                    const raw = localStorage.getItem(key);
                    return raw ? JSON.parse(raw) : fallback;
                } catch (_) {
                    return fallback;
                }
            }

            const defaultDemoStudents = [
                {
                    roll: '6264111001', name: 'Aakriti Thakur', fatherName: 'Sh. Nek Raj',
                    status: 'Present', attendancePct: 88, loggedIn: true, photo: '',
                    cert10th: '10th Certificate (Demo Available)', cert12th: '+2 / 12th Certificate (Demo Available)',
                    idProof: 'ID Document (Demo Available)', otherCerts: 'Character Certificate (Demo Available)',
                    adminDuesApproved: true
                },
                {
                    roll: '6264111002', name: 'Abhinash', fatherName: 'Sh. Vipan Kumar',
                    status: 'Bunk', attendancePct: 71, loggedIn: true, photo: '',
                    cert10th: '10th Certificate (Demo Available)', cert12th: '+2 / 12th Certificate (Demo Available)',
                    idProof: 'ID Document (Demo Available)', otherCerts: 'Character Certificate (Demo Available)',
                    adminDuesApproved: false
                },
                {
                    roll: '6264111003', name: 'Abhishek Chaudhary', fatherName: 'Sanjay Kumar',
                    status: 'Present', attendancePct: 82, loggedIn: false, photo: '',
                    cert10th: '10th Certificate (Demo Available)', cert12th: '+2 / 12th Certificate (Demo Available)',
                    idProof: 'ID Document (Demo Available)', otherCerts: 'Character Certificate (Demo Available)',
                    adminDuesApproved: false
                }
            ];

            const initialState = {
                semesterMode: 'EVEN',
                totalBcaStudents: 300,
                minAttendancePct: 75,
                oddSemWindow: 'July – November',
                evenSemWindow: 'November – June',
                noDuesSlipMode: 'Admin Approval Required',
                faculty: [
                    { name: 'Bhuvnesh Kumar', dept: 'BCA Incharge • OS', photo: '', loggedIn: false },
                    { name: 'Akshat Thakur', dept: 'BCA Incharge', photo: '', loggedIn: false },
                    { name: 'Vijay Dhiman', dept: 'BCA Incharge', photo: '', loggedIn: false },
                    { name: 'Ankush Guleria', dept: 'BCA Faculty', photo: '', loggedIn: false },
                    { name: 'Akshay Sir', dept: 'BCA Faculty', photo: '', loggedIn: false },
                    { name: 'Tanvi Dhanotia', dept: 'BCA Incharge • IT & Web', photo: '', loggedIn: true }
                ],
                subjectsList: ['IT & Web', 'Data Structures', 'Operating Systems', 'Computer Networks', 'Major Project', 'Cloud Computing'],
                inchargeAssignments: [
                    { sem: 'BCA 2nd Sem', incharge: 'Tanvi Dhanotia', subject: 'IT & Web' },
                    { sem: 'BCA 4th Sem', incharge: 'Bhuvnesh Kumar', subject: 'Operating Systems' },
                    { sem: 'BCA 6th Sem Sec A', incharge: 'Vijay Dhiman', subject: 'Major Project' },
                    { sem: 'BCA 6th Sem Sec B', incharge: 'Akshat Thakur', subject: 'Cloud Computing' }
                ],
                students: defaultDemoStudents,
                newRegistrations: [
                    {
                        id: 'REG-2026-01', name: 'Aarav Sharma', fatherName: 'Vinod Sharma',
                        program: 'BCA Admission Form', photo: '',
                        docs: { cert10th: true, cert12th: true, idCard: true, otherDocs: true },
                        approved: false
                    },
                    {
                        id: 'REG-2026-02', name: 'Ananya Thakur', fatherName: 'Dinesh Thakur',
                        program: 'BCA Admission Form', photo: '',
                        docs: { cert10th: true, cert12th: true, idCard: false, otherDocs: true },
                        approved: false
                    }
                ],
                attendanceGrid: [],
                teacherAttendanceMap: {},
                studentLeaves: [
                    { name: 'Abhinash', roll: '6264111002', photo: '', details: '2 Days Family Function (15–16 Dec)', status: 'Pending' }
                ],
                teacherLeaves: [
                    { name: 'Bhuvnesh Kumar', photo: '', details: '1 Day Medical Leave (15 Dec)', status: 'Pending' }
                ],
                announcements: [
                    { target: 'All', title: 'Notice', message: 'Student Web App Connected • Total BCA Students: 300', date: getTodayIso() }
                ]
            };

            let adminState = { ...initialState, ...(safeParse(ADMIN_KEY, null) || {}) };

            function getManagedTeacherAttendanceRows() {
                const today = getTodayIso();
                return adminState.faculty.map(f => {
                    const key = f.name.trim().toLowerCase();
                    const saved = adminState.teacherAttendanceMap[key] || {};
                    return {
                        teacher: f.name,
                        dept: f.dept,
                        photo: f.photo || '',
                        date: saved.date || today,
                        status: normalizeStatus(saved.status || 'Present')
                    };
                });
            }

            function syncAttendanceGridWithStudents() {
                const gridByRoll = new Map((adminState.attendanceGrid || []).map(r => [String(r.roll).trim(), r]));
                adminState.students.forEach(s => {
                    const roll = String(s.roll).trim();
                    const prev = gridByRoll.get(roll);
                    gridByRoll.set(roll, {
                        name: s.name,
                        roll,
                        fatherName: s.fatherName || '—',
                        days: prev && prev.days ? prev.days : { '12': s.status || 'Present', '13': s.status || 'Present', '14': 'Present', '15': 'Present', '16': 'Present' },
                        pct: Number(s.attendancePct ?? prev?.pct ?? 85)
                    });
                });
                adminState.attendanceGrid = Array.from(gridByRoll.values());
            }

            function extractStudentArray(data) {
                if (!data) return [];
                if (Array.isArray(data)) {
                    if (data.length > 0 && Array.isArray(data[0])) {
                        const headers = data[0].map(h => String(h || '').trim());
                        return data.slice(1).map(row => {
                            const obj = {};
                            headers.forEach((h, idx) => { if (h) obj[h] = row[idx]; });
                            return obj;
                        });
                    }
                    return data;
                }
                if (typeof data === 'object') {
                    for (const k of ['students', 'data', 'rows', 'records', 'items', 'result']) {
                        if (Array.isArray(data[k])) return data[k];
                    }
                    if (data.data && typeof data.data === 'object') {
                        return extractStudentArray(data.data);
                    }
                }
                return [];
            }

            function pickField(obj, keys, fallback = '') {
                for (const k of keys) {
                    if (obj[k] !== undefined && obj[k] !== null && String(obj[k]).trim() !== '') {
                        return String(obj[k]).trim();
                    }
                }
                const lowerMap = {};
                Object.keys(obj).forEach(k => { lowerMap[k.toLowerCase().replace(/[^a-z0-9]/g, '')] = obj[k]; });
                for (const k of keys) {
                    const norm = k.toLowerCase().replace(/[^a-z0-9]/g, '');
                    if (lowerMap[norm] !== undefined && lowerMap[norm] !== null && String(lowerMap[norm]).trim() !== '') {
                        return String(lowerMap[norm]).trim();
                    }
                }
                return fallback;
            }

            function mergeExternalData(data, sourceLabel = 'Web App') {
                const rawList = extractStudentArray(data);
                const validRows = rawList.filter(s => {
                    if (!s || typeof s !== 'object') return false;
                    const nm = pickField(s, ['name', 'studentName', 'student_name', 'Student Name', 'Full Name', 'Name']);
                    const rl = pickField(s, ['roll', 'rollNo', 'roll_number', 'Roll No', 'Roll Number', 'University Roll No']);
                    return Boolean(nm || rl);
                });

                if (!validRows.length) return 0;

                const mapped = validRows.map((s, i) => {
                    const roll = pickField(s, ['roll', 'rollNo', 'roll_number', 'Roll No', 'Roll Number', 'University Roll No'], `62641110${String(i + 1).padStart(2, '0')}`);
                    const name = pickField(s, ['name', 'studentName', 'student_name', 'Student Name', 'Full Name', 'Name'], 'Student');
                    const fatherName = pickField(s, ['fatherName', 'father', 'father_name', "Father's Name", 'Father Name', 'Fathers Name'], '—');
                    const photo = pickField(s, ['photo', 'photoUrl', 'photo_url', 'photoLink', 'driveUrl', 'driveLink', 'image', 'imageUrl', 'Photo', 'Photo URL', 'Image URL', 'Passport Photo']);
                    const statusRaw = pickField(s, ['status', 'attendanceStatus', 'Status'], 'Present');
                    const pctRaw = pickField(s, ['attendancePct', 'overallPct', 'attendance', 'Attendance %', 'Attendance'], '85');
                    const loggedRaw = pickField(s, ['loggedIn', 'loginStatus', 'Login Status', 'Login'], 'false').toLowerCase();

                    return {
                        roll,
                        name,
                        fatherName,
                        photo,
                        status: normalizeStatus(statusRaw),
                        attendancePct: parseFloat(String(pctRaw).replace('%', '')) || 85,
                        loggedIn: loggedRaw === 'true' || loggedRaw === 'yes' || loggedRaw === 'logged in' || loggedRaw === '1',
                        cert10th: pickField(s, ['cert10th', 'tenthCert', '10th Certificate'], '10th Certificate (Demo Available)'),
                        cert12th: pickField(s, ['cert12th', 'twelfthCert', '+2 Certificate', '12th Certificate'], '+2 / 12th Certificate (Demo Available)'),
                        idProof: pickField(s, ['idProof', 'id_proof', 'ID Proof'], 'ID Document (Demo Available)'),
                        otherCerts: pickField(s, ['otherCerts', 'other_certs', 'Other Certificates'], 'Character Certificate (Demo Available)'),
                        adminDuesApproved: false
                    };
                });

                adminState.students = mapped;
                sheetLoadedCount = mapped.length;
                lastSyncMessage = `Synced ${mapped.length} students via ${sourceLabel}`;
                syncAttendanceGridWithStudents();
                return mapped.length;
            }

            function fetchViaJsonp(url) {
                return new Promise(resolve => {
                    const cbName = '__limitSheetCb_' + Date.now() + '_' + Math.floor(Math.random() * 10000);
                    const sep = url.indexOf('?') >= 0 ? '&' : '?';
                    const script = document.createElement('script');
                    const timer = setTimeout(() => {
                        cleanup();
                        resolve(null);
                    }, 10000);

                    function cleanup() {
                        clearTimeout(timer);
                        try { delete window[cbName]; } catch (_) { window[cbName] = undefined; }
                        if (script.parentNode) script.parentNode.removeChild(script);
                    }

                    window[cbName] = function (payload) {
                        cleanup();
                        resolve(payload);
                    };

                    script.src = `${url}${sep}action=getStudents&callback=${cbName}`;
                    script.onerror = () => {
                        cleanup();
                        resolve(null);
                    };
                    document.body.appendChild(script);
                });
            }

            function pullTeacherSubmittedAttendance() {
                const tp = safeParse(TEACHER_PORTAL_KEY, null);
                if (!tp || typeof tp !== 'object') return false;
                let changed = false;

                if (Array.isArray(tp.students) && tp.students.length > 0) {
                    const statusByRoll = new Map();
                    const statusByName = new Map();
                    tp.students.forEach(ts => {
                        const st = normalizeStatus(ts.status || 'Present');
                        if (ts.roll) statusByRoll.set(String(ts.roll).trim(), { status: st, pct: ts.attendancePct });
                        if (ts.name) statusByName.set(String(ts.name).trim().toLowerCase(), { status: st, pct: ts.attendancePct });
                    });

                    const dayKey = String(new Date().getDate());
                    adminState.students = adminState.students.map(s => {
                        const hit = statusByRoll.get(String(s.roll).trim()) || statusByName.get(String(s.name).trim().toLowerCase());
                        if (hit && (s.status !== hit.status || (hit.pct !== undefined && s.attendancePct !== hit.pct))) {
                            changed = true;
                            return {
                                ...s,
                                status: hit.status,
                                attendancePct: hit.pct !== undefined ? Number(hit.pct) : s.attendancePct
                            };
                        }
                        return s;
                    });

                    syncAttendanceGridWithStudents();
                    adminState.attendanceGrid = adminState.attendanceGrid.map(row => {
                        const hit = statusByRoll.get(String(row.roll).trim()) || statusByName.get(String(row.name).trim().toLowerCase());
                        if (hit) {
                            return {
                                ...row,
                                days: { ...(row.days || {}), [dayKey]: hit.status },
                                pct: hit.pct !== undefined ? Number(hit.pct) : row.pct
                            };
                        }
                        return row;
                    });
                }
                return changed;
            }

            async function syncFromStudentWebApp(showNotice = false) {
                let loaded = 0;

                try {
                    const res = await fetch(`${STUDENT_WEB_APP_URL}?action=students&_t=${Date.now()}`, { mode: 'cors', cache: 'no-store' });
                    if (res.ok) {
                        const txt = await res.text();
                        const json = JSON.parse(txt.trim());
                        loaded = mergeExternalData(json, 'Fetch');
                    }
                } catch (_) {}

                if (loaded === 0) {
                    const jsonpData = await fetchViaJsonp(STUDENT_WEB_APP_URL);
                    if (jsonpData) {
                        loaded = mergeExternalData(jsonpData, 'JSONP');
                    }
                }

                if (loaded === 0 && SERVER_SYNC_DATA && Object.keys(SERVER_SYNC_DATA).length > 0) {
                    loaded = mergeExternalData(SERVER_SYNC_DATA, 'PHP');
                }

                if (loaded === 0) {
                    lastSyncMessage = 'No rows returned from sheet (using saved/sample rows)';
                }

                pullTeacherSubmittedAttendance();
                renderAll(true);
                if (showNotice) {
                    alert(lastSyncMessage);
                }
            }

            function saveAll() {
                localStorage.setItem(ADMIN_KEY, JSON.stringify(adminState));
            }

            function populateDropdowns() {
                const groups = ['All Students', 'BCA 2nd Sem', 'BCA 4th Sem', 'BCA 6th Sem'];
                const semSel = document.getElementById('admAttSemSelect');
                const prevSem = semSel.value;
                semSel.innerHTML = groups.map(g => `<option value="${escapeHtml(g)}">${escapeHtml(g)}</option>`).join('');
                if (prevSem && groups.includes(prevSem)) semSel.value = prevSem;

                const incSemSel = document.getElementById('incSemSelect');
                const incSems = ['BCA 2nd Sem', 'BCA 4th Sem', 'BCA 6th Sem Sec A', 'BCA 6th Sem Sec B'];
                const prevIncSem = incSemSel.value;
                incSemSel.innerHTML = incSems.map(s => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`).join('');
                if (prevIncSem && incSems.includes(prevIncSem)) incSemSel.value = prevIncSem;

                const filterEl = document.getElementById('filterStudentsSemSelect');
                if (filterEl) {
                    const prev = filterEl.value || 'ALL';
                    filterEl.innerHTML = `<option value="ALL">All Students (${adminState.students.length})</option>` +
                        adminState.students.map(s => `<option value="${escapeHtml(s.roll)}">${escapeHtml(s.name)} (${escapeHtml(s.roll)})</option>`).join('');
                    filterEl.value = prev;
                }

                const onlySel = document.getElementById('onlyTeacherFilterSelect');
                if (onlySel) {
                    const prev = onlySel.value;
                    onlySel.innerHTML = `<option value="ALL">All Managed Faculty</option>` +
                        adminState.faculty.map(f => `<option value="${escapeHtml(f.name)}">${escapeHtml(f.name)}</option>`).join('');
                    if (prev && (prev === 'ALL' || adminState.faculty.some(f => f.name === prev))) onlySel.value = prev;
                }

                const subSel = document.getElementById('admAttSubSelect');
                const prevSub = subSel.value;
                const subs = adminState.subjectsList || ['IT & Web'];
                subSel.innerHTML = subs.map(s => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`).join('');
                if (prevSub && subs.includes(prevSub)) subSel.value = prevSub;
            }

            function renderLoginStatusOverview() {
                document.getElementById('teacherLoginOverviewBody').innerHTML = adminState.faculty.map(f => `
                    <tr>
                        <td>${renderPhotoTag(f.photo, f.name, 44)}</td>
                        <td><b>${escapeHtml(f.name)}</b></td>
                        <td><span class="pill ${f.loggedIn ? 'pill-ok' : 'pill-amber'}">${f.loggedIn ? 'Logged In' : 'Not Logged In'}</span></td>
                    </tr>
                `).join('');

                document.getElementById('studentLoginOverviewBody').innerHTML = adminState.students.map(s => `
                    <tr>
                        <td>${renderPhotoTag(s.photo, s.name, 44)}</td>
                        <td>
                            <b>${escapeHtml(s.name)}</b> (${escapeHtml(s.roll)})<br>
                            <span style="font-size:11.5px; color:var(--text-muted);">Father: ${escapeHtml(s.fatherName || '—')}</span>
                        </td>
                        <td><span class="pill ${s.loggedIn ? 'pill-ok' : 'pill-amber'}">${s.loggedIn ? 'Logged In' : 'Not Logged In'}</span></td>
                    </tr>
                `).join('');
            }

            window.activateTab = function (tabName) {
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                document.getElementById('tab-' + tabName)?.classList.add('active');
                document.querySelectorAll('.nav-btn[data-tab]').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tabName));
                renderAll(false);
            };

            function renderAll(shouldSave = true) {
                populateDropdowns();
                syncAttendanceGridWithStudents();

                const statusBadge = document.getElementById('saveStatusBadge');
                if (sheetLoadedCount > 0) {
                    statusBadge.className = 'pill pill-ok';
                    statusBadge.innerHTML = `<i class="fa-solid fa-check"></i> ${sheetLoadedCount} Sheet Students`;
                } else {
                    statusBadge.className = 'pill pill-amber';
                    statusBadge.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${adminState.students.length} Local/Demo`;
                }

                const diagBox = document.getElementById('sheetSyncDiagBox');
                if (diagBox) {
                    diagBox.innerHTML = `<b>Web App URL:</b> ${escapeHtml(STUDENT_WEB_APP_URL)}<br>`
                        + `<b>Sync Status:</b> ${escapeHtml(lastSyncMessage)} • Active Student Rows: <b>${adminState.students.length}</b>`;
                }

                const currentDayIso = getTodayIso();
                const dateInp = document.getElementById('admAttDateInput');
                if (!dateInp.value || lastKnownSystemDate !== currentDayIso) {
                    dateInp.value = currentDayIso;
                    lastKnownSystemDate = currentDayIso;
                }
                document.getElementById('autoDateBadge').textContent = `Auto Date: ${currentDayIso}`;

                const isOdd = adminState.semesterMode === 'ODD';
                document.getElementById('switchOddSemBtn').classList.toggle('active', isOdd);
                document.getElementById('switchEvenSemBtn').classList.toggle('active', !isOdd);
                document.getElementById('sidebarModeLabel').textContent = isOdd
                    ? `Admin Portal • Odd (${adminState.oddSemWindow})`
                    : `Admin Portal • Even (${adminState.evenSemWindow})`;

                document.getElementById('topMarqueeTrack').innerHTML = adminState.announcements
                    .map(a => `<span><i class="fa-solid fa-bullhorn"></i> [${escapeHtml(a.target || 'All')}] ${escapeHtml(a.title)}: ${escapeHtml(a.message)}</span>`)
                    .join('');

                const pendingRegs = adminState.newRegistrations.filter(r => !r.approved);
                const banner = document.getElementById('newRegistrationAlertBanner');
                const sideBadge = document.getElementById('sidebarPendingBadge');
                if (pendingRegs.length > 0) {
                    banner.classList.add('show');
                    document.getElementById('newRegAlertText').textContent =
                        `${pendingRegs.length} New Registration(s) Awaiting Admin Approval (${pendingRegs.map(r => r.name).join(', ')})`;
                    sideBadge.style.display = 'inline-block';
                    sideBadge.textContent = pendingRegs.length;
                } else {
                    banner.classList.remove('show');
                    sideBadge.style.display = 'none';
                }

                document.getElementById('kpiTotalStudents').textContent = String(sheetLoadedCount > 0 ? sheetLoadedCount : (adminState.totalBcaStudents || 300));
                document.getElementById('kpiTotalFaculty').textContent = String(adminState.faculty.length);
                document.getElementById('kpiPendingVerify').textContent = String(pendingRegs.length);
                const loggedInCount = adminState.faculty.filter(f => f.loggedIn).length + adminState.students.filter(s => s.loggedIn).length;
                document.getElementById('kpiLoggedInUsers').textContent = String(loggedInCount);

                const bunkStudents = adminState.students.filter(s => normalizeStatus(s.status) === 'Bunk');
                document.getElementById('bunkAlertCountBadge').textContent = `${bunkStudents.length} Bunk`;
                document.getElementById('adminBunkStudentsBox').innerHTML = bunkStudents.length
                    ? bunkStudents.map(s => `• <b>${escapeHtml(s.name)}</b> (${escapeHtml(s.roll)}) — Father: ${escapeHtml(s.fatherName || '—')}`).join('<br>')
                    : 'No bunk entries recorded yet.';

                document.getElementById('overviewInchargeSummary').innerHTML = adminState.inchargeAssignments
                    .map(x => `<div class="info-box" style="margin-bottom:8px;"><b>${escapeHtml(x.sem)}:</b> Incharge — <b>${escapeHtml(x.incharge)}</b> | Subject — <b>${escapeHtml(x.subject)}</b></div>`)
                    .join('');

                const attSub = document.getElementById('admAttSubSelect').value;
                const attDate = dateInp.value || currentDayIso;
                document.getElementById('admStudentAttBody').innerHTML = adminState.students.map(s => `
                    <tr>
                        <td>${renderPhotoTag(s.photo, s.name, 44)}</td>
                        <td><b>${escapeHtml(s.name)}</b></td>
                        <td>${escapeHtml(s.roll)}</td>
                        <td>${escapeHtml(s.fatherName || '—')}</td>
                        <td><span class="pill pill-info">${escapeHtml(attSub)}</span></td>
                        <td>${renderStatusPill(s.status)}</td>
                        <td><b>${escapeHtml(s.attendancePct ?? 80)}%</b></td>
                        <td>${escapeHtml(attDate)}</td>
                    </tr>
                `).join('');

                const selectedTeacher = document.getElementById('onlyTeacherFilterSelect').value;
                let managedTeacherRows = getManagedTeacherAttendanceRows();
                if (onlySelectedTeacher && selectedTeacher !== 'ALL') {
                    managedTeacherRows = managedTeacherRows.filter(t => t.teacher === selectedTeacher);
                }
                document.getElementById('teacherAttTableBody').innerHTML = managedTeacherRows.map(t => `
                    <tr>
                        <td>${renderPhotoTag(t.photo, t.teacher, 44)}</td>
                        <td><b>${escapeHtml(t.teacher)}</b></td>
                        <td>${escapeHtml(t.dept)}</td>
                        <td>${escapeHtml(t.date)}</td>
                        <td>${renderStatusPill(t.status)}</td>
                    </tr>
                `).join('');

                document.getElementById('incInchargeSelect').innerHTML = adminState.faculty
                    .map(f => `<option value="${escapeHtml(f.name)}">${escapeHtml(f.name)}</option>`).join('');
                document.getElementById('inchargeAssignmentsBody').innerHTML = adminState.inchargeAssignments
                    .map(x => `<tr><td><b>${escapeHtml(x.sem)}</b></td><td><span class="pill pill-info">${escapeHtml(x.incharge)}</span></td><td><b>${escapeHtml(x.subject)}</b></td></tr>`)
                    .join('');

                document.getElementById('manageFacultyBody').innerHTML = adminState.faculty.map((f, idx) => `
                    <tr>
                        <td>${idx + 1}</td>
                        <td>${renderPhotoTag(f.photo, f.name, 44)}</td>
                        <td><b>${escapeHtml(f.name)}</b></td>
                        <td>${escapeHtml(f.dept)}</td>
                        <td style="display:flex; gap:6px;">
                            <button type="button" class="btn" data-edit-fac="${idx}"><i class="fa-solid fa-pen"></i> Edit</button>
                            <button type="button" class="btn btn-red" data-del-fac="${idx}"><i class="fa-solid fa-trash"></i> Remove</button>
                        </td>
                    </tr>
                `).join('');

                const stuFilter = document.getElementById('filterStudentsSemSelect').value;
                const displayStudents = stuFilter === 'ALL'
                    ? adminState.students
                    : adminState.students.filter(s => String(s.roll) === String(stuFilter));

                document.getElementById('admStudentsTableBody').innerHTML = displayStudents.map(s => {
                    const realIdx = adminState.students.findIndex(x => x.roll === s.roll);
                    return `
                        <tr>
                            <td>${renderPhotoTag(s.photo, s.name, 44)}</td>
                            <td><b>${escapeHtml(s.name)}</b></td>
                            <td>${escapeHtml(s.roll)}</td>
                            <td>${escapeHtml(s.fatherName || '—')}</td>
                            <td><b>${escapeHtml(s.attendancePct ?? 80)}%</b></td>
                            <td><button type="button" class="btn btn-outline" data-more-info="${realIdx}">More Info</button></td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('verifyRegistrationBody').innerHTML = adminState.newRegistrations.map((r, idx) => {
                    const d = r.docs || {};
                    const docCount = [d.cert10th, d.cert12th, d.idCard, d.otherDocs].filter(Boolean).length;
                    return `
                        <tr>
                            <td>${renderPhotoTag(r.photo, r.name, 44)}</td>
                            <td><b>${escapeHtml(r.name)}</b></td>
                            <td>${escapeHtml(r.fatherName || '—')}</td>
                            <td>${escapeHtml(r.program)}</td>
                            <td>
                                <button type="button" class="btn btn-outline" data-inspect-docs="${idx}">
                                    <i class="fa-solid fa-folder-open"></i> Check Docs (${docCount}/4)
                                </button>
                            </td>
                            <td><span class="pill ${r.approved ? 'pill-ok' : 'pill-warn'}">${r.approved ? 'Approved' : 'Pending Approval'}</span></td>
                            <td>
                                <button type="button" class="btn ${r.approved ? 'btn-slate' : 'btn-green'}" data-approve-reg="${idx}">
                                    ${r.approved ? 'Revoke Approval' : 'Approve Registration'}
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                renderLoginStatusOverview();

                document.getElementById('admStudentLeavesBody').innerHTML = adminState.studentLeaves.map((l, i) => {
                    const matchedStu = adminState.students.find(s => String(s.roll) === String(l.roll));
                    const photoUrl = (matchedStu && matchedStu.photo) || l.photo || '';
                    return `
                        <tr>
                            <td>${renderPhotoTag(photoUrl, l.name, 44)}</td>
                            <td><b>${escapeHtml(l.name)}</b></td>
                            <td>${escapeHtml(l.roll)}</td>
                            <td>${escapeHtml(l.details)}</td>
                            <td><span class="pill ${l.status === 'Approved' ? 'pill-ok' : (l.status === 'Rejected' ? 'pill-warn' : 'pill-amber')}">${escapeHtml(l.status)}</span></td>
                            <td style="display:flex; gap:6px;">
                                <button type="button" class="btn btn-green" data-leave-s="${i}" data-decision="Approved">Approve</button>
                                <button type="button" class="btn btn-red" data-leave-s="${i}" data-decision="Rejected">Reject</button>
                            </td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('admTeacherLeavesBody').innerHTML = adminState.teacherLeaves.map((l, i) => `
                    <tr>
                        <td>${renderPhotoTag(l.photo, l.name, 44)}</td>
                        <td><b>${escapeHtml(l.name)}</b></td>
                        <td>${escapeHtml(l.details)}</td>
                        <td><span class="pill ${l.status === 'Approved' ? 'pill-ok' : (l.status === 'Rejected' ? 'pill-warn' : 'pill-amber')}">${escapeHtml(l.status)}</span></td>
                        <td style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-green" data-leave-t="${i}" data-decision="Approved">Approve</button>
                            <button type="button" class="btn btn-red" data-leave-t="${i}" data-decision="Rejected">Reject</button>
                        </td>
                    </tr>
                `).join('');

                document.getElementById('teacherAttendanceRecordBody').innerHTML = getManagedTeacherAttendanceRows().map(t => `
                    <tr>
                        <td>${renderPhotoTag(t.photo, t.teacher, 44)}</td>
                        <td><b>${escapeHtml(t.date)}</b></td>
                        <td><b>${escapeHtml(t.teacher)}</b></td>
                        <td>${escapeHtml(t.dept)}</td>
                        <td>${renderStatusPill(t.status)}</td>
                    </tr>
                `).join('');

                const selectedDayCol = document.getElementById('vaultFilterDateInput').value
                    ? String(new Date(document.getElementById('vaultFilterDateInput').value).getDate())
                    : '';

                const photoByRoll = new Map(adminState.students.map(s => [String(s.roll).trim(), s.photo || '']));

                document.getElementById('studentAttendanceRecordBody').innerHTML = adminState.attendanceGrid.map(row => {
                    const cols = ['12', '13', '14', '15', '16'].map(d => {
                        const val = (row.days && row.days[d]) || 'Present';
                        const highlight = selectedDayCol && selectedDayCol === d ? ' style="background:#eff6ff; font-weight:700;"' : '';
                        return `<td${highlight}>${renderStatusPill(val)}</td>`;
                    }).join('');
                    const photoRaw = photoByRoll.get(String(row.roll).trim()) || '';
                    return `
                        <tr>
                            <td>${renderPhotoTag(photoRaw, row.name, 44)}</td>
                            <td><b>${escapeHtml(row.name)}</b></td>
                            <td>${escapeHtml(row.roll)}</td>
                            <td>${escapeHtml(row.fatherName || '—')}</td>
                            ${cols}
                            <td><b>${escapeHtml(row.pct)}%</b></td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('admAnnouncementsList').innerHTML = adminState.announcements
                    .map(a => `<div class="info-box" style="margin-bottom:8px;"><span class="pill pill-info">${escapeHtml(a.target || 'All')}</span> <b>${escapeHtml(a.title)}:</b> ${escapeHtml(a.message)} <span style="float:right;">${escapeHtml(a.date || currentDayIso)}</span></div>`)
                    .join('');

                document.getElementById('minAttendancePctInput').value = adminState.minAttendancePct ?? 75;
                document.getElementById('oddSemWindowInput').value = adminState.oddSemWindow || 'July – November';
                document.getElementById('evenSemWindowInput').value = adminState.evenSemWindow || 'November – June';
                document.getElementById('noDuesSlipModeSelect').value = adminState.noDuesSlipMode || 'Admin Approval Required';

                document.getElementById('noDuesTableBody').innerHTML = adminState.students.map((s, idx) => `
                    <tr>
                        <td>${renderPhotoTag(s.photo, s.name, 44)}</td>
                        <td><b>${escapeHtml(s.name)}</b></td>
                        <td>${escapeHtml(s.roll)}</td>
                        <td><span class="pill ${s.adminDuesApproved ? 'pill-ok' : 'pill-amber'}">${s.adminDuesApproved ? 'No Dues Approved' : 'Pending No Dues'}</span></td>
                        <td>
                            <button type="button" class="btn ${s.adminDuesApproved ? 'btn-slate' : 'btn-green'}" data-approve-dues="${idx}">
                                ${s.adminDuesApproved ? 'Revoke No Dues' : 'Approve No Dues Slip'}
                            </button>
                        </td>
                    </tr>
                `).join('');

                if (shouldSave) saveAll();
            }

            document.querySelectorAll('.nav-btn[data-tab]').forEach(btn => {
                btn.addEventListener('click', () => window.activateTab(btn.getAttribute('data-tab')));
            });

            document.getElementById('switchOddSemBtn').addEventListener('click', () => {
                adminState.semesterMode = 'ODD';
                renderAll(true);
            });
            document.getElementById('switchEvenSemBtn').addEventListener('click', () => {
                adminState.semesterMode = 'EVEN';
                renderAll(true);
            });

            document.getElementById('onlyBtnFilter').addEventListener('click', () => {
                onlySelectedTeacher = !onlySelectedTeacher;
                document.getElementById('onlyBtnFilter').classList.toggle('active-filter', onlySelectedTeacher);
                renderAll(false);
            });
            document.getElementById('onlyTeacherFilterSelect').addEventListener('change', () => renderAll(false));
            document.getElementById('admAttSemSelect').addEventListener('change', () => renderAll(false));
            document.getElementById('admAttSubSelect').addEventListener('change', () => renderAll(false));
            document.getElementById('filterStudentsSemSelect').addEventListener('change', () => renderAll(false));
            document.getElementById('vaultFilterDateInput').addEventListener('change', () => renderAll(false));
            document.getElementById('clearVaultDateBtn').addEventListener('click', () => {
                document.getElementById('vaultFilterDateInput').value = '';
                renderAll(false);
            });

            document.getElementById('syncSheetStudentsBtn').addEventListener('click', () => syncFromStudentWebApp(true));
            document.getElementById('pullScriptNowBtn').addEventListener('click', () => syncFromStudentWebApp(true));
            document.getElementById('resetLocalCacheBtn').addEventListener('click', () => {
                localStorage.removeItem(ADMIN_KEY);
                adminState = { ...initialState, students: defaultDemoStudents };
                syncFromStudentWebApp(true);
            });

            document.getElementById('assignInchargeForm').addEventListener('submit', e => {
                e.preventDefault();
                const sem = document.getElementById('incSemSelect').value;
                const incharge = document.getElementById('incInchargeSelect').value;
                const subject = document.getElementById('incSubjectInput').value.trim();
                adminState.inchargeAssignments = adminState.inchargeAssignments.filter(x => x.sem !== sem);
                adminState.inchargeAssignments.unshift({ sem, incharge, subject });
                renderAll(true);
                alert(`Updated ${sem} Incharge to ${incharge}.`);
            });

            document.getElementById('facultyForm').addEventListener('submit', e => {
                e.preventDefault();
                const editIdx = Number(document.getElementById('editFacIndex').value);
                const name = document.getElementById('facNameInput').value.trim();
                const dept = document.getElementById('facDeptInput').value.trim();
                const photo = document.getElementById('facPhotoInput').value.trim();

                if (editIdx >= 0 && adminState.faculty[editIdx]) {
                    adminState.faculty[editIdx] = { ...adminState.faculty[editIdx], name, dept, photo };
                } else {
                    adminState.faculty.push({ name, dept, photo, loggedIn: false });
                }
                document.getElementById('editFacIndex').value = '-1';
                document.getElementById('cancelEditFacBtn').style.display = 'none';
                e.target.reset();
                renderAll(true);
            });

            document.getElementById('cancelEditFacBtn').addEventListener('click', () => {
                document.getElementById('editFacIndex').value = '-1';
                document.getElementById('facultyForm').reset();
                document.getElementById('cancelEditFacBtn').style.display = 'none';
            });

            document.getElementById('admPostAnnouncementForm').addEventListener('submit', e => {
                e.preventDefault();
                adminState.announcements.unshift({
                    target: document.getElementById('admAnnTargetSelect').value,
                    title: document.getElementById('admAnnTitleInput').value.trim(),
                    message: document.getElementById('admAnnMsgInput').value.trim(),
                    date: getTodayIso()
                });
                e.target.reset();
                renderAll(true);
            });

            document.getElementById('savePortalRulesBtn').addEventListener('click', () => {
                adminState.minAttendancePct = Number(document.getElementById('minAttendancePctInput').value) || 75;
                adminState.oddSemWindow = document.getElementById('oddSemWindowInput').value.trim() || 'July – November';
                adminState.evenSemWindow = document.getElementById('evenSemWindowInput').value.trim() || 'November – June';
                adminState.noDuesSlipMode = document.getElementById('noDuesSlipModeSelect').value;
                renderAll(true);
                alert('Portal settings and No Dues Slip rule saved.');
            });

            document.getElementById('downloadAttendanceVaultCsvBtn').addEventListener('click', () => {
                const lines = ['Student Name,Roll No,Father Name,12,13,14,15,16,Attendance %'];
                adminState.attendanceGrid.forEach(r => {
                    lines.push(`"${r.name}","${r.roll}","${r.fatherName || '—'}","${r.days['12'] || 'Present'}","${r.days['13'] || 'Present'}","${r.days['14'] || 'Present'}","${r.days['15'] || 'Present'}","${r.days['16'] || 'Present'}","${r.pct}%"`);
                });
                const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `LIMIT_Attendance_Record_${getTodayIso()}.csv`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            });

            function renderDocModalContent(reg) {
                const d = reg.docs || {};
                const items = [
                    { key: 'cert10th', label: '10th Certificate' },
                    { key: 'cert12th', label: '+2 / 12th Certificate' },
                    { key: 'idCard', label: 'Government ID / ID Card' },
                    { key: 'otherDocs', label: 'Other Certificates / Documents' }
                ];
                document.getElementById('docVerifyModalTitle').textContent = `Documents — ${reg.name} (${reg.fatherName})`;
                document.getElementById('docVerifyModalBody').innerHTML = items.map(it => `
                    <div class="doc-check-row">
                        <div>
                            <b>${escapeHtml(it.label)}</b><br>
                            <span style="font-size:12px; color:var(--text-muted);">${d[it.key] ? 'Verified & Attached' : 'Not Verified / Missing'}</span>
                        </div>
                        <button type="button" class="btn ${d[it.key] ? 'btn-green' : 'btn-amber'}" data-toggle-doc="${escapeHtml(it.key)}">
                            ${d[it.key] ? 'Verified' : 'Mark Verified'}
                        </button>
                    </div>
                `).join('');
            }

            document.addEventListener('click', e => {
                const editBtn = e.target.closest('[data-edit-fac]');
                if (editBtn) {
                    const idx = Number(editBtn.getAttribute('data-edit-fac'));
                    const f = adminState.faculty[idx];
                    if (f) {
                        document.getElementById('editFacIndex').value = String(idx);
                        document.getElementById('facNameInput').value = f.name;
                        document.getElementById('facDeptInput').value = f.dept;
                        document.getElementById('facPhotoInput').value = f.photo || '';
                        document.getElementById('cancelEditFacBtn').style.display = 'inline-flex';
                    }
                    return;
                }

                const delBtn = e.target.closest('[data-del-fac]');
                if (delBtn) {
                    const idx = Number(delBtn.getAttribute('data-del-fac'));
                    if (confirm(`Remove ${adminState.faculty[idx].name}?`)) {
                        adminState.faculty.splice(idx, 1);
                        renderAll(true);
                    }
                    return;
                }

                const docInspectBtn = e.target.closest('[data-inspect-docs]');
                if (docInspectBtn) {
                    activeDocRegIdx = Number(docInspectBtn.getAttribute('data-inspect-docs'));
                    const reg = adminState.newRegistrations[activeDocRegIdx];
                    if (reg) {
                        renderDocModalContent(reg);
                        document.getElementById('docVerifyModal').classList.add('open');
                    }
                    return;
                }

                const toggleDocBtn = e.target.closest('[data-toggle-doc]');
                if (toggleDocBtn && activeDocRegIdx >= 0) {
                    const key = toggleDocBtn.getAttribute('data-toggle-doc');
                    const reg = adminState.newRegistrations[activeDocRegIdx];
                    if (reg) {
                        reg.docs = reg.docs || {};
                        reg.docs[key] = !reg.docs[key];
                        renderDocModalContent(reg);
                        renderAll(true);
                    }
                    return;
                }

                const regBtn = e.target.closest('[data-approve-reg]');
                if (regBtn) {
                    const idx = Number(regBtn.getAttribute('data-approve-reg'));
                    const r = adminState.newRegistrations[idx];
                    if (r) {
                        r.approved = !r.approved;
                        renderAll(true);
                    }
                    return;
                }

                const leaveSBtn = e.target.closest('[data-leave-s]');
                if (leaveSBtn) {
                    const idx = Number(leaveSBtn.getAttribute('data-leave-s'));
                    const decision = leaveSBtn.getAttribute('data-decision');
                    if (adminState.studentLeaves[idx]) {
                        adminState.studentLeaves[idx].status = decision;
                        renderAll(true);
                    }
                    return;
                }

                const leaveTBtn = e.target.closest('[data-leave-t]');
                if (leaveTBtn) {
                    const idx = Number(leaveTBtn.getAttribute('data-leave-t'));
                    const decision = leaveTBtn.getAttribute('data-decision');
                    if (adminState.teacherLeaves[idx]) {
                        adminState.teacherLeaves[idx].status = decision;
                        renderAll(true);
                    }
                    return;
                }

                const duesBtn = e.target.closest('[data-approve-dues]');
                if (duesBtn) {
                    const idx = Number(duesBtn.getAttribute('data-approve-dues'));
                    const s = adminState.students[idx];
                    if (s) {
                        s.adminDuesApproved = !s.adminDuesApproved;
                        renderAll(true);
                    }
                    return;
                }

                const viewDemoBtn = e.target.closest('[data-view-demo-cert]');
                if (viewDemoBtn) {
                    const certLabel = viewDemoBtn.getAttribute('data-view-demo-cert');
                    const sName = viewDemoBtn.getAttribute('data-stu-name');
                    const sRoll = viewDemoBtn.getAttribute('data-stu-roll');
                    const previewEl = document.getElementById('demoCertPreviewContainer');
                    if (previewEl) {
                        previewEl.innerHTML = `
                            <div class="cert-preview-box">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <b>Demo Certificate Preview — ${escapeHtml(certLabel)}</b>
                                    <span class="pill pill-ok">Demo Document</span>
                                </div>
                                <p style="font-size:12.5px; color:var(--text-dark); line-height:1.6;">
                                    <b>Institute:</b> Laureate Institute of Management &amp; Information Technology (LIMIT)<br>
                                    <b>Student Name:</b> ${escapeHtml(sName)} &nbsp;|&nbsp; <b>Roll No:</b> ${escapeHtml(sRoll)}<br>
                                    <b>Document Type:</b> ${escapeHtml(certLabel)}<br>
                                    <b>Verification Note:</b> Sample certificate record displayed for admin demonstration.
                                </p>
                            </div>
                        `;
                    }
                    return;
                }

                const moreBtn = e.target.closest('[data-more-info]');
                if (moreBtn) {
                    const s = adminState.students[Number(moreBtn.getAttribute('data-more-info'))];
                    if (s) {
                        document.getElementById('studentModalTitle').textContent = `${s.name} (${s.roll})`;
                        document.getElementById('studentMoreInfoBody').innerHTML = `
                            <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
                                ${renderPhotoTag(s.photo, s.name, 60)}
                                <div>
                                    <div style="font-size:15px; font-weight:700;">${escapeHtml(s.name)}</div>
                                    <div style="font-size:12px; color:var(--text-muted);">Roll No: ${escapeHtml(s.roll)}</div>
                                </div>
                            </div>
                            <div class="detail-grid">
                                <div class="detail-item"><div class="detail-label">Student Name</div><div class="detail-val">${escapeHtml(s.name)}</div></div>
                                <div class="detail-item"><div class="detail-label">Roll No</div><div class="detail-val">${escapeHtml(s.roll)}</div></div>
                                <div class="detail-item"><div class="detail-label">Father's Name</div><div class="detail-val">${escapeHtml(s.fatherName || '—')}</div></div>
                                <div class="detail-item"><div class="detail-label">Attendance %</div><div class="detail-val">${escapeHtml(s.attendancePct ?? 80)}%</div></div>
                                <div class="detail-item">
                                    <div class="detail-label">10th Certificate</div>
                                    <div class="detail-val">${escapeHtml(s.cert10th || '10th Certificate (Demo Available)')}</div>
                                    <button type="button" class="btn btn-outline" style="margin-top:6px; padding:4px 9px;" data-view-demo-cert="10th Certificate" data-stu-name="${escapeHtml(s.name)}" data-stu-roll="${escapeHtml(s.roll)}">View Certificate</button>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">+2 / 12th Certificate</div>
                                    <div class="detail-val">${escapeHtml(s.cert12th || '+2 / 12th Certificate (Demo Available)')}</div>
                                    <button type="button" class="btn btn-outline" style="margin-top:6px; padding:4px 9px;" data-view-demo-cert="+2 / 12th Certificate" data-stu-name="${escapeHtml(s.name)}" data-stu-roll="${escapeHtml(s.roll)}">View Certificate</button>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">ID Proof / Document</div>
                                    <div class="detail-val">${escapeHtml(s.idProof || 'ID Document (Demo Available)')}</div>
                                    <button type="button" class="btn btn-outline" style="margin-top:6px; padding:4px 9px;" data-view-demo-cert="ID Proof Document" data-stu-name="${escapeHtml(s.name)}" data-stu-roll="${escapeHtml(s.roll)}">View Document</button>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Other Certificates</div>
                                    <div class="detail-val">${escapeHtml(s.otherCerts || 'Character Certificate (Demo Available)')}</div>
                                    <button type="button" class="btn btn-outline" style="margin-top:6px; padding:4px 9px;" data-view-demo-cert="Other Certificates" data-stu-name="${escapeHtml(s.name)}" data-stu-roll="${escapeHtml(s.roll)}">View Certificate</button>
                                </div>
                            </div>
                            <div id="demoCertPreviewContainer"></div>
                        `;
                        document.getElementById('studentMoreInfoModal').classList.add('open');
                    }
                }
            });

            document.getElementById('closeStudentModalBtn').addEventListener('click', () => {
                document.getElementById('studentMoreInfoModal').classList.remove('open');
            });
            document.getElementById('closeDocVerifyModalBtn').addEventListener('click', () => {
                document.getElementById('docVerifyModal').classList.remove('open');
            });

            window.addEventListener('storage', e => {
                if (e.key === TEACHER_PORTAL_KEY && pullTeacherSubmittedAttendance()) {
                    renderAll(true);
                }
            });

            setInterval(() => {
                const dayChanged = getTodayIso() !== lastKnownSystemDate;
                const attChanged = pullTeacherSubmittedAttendance();
                if (dayChanged || attChanged) {
                    renderAll(true);
                }
            }, 30000);

            if (SERVER_SYNC_DATA && Array.isArray(SERVER_SYNC_DATA.students) && SERVER_SYNC_DATA.students.length > 0) {
                mergeExternalData(SERVER_SYNC_DATA, 'PHP');
            } else if (Array.isArray(PHP_STUDENTS) && PHP_STUDENTS.length > 0) {
                mergeExternalData(PHP_STUDENTS, 'PHP');
            }
            pullTeacherSubmittedAttendance();
            renderAll(true);
            syncFromStudentWebApp(false);
        })();
    </script>
</body>
</html>