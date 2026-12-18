<?php
$defaultAppsScriptUrl = "https://script.google.com/macros/s/AKfycbzVUJrIZFjeuMRno-FR-PwX-g7ouVuq4rTzD_psOxR2W6szZ2dCy7OrGKQh1QdMGox-/exec";
$serverTeacherRows = [];

$ctx = stream_context_create([
    "http" => [
        "method"  => "GET",
        "timeout" => 12,
        "header"  => "Accept: application/json\r\n"
    ]
]);

$rawResp = @file_get_contents($defaultAppsScriptUrl . "?action=syncAll&type=teacher_attendance", false, $ctx);
if ($rawResp !== false) {
    $parsed = json_decode($rawResp, true);
    if (is_array($parsed)) {
        $payload = isset($parsed["data"]) && is_array($parsed["data"]) ? $parsed["data"] : $parsed;
        if (isset($payload["teacherAttendance"]) && is_array($payload["teacherAttendance"])) {
            $serverTeacherRows = $payload["teacherAttendance"];
        } elseif (array_is_list($payload)) {
            $serverTeacherRows = $payload;
        }
    }
}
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
            gap: 10px; font-size: 12.5px; font-weight: 500; text-align: left;
            cursor: pointer; transition: 0.2s;
        }
        .nav-btn:hover { background: var(--sidebar-hover); color: #fff; }
        .nav-btn.active { background: var(--primary); color: #fff; }

        .main-content { margin-left: 275px; padding: 56px 26px 40px; flex: 1; min-width: 0; }
        .page-header {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 12px; margin-bottom: 20px;
        }
        .page-header h1 { font-size: 22px; font-weight: 700; }
        .page-header p { font-size: 12.5px; color: var(--text-muted); }

        .admin-badge {
            background: #ffffff; border: 1px solid var(--border); padding: 7px 14px;
            border-radius: 999px; font-size: 12px; font-weight: 600;
            display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;
        }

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
            font-size: 13px; background: #f8fafc; color: var(--text-dark);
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
        .btn-outline {
            background: #eff6ff; color: var(--primary-dark); border: 1px solid #bfdbfe;
        }
        .btn-outline:hover { background: #dbeafe; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: middle; }
        th { background: #eff6ff; color: var(--primary-dark); font-weight: 600; }

        .passport-photo {
            width: 44px; height: 44px; border-radius: 50%; object-fit: cover;
            border: 1.5px solid var(--primary); background: #dbeafe; display: block;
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

        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55);
            display: none; align-items: center; justify-content: center; z-index: 300; padding: 16px;
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            background: #ffffff; border-radius: 14px; width: 100%; max-width: 640px;
            max-height: 88vh; overflow-y: auto; border: 1px solid var(--border);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }
        .modal-header {
            padding: 16px 20px; border-bottom: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center;
        }
        .modal-body { padding: 20px; }
        .detail-grid {
            display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 16px;
        }
        .detail-item {
            background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 10px 12px;
        }
        .detail-label { font-size: 11px; color: var(--text-muted); font-weight: 600; }
        .detail-val { font-size: 13px; font-weight: 600; margin-top: 2px; word-break: break-word; }

        @media (max-width: 900px) {
            .sidebar { width: 220px; }
            .main-content, .top-marquee-bar { left: 220px; }
            .grid-2, .grid-3, .grid-4, .detail-grid { grid-template-columns: 1fr; }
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
                <p>Admin Portal • Apps Script Connected</p>
            </div>
        </div>
        <ul class="nav-list">
            <li><button type="button" class="nav-btn active" data-tab="overview"><i class="fa-solid fa-gauge"></i> Dashboard Overview</button></li>
            <li><button type="button" class="nav-btn" data-tab="attendance"><i class="fa-solid fa-user-check"></i> Student Attendance</button></li>
            <li><button type="button" class="nav-btn" data-tab="teacher-attendance"><i class="fa-solid fa-user-clock"></i> Teacher Attendance</button></li>
            <li><button type="button" class="nav-btn" data-tab="timetable-incharge"><i class="fa-solid fa-user-tie"></i> Semester Incharge</button></li>
            <li><button type="button" class="nav-btn" data-tab="faculty"><i class="fa-solid fa-chalkboard-user"></i> Manage Faculty</button></li>
            <li><button type="button" class="nav-btn" data-tab="students"><i class="fa-solid fa-users"></i> Manage Students &amp; Verify</button></li>
            <li><button type="button" class="nav-btn" data-tab="all-activity"><i class="fa-solid fa-clock-rotate-left"></i> All Activity</button></li>
            <li><button type="button" class="nav-btn" data-tab="leaves"><i class="fa-solid fa-envelope-open-text"></i> Leave Approval</button></li>
            <li><button type="button" class="nav-btn" data-tab="announcements"><i class="fa-solid fa-bullhorn"></i> Announcements</button></li>
            <li><button type="button" class="nav-btn" data-tab="attendance-records"><i class="fa-solid fa-database"></i> Attendance Records</button></li>
            <li><button type="button" class="nav-btn" data-tab="settings"><i class="fa-solid fa-gear"></i> Portal Settings</button></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1 id="pageTitle">Dashboard Overview</h1>
                <p id="pageSubtitle">Laureate Institute of Management &amp; IT — Live Synced with Apps Script, Faculty &amp; Student Portals</p>
            </div>
            <div class="admin-badge">
                <i class="fa-solid fa-shield-halved" style="color:var(--primary);"></i>
                <span>Jasbir Singh Jarial</span>
                <button type="button" class="btn btn-slate" id="pullScriptNowBtn" style="padding:4px 10px; font-size:11px;">
                    <i class="fa-solid fa-cloud-arrow-down"></i> Sync Script
                </button>
                <span class="pill pill-ok" id="saveStatusBadge"><i class="fa-solid fa-rotate"></i> Live Synced</span>
            </div>
        </div>

        <!-- 1. OVERVIEW -->
        <section id="tab-overview" class="tab-panel active">
            <div class="grid-4" style="margin-bottom:20px;">
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('students')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Total Students</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--primary);" id="kpiTotalStudents">0</div>
                </div>
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('faculty')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Total Faculty</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--primary);" id="kpiTotalFaculty">0</div>
                </div>
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('leaves')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Pending Leaves</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--warning);" id="kpiPendingLeaves">0</div>
                </div>
                <div class="card" style="margin-bottom:0; cursor:pointer;" onclick="activateTab('all-activity')">
                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;">Recent Logins / Activities</div>
                    <div style="font-size:28px; font-weight:700; margin-top:4px; color:var(--success);" id="kpiActivityCount">0</div>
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
                    <h3><i class="fa-solid fa-user-check" style="color:var(--primary);"></i> Student Attendance Status</h3>
                </div>
                <div class="grid-3" style="margin-bottom:16px;">
                    <div class="form-group">
                        <label>Select Semester</label>
                        <select id="admAttSemSelect" class="form-control">
                            <option value="BCA 2nd Sem" selected>BCA 2nd Sem</option>
                            <option value="BCA 4th Sem">BCA 4th Sem</option>
                            <option value="BCA 6th Sem Sec A">BCA 6th Sem Sec A</option>
                            <option value="BCA 6th Sem Sec B">BCA 6th Sem Sec B</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Select Subject</label>
                        <select id="admAttSubSelect" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label>Attendance Date (Auto-Updates to Current Date)</label>
                        <input type="date" id="admAttDateInput" class="form-control">
                    </div>
                </div>

                <div class="info-box" id="adminBunkBanner" style="margin-bottom:14px;"></div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Semester</th>
                                <th>Subject</th>
                                <th>Status</th>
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
                    <h3><i class="fa-solid fa-user-clock" style="color:var(--primary);"></i> Teacher Attendance (Strictly 6 Faculty)</h3>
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

        <!-- 4. SEMESTER INCHARGE -->
        <section id="tab-timetable-incharge" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-user-tie" style="color:var(--primary);"></i> Assign / Update Semester Incharge &amp; Subject</h3>
                </div>
                <form id="assignInchargeForm" class="grid-4" style="margin-bottom:18px;">
                    <div class="form-group">
                        <label>Semester</label>
                        <select id="incSemSelect" class="form-control">
                            <option value="BCA 2nd Sem" selected>BCA 2nd Sem</option>
                            <option value="BCA 4th Sem">BCA 4th Sem</option>
                            <option value="BCA 6th Sem Sec A">BCA 6th Sem Sec A</option>
                            <option value="BCA 6th Sem Sec B">BCA 6th Sem Sec B</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Semester Incharge</label>
                        <select id="incInchargeSelect" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" id="incSubjectInput" class="form-control" value="IT &amp; Web" required>
                    </div>
                    <div class="form-group" style="justify-content:flex-end;">
                        <button type="submit" class="btn btn-green"><i class="fa-solid fa-check-circle"></i> Save &amp; Sync</button>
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
                    <h3><i class="fa-solid fa-chalkboard-user" style="color:var(--primary);"></i> Manage Faculty (Strictly 6 Faculty)</h3>
                </div>
                <form id="facultyForm" class="grid-4" style="margin-bottom:14px;">
                    <input type="hidden" id="editFacIndex" value="-1">
                    <select id="facNameInput" class="form-control" required>
                        <option value="Bhuvnesh Kumar">Bhuvnesh Kumar</option>
                        <option value="Akshu Dhiman">Akshu Dhiman</option>
                        <option value="Vijay Dhiman">Vijay Dhiman</option>
                        <option value="Ankush Guleria">Ankush Guleria</option>
                        <option value="Akshay Sir">Akshay Sir</option>
                        <option value="Tanvi Dhanotia">Tanvi Dhanotia</option>
                    </select>
                    <input type="text" id="facDeptInput" class="form-control" placeholder="Subject / Role (e.g. IT &amp; Web)" required>
                    <input type="text" id="facPhotoInput" class="form-control" placeholder="Photo URL / Drive Link / Image Path">
                    <div style="display:flex; gap:8px;">
                        <button type="submit" class="btn btn-green" id="saveFacBtn"><i class="fa-solid fa-floppy-disk"></i> Save Faculty</button>
                        <button type="button" class="btn btn-slate" id="cancelEditFacBtn" style="display:none;">Cancel</button>
                    </div>
                </form>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>#</th><th>Photo</th><th>Faculty Name</th><th>Subject / Role</th><th>Action</th></tr>
                        </thead>
                        <tbody id="manageFacultyBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 6. MANAGE STUDENTS & FIRST-LOGIN VERIFICATION + MORE INFO -->
        <section id="tab-students" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-users" style="color:var(--primary);"></i> Manage Students &amp; First-Login Verification</h3>
                </div>
                <div class="info-box" style="margin-bottom:14px;">
                    <b>Verification Rule:</b> Jab student pehli baar login karta hai, tab uska status <b>Pending Verification</b> rehta hai. Verify hone par hi student ko apna Student Dashboard dikhega. Poori detail dekhne ke liye <b>More Info</b> par click karein.
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Roll No</th>
                                <th>Student Name</th>
                                <th>Semester</th>
                                <th>Login Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="admStudentsTableBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 7. ALL ACTIVITY -->
        <section id="tab-all-activity" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);"></i> All Activity (Student Logins &amp; Portal Events — Shared with Teacher)</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Time</th><th>User / Student</th><th>Roll No</th><th>Activity</th><th>Verification Status</th></tr>
                        </thead>
                        <tbody id="admAllActivityBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 8. LEAVE APPROVAL -->
        <section id="tab-leaves" class="tab-panel">
            <div class="info-box" id="leaveApprovalNoticeBox" style="margin-bottom:14px;"></div>
            <div class="grid-2">
                <div class="card">
                    <div class="card-header"><h3>Student Leave Requests</h3></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Student</th><th>Details</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody id="admStudentLeavesBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Teacher Leave Requests</h3></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Teacher</th><th>Details</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody id="admTeacherLeavesBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- 9. ANNOUNCEMENTS -->
        <section id="tab-announcements" class="tab-panel">
            <div class="card">
                <div class="card-header"><h3>Post Announcement</h3></div>
                <form id="admPostAnnouncementForm" class="grid-3" style="margin-bottom:14px;">
                    <input type="text" id="admAnnTitleInput" class="form-control" placeholder="Notice Title" required>
                    <input type="text" id="admAnnMsgInput" class="form-control" placeholder="Notice Message" required>
                    <button type="submit" class="btn btn-green"><i class="fa-solid fa-paper-plane"></i> Post Notice</button>
                </form>
                <div id="admAnnouncementsList"></div>
            </div>
        </section>

        <!-- 10. ATTENDANCE RECORDS (ALL DATES + ABSENT LIST + GOOGLE SHEET LINK) -->
        <section id="tab-attendance-records" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-database" style="color:var(--primary);"></i> Student Attendance Record (All Dates)</h3>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <input type="date" id="vaultFilterDateInput" class="form-control" style="width:170px;" title="Filter by Date (Clear to view ALL dates)">
                        <button type="button" class="btn btn-slate" id="clearVaultDateBtn">Show All Dates</button>
                        <a href="https://docs.google.com/spreadsheets/d/1f8k3r7m9n2p4q6s8t0v2w4x6y8z0a2b4c6d8e0f2g4h/edit" target="_blank" rel="noopener noreferrer" class="btn btn-green" id="openStudentAttendanceSheetLink">
                            <i class="fa-solid fa-table"></i> Open Student Google Sheet
                        </a>
                        <button type="button" class="btn" id="downloadAttendanceVaultCsvBtn">
                            <i class="fa-solid fa-download"></i> Download All Dates CSV
                        </button>
                    </div>
                </div>

                <div class="info-box" id="absentByDateSummaryBox" style="margin-bottom:14px;"></div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Date</th><th>Student</th><th>Semester &amp; Subject</th><th>Marked By</th><th>Status</th></tr>
                        </thead>
                        <tbody id="studentAttendanceRecordBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-user-clock" style="color:var(--primary);"></i> Teacher Attendance Record (All Dates)</h3>
                    <a href="https://docs.google.com/spreadsheets/d/1f8k3r7m9n2p4q6s8t0v2w4x6y8z0a2b4c6d8e0f2g4h/edit" target="_blank" rel="noopener noreferrer" class="btn" id="openTeacherAttendanceSheetLink">
                        <i class="fa-solid fa-table"></i> Open Teacher Google Sheet
                    </a>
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
        </section>

        <!-- 11. SETTINGS -->
        <section id="tab-settings" class="tab-panel">
            <div class="card">
                <div class="card-header"><h3>Google Apps Script &amp; Google Sheet URLs</h3></div>
                <div class="grid-3" style="margin-bottom:14px;">
                    <div class="form-group">
                        <label>Google Apps Script Web App URL</label>
                        <input type="url" id="appsScriptWebAppUrlInput" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Student Attendance Google Sheet URL (https://docs.google.com/spreadsheets/d/.../edit)</label>
                        <input type="url" id="studentSheetEditUrlInput" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Teacher Attendance Google Sheet URL (https://docs.google.com/spreadsheets/d/.../edit)</label>
                        <input type="url" id="teacherSheetEditUrlInput" class="form-control">
                    </div>
                </div>
                <button type="button" class="btn btn-green" id="saveAdminSheetLinksBtn"><i class="fa-solid fa-save"></i> Save Script &amp; Sheet Links</button>
            </div>
        </section>
    </main>

    <!-- Student More Info Modal -->
    <div class="modal-backdrop" id="studentMoreInfoModal" role="dialog" aria-modal="true" aria-labelledby="studentModalTitle">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="studentModalTitle" style="font-size:16px; font-weight:700;">Student More Info</h3>
                <button type="button" class="btn btn-slate" id="closeStudentModalBtn" style="padding:5px 10px;">
                    <i class="fa-solid fa-xmark"></i> Close
                </button>
            </div>
            <div class="modal-body" id="studentMoreInfoBody"></div>
        </div>
    </div>

    <script>
        (function () {
            const DEFAULT_APPS_SCRIPT_URL = <?= json_encode($defaultAppsScriptUrl) ?>;
            const SERVER_TEACHER_ROWS = <?= json_encode($serverTeacherRows) ?>;
            const ADMIN_NAME = 'Jasbir Singh Jarial';
            const SYNC_BUS_KEY = 'limit_portal_sync_bridge_v1';
            const ADMIN_KEY = 'limit_admin_dashboard_v20';
            const TEACHER_PORTAL_KEY = 'limit_faculty_portal_v9';
            const TEACHER_ATT_KEY = 'limit_admin_faculty_attendance_v2';
            const SHARED_STUDENTS_KEY = 'limit_shared_students_v1';
            const STUDENT_ATT_KEY = 'limit_student_attendance_v1';
            const INCHARGE_ASSIGN_KEY = 'limit_incharge_assignments_v1';
            const ADMIN_ANNOUNCEMENTS_KEY = 'limit_admin_announcements_v1';
            const SHARED_LEAVES_KEY = 'limit_shared_leaves_v1';
            const ALL_ACTIVITY_KEY = 'limit_shared_all_activity_v1';

            const DEFAULT_SHEET_EDIT_URL = 'https://docs.google.com/spreadsheets/d/1f8k3r7m9n2p4q6s8t0v2w4x6y8z0a2b4c6d8e0f2g4h/edit';

            // Strictly 6 faculty members
            const SIX_FACULTY = [
                { key: 'bhuvnesh kumar', canonical: 'Bhuvnesh Kumar', defaultDept: 'BCA 4th Sem Incharge • OS' },
                { key: 'akshu dhiman',   canonical: 'Akshu Dhiman',   defaultDept: 'BCA 6th Sem Sec B Incharge' },
                { key: 'vijay dhiman',   canonical: 'Vijay Dhiman',   defaultDept: 'BCA 6th Sem Sec A Incharge' },
                { key: 'ankush guleria', canonical: 'Ankush Guleria', defaultDept: 'BCA Faculty' },
                { key: 'akshay sir',     canonical: 'Akshay Sir',     defaultDept: 'BCA Faculty' },
                { key: 'tanvi dhanotia', canonical: 'Tanvi Dhanotia', defaultDept: 'BCA 2nd Sem Incharge • IT & Web' }
            ];

            const NAME_MAP = {
                'bhuvnesh': 'bhuvnesh kumar',
                'bhuvnesh kumar': 'bhuvnesh kumar',
                'akshu': 'akshu dhiman',
                'akshu dhiman': 'akshu dhiman',
                'akshat': 'akshu dhiman',
                'akshat dhiman': 'akshu dhiman',
                'vijay': 'vijay dhiman',
                'vijay dhiman': 'vijay dhiman',
                'vijay diwan': 'vijay dhiman',
                'ankush': 'ankush guleria',
                'ankush guleria': 'ankush guleria',
                'akshay': 'akshay sir',
                'akshay sir': 'akshay sir',
                'akshay kumar': 'akshay sir',
                'tanvi': 'tanvi dhanotia',
                'tanvi dhanotia': 'tanvi dhanotia'
            };

            function matchSixFaculty(rawName) {
                const k = String(rawName || '').replace(/\s+/g, ' ').trim().toLowerCase();
                if (!k) return null;
                const targetKey = NAME_MAP[k] || k;
                return SIX_FACULTY.find(item => item.key === targetKey) || null;
            }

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

            function toDirectImageUrl(rawUrl, fallbackName) {
                const u = String(rawUrl || '').trim();
                if (u) {
                    const idMatch = u.match(/[?&]id=([a-zA-Z0-9_-]+)/) || u.match(/\/d\/([a-zA-Z0-9_-]+)/);
                    if (idMatch && idMatch[1]) {
                        return `https://drive.google.com/thumbnail?id=${encodeURIComponent(idMatch[1])}&sz=w240`;
                    }
                    if (/^(https?:\/\/|data:image\/|images\/|\.{0,2}\/)/i.test(u)) {
                        return u;
                    }
                }
                return makeInitialsAvatar(fallbackName);
            }

            function getTodayIso() {
                const d = new Date();
                return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            }

            let trackedDate = getTodayIso();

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

            const initialState = {
                appsScriptUrl: DEFAULT_APPS_SCRIPT_URL,
                studentSheetUrl: DEFAULT_SHEET_EDIT_URL,
                teacherSheetUrl: DEFAULT_SHEET_EDIT_URL,
                faculty: SIX_FACULTY.map(t => ({
                    name: t.canonical,
                    dept: t.defaultDept,
                    photo: ''
                })),
                inchargeAssignments: [
                    { sem: 'BCA 2nd Sem', incharge: 'Tanvi Dhanotia', subject: 'IT & Web' },
                    { sem: 'BCA 4th Sem', incharge: 'Bhuvnesh Kumar', subject: 'Operating Systems' },
                    { sem: 'BCA 6th Sem Sec A', incharge: 'Vijay Dhiman', subject: 'Project / AI' },
                    { sem: 'BCA 6th Sem Sec B', incharge: 'Akshu Dhiman', subject: 'Cloud Computing' }
                ],
                students: [
                    { roll: '6261110001', name: 'Aakriti Thakur', sem: 'BCA 2nd Sem', status: 'Present', verified: true, firstLoginDone: true, photo: '', phone: '—', email: '—', address: 'Kangra, HP' },
                    { roll: '6261110002', name: 'Abhinash', sem: 'BCA 2nd Sem', status: 'Bunk', verified: true, firstLoginDone: true, photo: '', phone: '—', email: '—', address: 'Kangra, HP' },
                    { roll: '6261110003', name: 'Abhishek Chaudhary', sem: 'BCA 2nd Sem', status: 'Absent', verified: false, firstLoginDone: true, photo: '', phone: '—', email: '—', address: 'Kangra, HP' },
                    { roll: '6261110301', name: 'Muskan Rajput', sem: 'BCA 6th Sem Sec A', status: 'Present', verified: true, firstLoginDone: true, photo: '', phone: '—', email: '—', address: 'Fakloh, Jawalamukhi, Kangra, HP' }
                ],
                teacherAttendance: SIX_FACULTY.map(t => ({
                    teacher: t.canonical,
                    dept: t.defaultDept,
                    date: getTodayIso(),
                    status: 'Present',
                    photo: ''
                })),
                leaves: [
                    { id: 101, role: 'Student', applicant: 'Abhishek Chaudhary (BCA 2nd Sem)', info: `${getTodayIso()} — Medical leave`, status: 'Pending', notice: '' },
                    { id: 201, role: 'Teacher', applicant: 'Tanvi Dhanotia (BCA 2nd Sem • IT & Web)', info: `${getTodayIso()} — Academic work`, status: 'Pending', notice: '' }
                ],
                announcements: [
                    { title: 'Notice', message: 'Laureate Institute of Management & IT — Admin & Teacher Portal Sync Active', date: getTodayIso() }
                ],
                semesterSubjects: {
                    'BCA 2nd Sem': ['IT & Web', 'Data Structures', 'Probability & Statistics', 'EVS'],
                    'BCA 4th Sem': ['Operating Systems', 'Computer Networks', 'Java Programming'],
                    'BCA 6th Sem Sec A': ['Project', 'Cloud Computing'],
                    'BCA 6th Sem Sec B': ['Project', 'Cloud Computing']
                }
            };

            function safeParse(key, fallback) {
                try {
                    const raw = localStorage.getItem(key);
                    return raw ? JSON.parse(raw) : fallback;
                } catch (_) {
                    return fallback;
                }
            }

            // Load from newest key first, fallback to older key, then strictly enforce the 6 faculty
            const loadedAdmin = safeParse(ADMIN_KEY, null) || safeParse('limit_admin_dashboard_v19', null) || {};
            let adminState = { ...initialState, ...loadedAdmin };
            if (!adminState.appsScriptUrl) adminState.appsScriptUrl = DEFAULT_APPS_SCRIPT_URL;
            let studentAttLog = safeParse(STUDENT_ATT_KEY, []);
            let activityLog = safeParse(ALL_ACTIVITY_KEY, []);

            // Returns strictly 6 faculty objects (never duplicates, never extra teachers)
            function strictSixFacultyOnly(list) {
                const map = new Map();
                (list || []).forEach(f => {
                    if (!f || typeof f !== 'object') return;
                    const m = matchSixFaculty(f.name || f.teacher || f.teacherName);
                    if (!m) return;
                    const prev = map.get(m.key);
                    map.set(m.key, {
                        name: m.canonical,
                        dept: String(f.dept || f.role || (prev && prev.dept) || m.defaultDept).trim() || m.defaultDept,
                        photo: String(f.photo || f.photoUrl || (prev && prev.photo) || '').trim()
                    });
                });
                return SIX_FACULTY.map(t => map.get(t.key) || {
                    name: t.canonical,
                    dept: t.defaultDept,
                    photo: ''
                });
            }

            // Returns strictly 6 teacher attendance rows (merged by canonical name)
            function strictSixTeacherAttendance(rows) {
                const facList = strictSixFacultyOnly(adminState.faculty);
                const facMap = new Map(facList.map(f => [matchSixFaculty(f.name).key, f]));
                const map = new Map();

                (rows || []).forEach(r => {
                    if (!r || typeof r !== 'object') return;
                    const rawName = r.teacher || r.teacherName || r['Teacher Name'] || r.name || '';
                    const m = matchSixFaculty(rawName);
                    if (!m) return;

                    const facInfo = facMap.get(m.key);
                    const dept = String(r.dept || r.role || r['Role / Subject'] || (facInfo && facInfo.dept) || m.defaultDept).trim() || m.defaultDept;
                    const date = String(r.date || r.Date || getTodayIso()).trim();
                    const status = normalizeStatus(r.status || r.Status);
                    const photo = String(r.photo || r.Photo || r.photoUrl || (facInfo && facInfo.photo) || '').trim();

                    if (!map.has(m.key)) {
                        map.set(m.key, { teacher: m.canonical, dept, date, status, photo });
                    } else {
                        const prev = map.get(m.key);
                        if (!prev.photo && photo) prev.photo = photo;
                        if (date >= prev.date) {
                            prev.date = date;
                            prev.status = status;
                            if (dept) prev.dept = dept;
                        }
                    }
                });

                return SIX_FACULTY.map(t => map.get(t.key) || {
                    teacher: t.canonical,
                    dept: (facMap.get(t.key) && facMap.get(t.key).dept) || t.defaultDept,
                    date: getTodayIso(),
                    status: 'Present',
                    photo: (facMap.get(t.key) && facMap.get(t.key).photo) || ''
                });
            }

            adminState.faculty = strictSixFacultyOnly(adminState.faculty);
            adminState.teacherAttendance = strictSixTeacherAttendance(adminState.teacherAttendance);

            function getScriptUrl() {
                return (adminState.appsScriptUrl || DEFAULT_APPS_SCRIPT_URL).trim();
            }

            function setBadge(text, ok) {
                const el = document.getElementById('saveStatusBadge');
                if (!el) return;
                el.className = `pill ${ok ? 'pill-ok' : 'pill-amber'}`;
                el.innerHTML = `<i class="fa-solid ${ok ? 'fa-rotate' : 'fa-triangle-exclamation'}"></i> ${escapeHtml(text)}`;
            }

            async function pushToAppsScript(payload) {
                const url = getScriptUrl();
                if (!url) return;
                try {
                    await fetch(url, {
                        method: 'POST',
                        mode: 'no-cors',
                        headers: { 'Content-Type': 'text/plain;charset=utf-8' },
                        body: JSON.stringify({
                            ...payload,
                            adminName: ADMIN_NAME,
                            syncedAt: new Date().toISOString()
                        })
                    });
                    setBadge('Script Synced', true);
                } catch (_) {
                    setBadge('Local + Script Queued', false);
                }
            }

            function mergeRemoteData(data) {
                if (!data || typeof data !== 'object') return;
                let changed = false;

                if (Array.isArray(data.students) && data.students.length) {
                    const byRoll = new Map(adminState.students.map(s => [String(s.roll || s.name).toLowerCase(), s]));
                    data.students.forEach(rs => {
                        const key = String(rs.roll || rs.name || '').toLowerCase();
                        const prev = byRoll.get(key) || {};
                        byRoll.set(key, {
                            ...prev,
                            roll: rs.roll || rs.rollNo || prev.roll,
                            name: rs.name || rs.studentName || prev.name,
                            sem: rs.sem || rs.semester || prev.sem || 'BCA 2nd Sem',
                            status: normalizeStatus(rs.status || prev.status),
                            verified: typeof rs.verified === 'boolean' ? rs.verified : Boolean(prev.verified),
                            firstLoginDone: typeof rs.firstLoginDone === 'boolean' ? rs.firstLoginDone : Boolean(prev.firstLoginDone),
                            photo: rs.photo || rs.photoUrl || prev.photo || '',
                            phone: rs.phone || rs.mobile || prev.phone || '—',
                            email: rs.email || prev.email || '—',
                            address: rs.address || prev.address || '—'
                        });
                    });
                    adminState.students = Array.from(byRoll.values());
                    changed = true;
                }

                if (Array.isArray(data.faculty) && data.faculty.length) {
                    adminState.faculty = strictSixFacultyOnly([...adminState.faculty, ...data.faculty]);
                    changed = true;
                }

                if (Array.isArray(data.inchargeAssignments) && data.inchargeAssignments.length) {
                    adminState.inchargeAssignments = data.inchargeAssignments.map(a => {
                        const m = matchSixFaculty(a.incharge);
                        return m ? { ...a, incharge: m.canonical } : a;
                    });
                    changed = true;
                }

                if (Array.isArray(data.attendanceLog) && data.attendanceLog.length) {
                    const existing = new Set(studentAttLog.map(r => `${r.date}|${r.roll}|${r.subject}|${r.status}`));
                    data.attendanceLog.forEach(session => {
                        const dt = session.date || getTodayIso();
                        const sub = session.subject || 'IT & Web';
                        const sem = session.sem || 'BCA 2nd Sem';
                        const by = session.faculty || session.markedBy || 'Faculty';
                        const recs = Array.isArray(session.records) ? session.records : [session];
                        recs.forEach(rec => {
                            const roll = rec.roll || rec.rollNo;
                            const name = rec.name || rec.studentName;
                            if (!roll && !name) return;
                            const st = normalizeStatus(rec.status);
                            const uniq = `${dt}|${roll}|${sub}|${st}`;
                            if (!existing.has(uniq)) {
                                existing.add(uniq);
                                studentAttLog.unshift({ date: dt, roll, name, sem, subject: sub, markedBy: by, status: st });
                            }
                        });
                    });
                    changed = true;
                }

                if (Array.isArray(data.teacherAttendance) && data.teacherAttendance.length) {
                    adminState.teacherAttendance = strictSixTeacherAttendance([...data.teacherAttendance, ...adminState.teacherAttendance]);
                    changed = true;
                }

                if (Array.isArray(data.leaves) && data.leaves.length) {
                    data.leaves.forEach(lv => {
                        const idx = adminState.leaves.findIndex(x => String(x.id) === String(lv.id));
                        if (idx >= 0) adminState.leaves[idx] = { ...adminState.leaves[idx], ...lv };
                        else adminState.leaves.unshift(lv);
                    });
                    changed = true;
                }

                if (Array.isArray(data.activityLog) && data.activityLog.length) {
                    activityLog = data.activityLog;
                    changed = true;
                }

                if (changed) {
                    saveAll(false);
                    renderAll(false);
                }
            }

            async function pullFromAppsScript() {
                const url = getScriptUrl();
                if (!url) return;
                try {
                    const res = await fetch(`${url}?action=syncAll&t=${Date.now()}`, { method: 'GET' });
                    if (!res.ok) return;
                    const text = await res.text();
                    const parsed = JSON.parse(text);
                    mergeRemoteData(parsed.data || parsed);
                    setBadge('Script Synced', true);
                } catch (_) {
                    // Keep local sync active
                }
            }

            function pullFromTeacherPortal() {
                const tp = safeParse(TEACHER_PORTAL_KEY, null);
                if (!tp || typeof tp !== 'object') return;

                if (Array.isArray(tp.students) && tp.students.length) {
                    const mapByRoll = new Map(adminState.students.map(s => [String(s.roll).toLowerCase(), s]));
                    tp.students.forEach(ts => {
                        const key = String(ts.roll || ts.name || '').toLowerCase();
                        const prev = mapByRoll.get(key) || {};
                        mapByRoll.set(key, {
                            ...prev,
                            roll: ts.roll || prev.roll,
                            name: ts.name || prev.name,
                            sem: ts.sem || prev.sem || 'BCA 2nd Sem',
                            status: normalizeStatus(ts.status || prev.status),
                            verified: typeof ts.verified === 'boolean' ? ts.verified : Boolean(prev.verified),
                            firstLoginDone: typeof ts.firstLoginDone === 'boolean' ? ts.firstLoginDone : Boolean(prev.firstLoginDone),
                            photo: ts.photo || ts.photoUrl || prev.photo || '',
                            phone: ts.phone || ts.mobile || prev.phone || '—',
                            email: ts.email || prev.email || '—',
                            address: ts.address || prev.address || '—'
                        });
                    });
                    adminState.students = Array.from(mapByRoll.values());
                }

                if (Array.isArray(tp.attendanceLog) && tp.attendanceLog.length) {
                    const existingKeys = new Set(studentAttLog.map(r => `${r.date}|${r.roll}|${r.subject}|${r.status}`));
                    tp.attendanceLog.forEach(session => {
                        const dt = session.date || getTodayIso();
                        const sub = session.subject || 'IT & Web';
                        const sem = session.sem || 'BCA 2nd Sem';
                        const by = session.faculty || 'Tanvi Dhanotia';
                        (session.records || []).forEach(rec => {
                            const st = normalizeStatus(rec.status);
                            const uniq = `${dt}|${rec.roll}|${sub}|${st}`;
                            if (!existingKeys.has(uniq)) {
                                existingKeys.add(uniq);
                                studentAttLog.unshift({
                                    date: dt,
                                    roll: rec.roll,
                                    name: rec.name,
                                    sem,
                                    subject: sub,
                                    markedBy: by,
                                    status: st
                                });
                            }
                        });
                    });
                }

                if (tp.myAttendanceByTeacher && typeof tp.myAttendanceByTeacher === 'object') {
                    const incoming = Object.values(tp.myAttendanceByTeacher).filter(Boolean).map(entry => {
                        const m = matchSixFaculty(entry.faculty);
                        if (!m) return null;
                        const facObj = adminState.faculty.find(f => matchSixFaculty(f.name)?.key === m.key);
                        return {
                            teacher: m.canonical,
                            dept: (facObj && facObj.dept) || m.defaultDept,
                            date: entry.date || getTodayIso(),
                            status: entry.status === 'Present' ? 'Present' : 'On Leave',
                            photo: (facObj && facObj.photo) || entry.photo || ''
                        };
                    }).filter(Boolean);
                    adminState.teacherAttendance = strictSixTeacherAttendance([...incoming, ...adminState.teacherAttendance]);
                }

                if (Array.isArray(tp.facultyLeaves) && tp.facultyLeaves.length) {
                    tp.facultyLeaves.forEach(fl => {
                        const m = matchSixFaculty(fl.faculty);
                        const displayName = m ? m.canonical : String(fl.faculty || 'Faculty');
                        const id = fl.id || `fl_${displayName}_${fl.date}`;
                        const existing = adminState.leaves.find(l => String(l.id) === String(id));
                        if (!existing) {
                            adminState.leaves.unshift({
                                id,
                                role: 'Teacher',
                                applicant: `${displayName} (${fl.facultyId || 'Faculty'})`,
                                info: `${fl.date || getTodayIso()} — ${fl.reason || 'Leave Request'}`,
                                status: fl.status || 'Pending',
                                notice: ''
                            });
                        } else if (fl.status && existing.status === 'Pending') {
                            existing.status = fl.status;
                        }
                    });
                }

                if (Array.isArray(tp.leaves) && tp.leaves.length) {
                    tp.leaves.forEach(sl => {
                        if (sl.sentToAdmin) {
                            const id = `stu_lv_${sl.id}`;
                            const existing = adminState.leaves.find(l => String(l.id) === String(id));
                            if (!existing) {
                                adminState.leaves.unshift({
                                    id,
                                    role: 'Student',
                                    applicant: `${sl.student} (${sl.courseSem})`,
                                    info: `${getTodayIso()} — ${sl.reason}`,
                                    status: sl.status || 'Pending',
                                    notice: ''
                                });
                            }
                        }
                    });
                }

                if (Array.isArray(tp.activityLog) && tp.activityLog.length) {
                    activityLog = tp.activityLog;
                }
            }

            function pushToTeacherPortal() {
                try {
                    const tp = safeParse(TEACHER_PORTAL_KEY, {}) || {};
                    tp.syncedFaculty = strictSixFacultyOnly(adminState.faculty);
                    tp.syncedIncharges = adminState.inchargeAssignments;
                    tp.syncedAnnouncements = adminState.announcements;
                    tp.syncedStudentSheetUrl = adminState.studentSheetUrl;
                    tp.syncedTeacherSheetUrl = adminState.teacherSheetUrl;
                    tp.syncedAppsScriptUrl = getScriptUrl();

                    if (Array.isArray(tp.students)) {
                        const admMap = new Map(adminState.students.map(s => [String(s.roll || s.name).toLowerCase(), s]));
                        tp.students = tp.students.map(ts => {
                            const match = admMap.get(String(ts.roll || ts.name).toLowerCase());
                            return match ? { ...ts, verified: Boolean(match.verified), status: match.status || ts.status, photo: match.photo || ts.photo || '' } : ts;
                        });
                    }

                    if (Array.isArray(tp.facultyLeaves)) {
                        tp.facultyLeaves = tp.facultyLeaves.map(fl => {
                            const m = matchSixFaculty(fl.faculty);
                            const displayName = m ? m.canonical : String(fl.faculty || 'Faculty');
                            const id = fl.id || `fl_${displayName}_${fl.date}`;
                            const admLv = adminState.leaves.find(l => String(l.id) === String(id));
                            return admLv ? { ...fl, status: admLv.status, adminNotice: admLv.notice || '' } : fl;
                        });
                    }

                    if (Array.isArray(tp.leaves)) {
                        tp.leaves = tp.leaves.map(sl => {
                            const admLv = adminState.leaves.find(l => String(l.id) === `stu_lv_${sl.id}`);
                            return admLv ? { ...sl, status: admLv.status, adminNotice: admLv.notice || '' } : sl;
                        });
                    }

                    localStorage.setItem(TEACHER_PORTAL_KEY, JSON.stringify(tp));
                    localStorage.setItem(SYNC_BUS_KEY, JSON.stringify({ updatedAt: Date.now(), source: 'admin', scriptUrl: getScriptUrl() }));
                } catch (_) {}
            }

            function saveAll(shouldPushScript = true) {
                try {
                    adminState.faculty = strictSixFacultyOnly(adminState.faculty);
                    adminState.teacherAttendance = strictSixTeacherAttendance(adminState.teacherAttendance);
                    localStorage.setItem(ADMIN_KEY, JSON.stringify(adminState));
                    localStorage.setItem(TEACHER_ATT_KEY, JSON.stringify(adminState.teacherAttendance));
                    localStorage.setItem(SHARED_STUDENTS_KEY, JSON.stringify(adminState.students));
                    localStorage.setItem(STUDENT_ATT_KEY, JSON.stringify(studentAttLog));
                    localStorage.setItem(INCHARGE_ASSIGN_KEY, JSON.stringify(adminState.inchargeAssignments));
                    localStorage.setItem(ADMIN_ANNOUNCEMENTS_KEY, JSON.stringify(adminState.announcements));
                    localStorage.setItem(SHARED_LEAVES_KEY, JSON.stringify(adminState.leaves));
                    localStorage.setItem(ALL_ACTIVITY_KEY, JSON.stringify(activityLog));
                    pushToTeacherPortal();
                    if (shouldPushScript) {
                        pushToAppsScript({
                            action: 'syncAdminState',
                            faculty: adminState.faculty,
                            inchargeAssignments: adminState.inchargeAssignments,
                            students: adminState.students,
                            studentAttendanceLog: studentAttLog,
                            teacherAttendance: adminState.teacherAttendance,
                            leaves: adminState.leaves,
                            announcements: adminState.announcements,
                            activityLog
                        });
                    }
                } catch (_) {}
            }

            function syncSubjectOptions() {
                const sem = document.getElementById('admAttSemSelect').value;
                const subSel = document.getElementById('admAttSubSelect');
                const subs = adminState.semesterSubjects[sem] || ['IT & Web'];
                subSel.innerHTML = subs.map(s => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`).join('');
            }

            function openStudentMoreInfo(idx) {
                const s = adminState.students[idx];
                if (!s) return;

                const avatarSrc = toDirectImageUrl(s.photo, s.name);
                const stuHistory = studentAttLog.filter(r => String(r.roll) === String(s.roll));
                const presentCount = stuHistory.filter(r => normalizeStatus(r.status) === 'Present').length;
                const absentCount = stuHistory.filter(r => normalizeStatus(r.status) === 'Absent').length;
                const bunkCount = stuHistory.filter(r => normalizeStatus(r.status) === 'Bunk').length;
                const leaveCount = stuHistory.filter(r => normalizeStatus(r.status) === 'On Leave').length;

                document.getElementById('studentModalTitle').textContent = `Student More Info — ${s.name}`;
                document.getElementById('studentMoreInfoBody').innerHTML = `
                    <div style="display:flex; align-items:center; gap:14px; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--border);">
                        <img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(s.name)}" class="passport-photo" style="width:64px; height:64px;" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${escapeHtml(makeInitialsAvatar(s.name))}';">
                        <div>
                            <div style="font-size:17px; font-weight:700;">${escapeHtml(s.name)}</div>
                            <div style="font-size:12.5px; color:var(--text-muted);">Roll No: <b>${escapeHtml(s.roll)}</b> • ${escapeHtml(s.sem)}</div>
                            <div style="margin-top:6px;">
                                <span class="pill ${s.verified ? 'pill-ok' : 'pill-warn'}">${s.verified ? 'Verified Student' : 'Pending Verification'}</span>
                                ${renderStatusPill(s.status)}
                            </div>
                        </div>
                    </div>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Roll Number</div>
                            <div class="detail-val">${escapeHtml(s.roll || '—')}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Semester / Section</div>
                            <div class="detail-val">${escapeHtml(s.sem || '—')}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Phone / Contact</div>
                            <div class="detail-val">${escapeHtml(s.phone || '—')}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-val">${escapeHtml(s.email || '—')}</div>
                        </div>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <div class="detail-label">Address</div>
                            <div class="detail-val">${escapeHtml(s.address || '—')}</div>
                        </div>
                    </div>

                    <div class="info-box" style="margin-bottom:14px;">
                        <b>Attendance Summary:</b> Present: <b>${presentCount}</b> | Absent: <b>${absentCount}</b> | Bunk: <b>${bunkCount}</b> | Leave: <b>${leaveCount}</b>
                    </div>

                    <div style="font-size:13px; font-weight:600; margin-bottom:8px;">Recent Attendance Log</div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Date</th><th>Subject</th><th>Marked By</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                ${stuHistory.length ? stuHistory.slice(0, 10).map(h => `
                                    <tr>
                                        <td>${escapeHtml(h.date || '')}</td>
                                        <td>${escapeHtml(h.subject || '')}</td>
                                        <td>${escapeHtml(h.markedBy || 'Faculty')}</td>
                                        <td>${renderStatusPill(h.status)}</td>
                                    </tr>
                                `).join('') : `<tr><td colspan="4" style="color:var(--text-muted);">No attendance history logged yet.</td></tr>`}
                            </tbody>
                        </table>
                    </div>
                `;
                document.getElementById('studentMoreInfoModal').classList.add('open');
            }

            window.activateTab = function (tabName) {
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                document.getElementById('tab-' + tabName)?.classList.add('active');
                document.querySelectorAll('.nav-btn[data-tab]').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tabName));
                renderAll(false);
            };

            function renderAll(shouldSave = true) {
                const nowIso = getTodayIso();
                const dateInp = document.getElementById('admAttDateInput');
                if (nowIso !== trackedDate) {
                    trackedDate = nowIso;
                    dateInp.value = nowIso;
                } else if (!dateInp.value) {
                    dateInp.value = nowIso;
                }

                pullFromTeacherPortal();
                adminState.faculty = strictSixFacultyOnly(adminState.faculty);
                adminState.teacherAttendance = strictSixTeacherAttendance(adminState.teacherAttendance);

                document.getElementById('topMarqueeTrack').innerHTML = adminState.announcements
                    .map(a => `<span><i class="fa-solid fa-bullhorn"></i> ${escapeHtml(a.title)}: ${escapeHtml(a.message)}</span>`)
                    .join('');

                document.getElementById('kpiTotalStudents').textContent = adminState.students.length;
                document.getElementById('kpiTotalFaculty').textContent = adminState.faculty.length;
                document.getElementById('kpiPendingLeaves').textContent = adminState.leaves.filter(l => l.status === 'Pending').length;
                document.getElementById('kpiActivityCount').textContent = activityLog.length;

                const bunkItems = [];
                adminState.students.forEach(s => {
                    if (normalizeStatus(s.status) === 'Bunk') bunkItems.push(`${s.name} (${s.roll}) — ${s.sem}`);
                });
                studentAttLog.forEach(r => {
                    if (normalizeStatus(r.status) === 'Bunk') bunkItems.push(`${r.name} (${r.roll}) — ${r.sem} • ${r.subject} [${r.date}]`);
                });
                const uniqueBunks = Array.from(new Set(bunkItems));
                document.getElementById('bunkAlertCountBadge').textContent = `${uniqueBunks.length} Bunk`;
                document.getElementById('adminBunkStudentsBox').innerHTML = uniqueBunks.length
                    ? uniqueBunks.map(b => `• <b>${escapeHtml(b)}</b>`).join('<br>')
                    : 'No bunk entries recorded yet.';
                document.getElementById('adminBunkBanner').innerHTML = uniqueBunks.length
                    ? `<b>Bunk Students Alert:</b> ${escapeHtml(uniqueBunks.join(' | '))}`
                    : `<b>Bunk Students Alert:</b> None marked on Bunk.`;

                document.getElementById('overviewInchargeSummary').innerHTML = adminState.inchargeAssignments
                    .map(x => `<div class="info-box" style="margin-bottom:8px;"><b>${escapeHtml(x.sem)}:</b> Incharge — <b>${escapeHtml(x.incharge)}</b> | Subject — <b>${escapeHtml(x.subject)}</b></div>`)
                    .join('');

                const attSem = document.getElementById('admAttSemSelect').value;
                const attSub = document.getElementById('admAttSubSelect').value;
                const attDate = document.getElementById('admAttDateInput').value || nowIso;
                const filteredStudents = adminState.students.filter(s => s.sem === attSem);
                const rowsToShow = filteredStudents.length ? filteredStudents : adminState.students;

                document.getElementById('admStudentAttBody').innerHTML = rowsToShow.map(s => {
                    const logMatch = studentAttLog.find(r => String(r.roll) === String(s.roll) && r.date === attDate);
                    const st = normalizeStatus((logMatch && logMatch.status) || s.status);
                    const avatarSrc = toDirectImageUrl(s.photo, s.name);
                    return `
                        <tr>
                            <td><img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(s.name)}" class="passport-photo" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${escapeHtml(makeInitialsAvatar(s.name))}';"></td>
                            <td><b>${escapeHtml(s.name)}</b></td>
                            <td>${escapeHtml(s.roll)}</td>
                            <td>${escapeHtml(s.sem)}</td>
                            <td><span class="pill pill-info">${escapeHtml((logMatch && logMatch.subject) || attSub)}</span></td>
                            <td>${renderStatusPill(st)}</td>
                            <td>${escapeHtml(attDate)}</td>
                        </tr>
                    `;
                }).join('');

                const sixTeacherRows = strictSixTeacherAttendance(adminState.teacherAttendance);
                document.getElementById('teacherAttTableBody').innerHTML = sixTeacherRows.map(t => {
                    const avatarSrc = toDirectImageUrl(t.photo, t.teacher);
                    return `
                        <tr>
                            <td><img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(t.teacher)}" class="passport-photo" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${escapeHtml(makeInitialsAvatar(t.teacher))}';"></td>
                            <td><b>${escapeHtml(t.teacher)}</b></td>
                            <td>${escapeHtml(t.dept || 'BCA Faculty')}</td>
                            <td>${escapeHtml(t.date || nowIso)}</td>
                            <td>${renderStatusPill(t.status)}</td>
                        </tr>
                    `;
                }).join('');

                const incSel = document.getElementById('incInchargeSelect');
                incSel.innerHTML = adminState.faculty.map(f => `<option value="${escapeHtml(f.name)}">${escapeHtml(f.name)}</option>`).join('');
                document.getElementById('inchargeAssignmentsBody').innerHTML = adminState.inchargeAssignments
                    .map(x => `<tr><td><b>${escapeHtml(x.sem)}</b></td><td><span class="pill pill-info">${escapeHtml(x.incharge)}</span></td><td><b>${escapeHtml(x.subject)}</b></td></tr>`)
                    .join('');

                document.getElementById('manageFacultyBody').innerHTML = adminState.faculty.map((f, idx) => {
                    const avatarSrc = toDirectImageUrl(f.photo, f.name);
                    return `
                        <tr>
                            <td>${idx + 1}</td>
                            <td><img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(f.name)}" class="passport-photo" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${escapeHtml(makeInitialsAvatar(f.name))}';"></td>
                            <td><b>${escapeHtml(f.name)}</b></td>
                            <td>${escapeHtml(f.dept)}</td>
                            <td><button type="button" class="btn" data-edit-fac="${idx}"><i class="fa-solid fa-pen"></i> Update</button></td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('admStudentsTableBody').innerHTML = adminState.students.map((s, idx) => {
                    const avatarSrc = toDirectImageUrl(s.photo, s.name);
                    return `
                        <tr>
                            <td><img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(s.name)}" class="passport-photo" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${escapeHtml(makeInitialsAvatar(s.name))}';"></td>
                            <td>${escapeHtml(s.roll)}</td>
                            <td><b>${escapeHtml(s.name)}</b></td>
                            <td>${escapeHtml(s.sem)}</td>
                            <td>
                                <span class="pill ${s.verified ? 'pill-ok' : 'pill-warn'}">
                                    ${s.verified ? 'Verified (Dashboard Unlocked)' : 'Pending Verification'}
                                </span>
                            </td>
                            <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                <button type="button" class="btn btn-outline" data-more-info="${idx}">
                                    <i class="fa-solid fa-circle-info"></i> More Info
                                </button>
                                <button type="button" class="btn ${s.verified ? 'btn-slate' : 'btn-green'}" data-toggle-verify="${idx}">
                                    ${s.verified ? 'Unverify' : 'Verify Student'}
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('admAllActivityBody').innerHTML = activityLog.length
                    ? activityLog.map(a => `
                        <tr>
                            <td>${escapeHtml(a.time || '')}</td>
                            <td><b>${escapeHtml(a.studentName || 'Student')}</b></td>
                            <td>${escapeHtml(a.roll || '—')}</td>
                            <td>${escapeHtml(a.action || 'Logged in')}</td>
                            <td><span class="pill ${a.verified ? 'pill-ok' : 'pill-amber'}">${a.verified ? 'Verified' : 'Unverified'}</span></td>
                        </tr>
                    `).join('')
                    : `<tr><td colspan="5">No student login activity recorded yet.</td></tr>`;

                const stuLeaves = adminState.leaves.filter(l => l.role === 'Student');
                const tchLeaves = adminState.leaves.filter(l => l.role === 'Teacher');
                document.getElementById('admStudentLeavesBody').innerHTML = stuLeaves.map(l => `
                    <tr>
                        <td><b>${escapeHtml(l.applicant)}</b></td>
                        <td>${escapeHtml(l.info)}</td>
                        <td><span class="pill ${l.status === 'Approved' ? 'pill-ok' : (l.status === 'Rejected' ? 'pill-warn' : 'pill-amber')}">${escapeHtml(l.status)}</span></td>
                        <td style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-green" data-lv-id="${escapeHtml(l.id)}" data-lv-st="Approved">Approve</button>
                            <button type="button" class="btn btn-red" data-lv-id="${escapeHtml(l.id)}" data-lv-st="Rejected">Reject</button>
                        </td>
                    </tr>
                `).join('') || `<tr><td colspan="4">No student leave requests.</td></tr>`;

                document.getElementById('admTeacherLeavesBody').innerHTML = tchLeaves.map(l => `
                    <tr>
                        <td><b>${escapeHtml(l.applicant)}</b></td>
                        <td>${escapeHtml(l.info)}</td>
                        <td><span class="pill ${l.status === 'Approved' ? 'pill-ok' : (l.status === 'Rejected' ? 'pill-warn' : 'pill-amber')}">${escapeHtml(l.status)}</span></td>
                        <td style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-green" data-lv-id="${escapeHtml(l.id)}" data-lv-st="Approved">Approve</button>
                            <button type="button" class="btn btn-red" data-lv-id="${escapeHtml(l.id)}" data-lv-st="Rejected">Reject</button>
                        </td>
                    </tr>
                `).join('') || `<tr><td colspan="4">No teacher leave requests.</td></tr>`;

                document.getElementById('admAnnouncementsList').innerHTML = adminState.announcements
                    .map(a => `<div class="info-box" style="margin-bottom:8px;"><b>${escapeHtml(a.title)}:</b> ${escapeHtml(a.message)} <span style="float:right;">${escapeHtml(a.date || nowIso)}</span></div>`)
                    .join('');

                const filterDt = document.getElementById('vaultFilterDateInput').value;
                const vaultRows = filterDt ? studentAttLog.filter(r => r.date === filterDt) : studentAttLog;
                const absentRows = vaultRows.filter(r => normalizeStatus(r.status) === 'Absent');

                document.getElementById('absentByDateSummaryBox').innerHTML = absentRows.length
                    ? `<b>Absent Students Record (Date-wise):</b><br>` + absentRows.map(a => `• <b>${escapeHtml(a.date)}</b>: <b>${escapeHtml(a.name)}</b> (${escapeHtml(a.roll)}) — ${escapeHtml(a.sem)} • ${escapeHtml(a.subject)}`).join('<br>')
                    : `<b>Absent Students Record:</b> No absent entries in selected view.`;

                document.getElementById('studentAttendanceRecordBody').innerHTML = vaultRows.length
                    ? vaultRows.map(r => `
                        <tr>
                            <td><b>${escapeHtml(r.date || nowIso)}</b></td>
                            <td><b>${escapeHtml(r.name)}</b> (${escapeHtml(r.roll)})</td>
                            <td>${escapeHtml(r.sem)} — ${escapeHtml(r.subject)}</td>
                            <td>${escapeHtml(r.markedBy || 'Faculty')}</td>
                            <td>${renderStatusPill(r.status)}</td>
                        </tr>
                    `).join('')
                    : `<tr><td colspan="5">No student attendance records found.</td></tr>`;

                document.getElementById('teacherAttendanceRecordBody').innerHTML = sixTeacherRows.map(t => {
                    const avatarSrc = toDirectImageUrl(t.photo, t.teacher);
                    return `
                        <tr>
                            <td><img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(t.teacher)}" class="passport-photo" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${escapeHtml(makeInitialsAvatar(t.teacher))}';"></td>
                            <td><b>${escapeHtml(t.date || nowIso)}</b></td>
                            <td><b>${escapeHtml(t.teacher)}</b></td>
                            <td>${escapeHtml(t.dept || 'BCA Faculty')}</td>
                            <td>${renderStatusPill(t.status)}</td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('appsScriptWebAppUrlInput').value = getScriptUrl();
                document.getElementById('openStudentAttendanceSheetLink').href = adminState.studentSheetUrl || DEFAULT_SHEET_EDIT_URL;
                document.getElementById('openTeacherAttendanceSheetLink').href = adminState.teacherSheetUrl || DEFAULT_SHEET_EDIT_URL;
                document.getElementById('studentSheetEditUrlInput').value = adminState.studentSheetUrl || DEFAULT_SHEET_EDIT_URL;
                document.getElementById('teacherSheetEditUrlInput').value = adminState.teacherSheetUrl || DEFAULT_SHEET_EDIT_URL;

                if (shouldSave) saveAll(true);
            }

            document.querySelectorAll('.nav-btn[data-tab]').forEach(btn => {
                btn.addEventListener('click', () => window.activateTab(btn.getAttribute('data-tab')));
            });
            document.getElementById('pullScriptNowBtn').addEventListener('click', () => {
                pullFromAppsScript();
                renderAll(true);
            });
            document.getElementById('admAttSemSelect').addEventListener('change', () => { syncSubjectOptions(); renderAll(false); });
            document.getElementById('admAttSubSelect').addEventListener('change', () => renderAll(false));
            document.getElementById('admAttDateInput').addEventListener('change', () => renderAll(false));
            document.getElementById('vaultFilterDateInput').addEventListener('change', () => renderAll(false));
            document.getElementById('clearVaultDateBtn').addEventListener('click', () => {
                document.getElementById('vaultFilterDateInput').value = '';
                renderAll(false);
            });

            document.getElementById('assignInchargeForm').addEventListener('submit', e => {
                e.preventDefault();
                const sem = document.getElementById('incSemSelect').value;
                const matched = matchSixFaculty(document.getElementById('incInchargeSelect').value);
                const incharge = matched ? matched.canonical : 'Tanvi Dhanotia';
                const subject = document.getElementById('incSubjectInput').value.trim() || 'IT & Web';
                adminState.inchargeAssignments = adminState.inchargeAssignments.filter(x => x.sem !== sem);
                adminState.inchargeAssignments.unshift({ sem, incharge, subject });
                renderAll(true);
                alert(`Updated ${sem} Incharge to ${incharge} (${subject}) and synced with Apps Script & Teacher Portal.`);
            });

            document.getElementById('facultyForm').addEventListener('submit', e => {
                e.preventDefault();
                const editIdx = Number(document.getElementById('editFacIndex').value);
                const matched = matchSixFaculty(document.getElementById('facNameInput').value);
                if (!matched) {
                    alert('Allowed 6 faculty: Bhuvnesh Kumar, Akshu Dhiman, Vijay Dhiman, Ankush Guleria, Akshay Sir, Tanvi Dhanotia.');
                    return;
                }
                const name = matched.canonical;
                const dept = document.getElementById('facDeptInput').value.trim() || matched.defaultDept;
                const photo = document.getElementById('facPhotoInput').value.trim();

                if (editIdx >= 0 && adminState.faculty[editIdx]) {
                    adminState.faculty[editIdx] = { name, dept, photo };
                } else {
                    const existsIdx = adminState.faculty.findIndex(f => matchSixFaculty(f.name)?.key === matched.key);
                    if (existsIdx >= 0) {
                        adminState.faculty[existsIdx] = { name, dept, photo: photo || adminState.faculty[existsIdx].photo || '' };
                    } else {
                        adminState.faculty.push({ name, dept, photo });
                    }
                }

                adminState.faculty = strictSixFacultyOnly(adminState.faculty);
                adminState.teacherAttendance = strictSixTeacherAttendance(
                    adminState.teacherAttendance.map(t =>
                        matchSixFaculty(t.teacher)?.key === matched.key
                            ? { ...t, teacher: name, dept, photo: photo || t.photo || '' }
                            : t
                    )
                );

                document.getElementById('editFacIndex').value = '-1';
                document.getElementById('saveFacBtn').innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Faculty';
                document.getElementById('cancelEditFacBtn').style.display = 'none';
                e.target.reset();
                renderAll(true);
                alert('Faculty updated across Admin, Teacher portal, and Apps Script.');
            });

            document.getElementById('cancelEditFacBtn').addEventListener('click', () => {
                document.getElementById('editFacIndex').value = '-1';
                document.getElementById('facultyForm').reset();
                document.getElementById('saveFacBtn').innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Faculty';
                document.getElementById('cancelEditFacBtn').style.display = 'none';
            });

            document.getElementById('admPostAnnouncementForm').addEventListener('submit', e => {
                e.preventDefault();
                adminState.announcements.unshift({
                    title: document.getElementById('admAnnTitleInput').value.trim(),
                    message: document.getElementById('admAnnMsgInput').value.trim(),
                    date: getTodayIso()
                });
                e.target.reset();
                renderAll(true);
            });

            document.getElementById('downloadAttendanceVaultCsvBtn').addEventListener('click', () => {
                const lines = ['Date,Student Name,Roll No,Semester,Subject,Marked By,Status'];
                studentAttLog.forEach(r => {
                    lines.push(`"${r.date || ''}","${r.name || ''}","${r.roll || ''}","${r.sem || ''}","${r.subject || ''}","${r.markedBy || ''}","${normalizeStatus(r.status)}"`);
                });
                const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'LIMIT_All_Dates_Attendance_Record.csv';
                a.click();
            });

            document.getElementById('saveAdminSheetLinksBtn').addEventListener('click', () => {
                adminState.appsScriptUrl = document.getElementById('appsScriptWebAppUrlInput').value.trim() || DEFAULT_APPS_SCRIPT_URL;
                adminState.studentSheetUrl = document.getElementById('studentSheetEditUrlInput').value.trim() || DEFAULT_SHEET_EDIT_URL;
                adminState.teacherSheetUrl = document.getElementById('teacherSheetEditUrlInput').value.trim() || DEFAULT_SHEET_EDIT_URL;
                renderAll(true);
                alert('Apps Script and Google Sheet links saved and synced.');
            });

            document.getElementById('closeStudentModalBtn').addEventListener('click', () => {
                document.getElementById('studentMoreInfoModal').classList.remove('open');
            });
            document.getElementById('studentMoreInfoModal').addEventListener('click', e => {
                if (e.target.id === 'studentMoreInfoModal') {
                    e.currentTarget.classList.remove('open');
                }
            });

            document.addEventListener('click', e => {
                const moreBtn = e.target.closest('[data-more-info]');
                if (moreBtn) {
                    openStudentMoreInfo(Number(moreBtn.getAttribute('data-more-info')));
                    return;
                }

                const editBtn = e.target.closest('[data-edit-fac]');
                if (editBtn) {
                    const idx = Number(editBtn.getAttribute('data-edit-fac'));
                    const f = adminState.faculty[idx];
                    if (f) {
                        document.getElementById('editFacIndex').value = String(idx);
                        document.getElementById('facNameInput').value = f.name;
                        document.getElementById('facDeptInput').value = f.dept;
                        document.getElementById('facPhotoInput').value = f.photo || '';
                        document.getElementById('saveFacBtn').innerHTML = '<i class="fa-solid fa-check"></i> Update Faculty';
                        document.getElementById('cancelEditFacBtn').style.display = 'inline-flex';
                    }
                    return;
                }

                const verBtn = e.target.closest('[data-toggle-verify]');
                if (verBtn) {
                    const idx = Number(verBtn.getAttribute('data-toggle-verify'));
                    if (adminState.students[idx]) {
                        adminState.students[idx].verified = !adminState.students[idx].verified;
                        activityLog.unshift({
                            time: new Date().toLocaleString(),
                            studentName: adminState.students[idx].name,
                            roll: adminState.students[idx].roll,
                            action: adminState.students[idx].verified ? `Verified by Admin (${ADMIN_NAME})` : `Unverified by Admin (${ADMIN_NAME})`,
                            verified: adminState.students[idx].verified
                        });
                        renderAll(true);
                    }
                    return;
                }

                const lvBtn = e.target.closest('[data-lv-id]');
                if (lvBtn) {
                    const id = lvBtn.getAttribute('data-lv-id');
                    const st = lvBtn.getAttribute('data-lv-st');
                    adminState.leaves = adminState.leaves.map(l =>
                        String(l.id) === String(id)
                            ? { ...l, status: st, notice: `${st} by Admin (${ADMIN_NAME})` }
                            : l
                    );
                    renderAll(true);
                }
            });

            if (Array.isArray(SERVER_TEACHER_ROWS) && SERVER_TEACHER_ROWS.length) {
                adminState.teacherAttendance = strictSixTeacherAttendance([...SERVER_TEACHER_ROWS, ...adminState.teacherAttendance]);
            }

            window.addEventListener('storage', () => renderAll(false));
            setInterval(() => {
                if (getTodayIso() !== trackedDate) renderAll(false);
            }, 60000);

            syncSubjectOptions();
            renderAll(true);
            pullFromAppsScript();
        })();
    </script>
</body>
</html>