# NetTrack - Network & Connectivity Complaint System
## Enrollment: 230210107069 | U=69 | GEC Bhavnagar

---

## ⚡ Quick Setup (5 Minutes)

### Step 1: Place Files
Copy the `complaint_system/` folder into your XAMPP/WAMP `htdocs/` directory:
```
C:/xampp/htdocs/complaint_system/
```

### Step 2: Import Database
1. Open `http://localhost/phpmyadmin`
2. Click **"Import"** tab
3. Choose file: `complaint_system.sql`
4. Click **"Go"**

### Step 3: Configure DB (if needed)
Open `config/db.php` and update:
```php
define('DB_USER', 'root');    // your MySQL username
define('DB_PASS', '');        // your MySQL password
```

### Step 4: Run
Open: `http://localhost/complaint_system/`

---

## 🔐 Demo Login Credentials
| Role       | Email                  | Password     |
|------------|------------------------|--------------|
| Supervisor | admin@gec.ac.in        | Password@123 |
| Staff      | rahul@gec.ac.in        | Password@123 |
| Staff      | priya@gec.ac.in        | Password@123 |
| Complainant| jay@student.ac.in      | Password@123 |
| Complainant| riya@student.ac.in     | Password@123 |

---

## 📊 Configuration (U=69)
| Parameter        | Value                               |
|------------------|-------------------------------------|
| Domain (D=5)     | Network and Connectivity Issues     |
| Area Model (A=1) | Zone → Sector → Spot                |
| Response SLA     | 5 Hours                             |
| Resolution SLA   | 36 Hours                            |
| Special Rule     | Repeated Complaint Flagging (Odd U) |
| Report (R=3)     | Staff Performance Summary           |

---

## 📁 File Structure
```
complaint_system/
├── index.php                     Login page
├── logout.php
├── dashboard.php                 Role-based dashboard
├── complaint_system.sql          Database import file
├── config_sheet.html             Assignment configuration sheet
├── config/db.php                 DB + SLA config
├── includes/
│   ├── auth.php                  Session/role management
│   └── functions.php             Utilities (SLA, repeat check, upload)
├── complainant/
│   ├── register.php              File complaint (AJAX dropdowns + repeat check)
│   ├── my_complaints.php         View own complaints
│   └── track.php                 Live AJAX tracking
├── staff/
│   ├── my_tasks.php              View assigned tasks
│   └── update_status.php        Update status + upload action proof
├── admin/
│   ├── assign.php                Verify & assign complaints
│   ├── manage_areas.php          Add/disable zones/sectors/spots
│   └── manage_users.php         Add/deactivate users
├── api/
│   ├── get_areas.php             AJAX: dependent dropdown data
│   ├── check_repeated.php        AJAX: repeated complaint check
│   ├── track_complaint.php       JSON API 1: full complaint tracking
│   └── staff_performance_api.php JSON API 2: staff performance (R=3)
├── reports/
│   └── staff_performance.php     HTML Report (Mandatory R=3)
└── assets/uploads/
    ├── complaint_proof/          Complaint evidence files
    ├── action_proof/             Resolution proof files
    └── .htaccess                 Security: blocks PHP execution
```

---

## 🔗 API Endpoints

### API 1 - Track Complaint
```
GET /api/track_complaint.php?code=CMP-2025-0001
```
Returns complaint details + full status timeline as JSON.

### API 2 - Staff Performance (R=3)
```
GET /api/staff_performance_api.php
GET /api/staff_performance_api.php?staff_id=2
GET /api/staff_performance_api.php?month=2025-01
```

---

## ⚙️ Key Implementations

### Odd Rule (U=69) - Repeated Complaint Flagging
When filing a complaint, the system checks if any complaint exists for the same **Spot** + **Category** within the last **7 days**. If yes → flagged as `is_repeated = 1`.

### SLA Escalation
- Response SLA: 5 hours from submission
- Resolution SLA: 36 hours from submission
- Breached complaints shown in red on dashboard
- After resolution, if `resolved_at > resolution_deadline` → `is_escalated = 1`

### Workflow Transitions (Enforced Server-side)
```
Submitted → Verified → Assigned → In Progress → Resolved → Closed
                                              ↗
Reopened ────────────────────────────────────
```

### Cookie Feature
Recent area (Zone/Sector/Spot) saved in `recent_area` cookie for 30 days. Auto-fills dropdowns on next complaint registration.

---

## 🛡️ Security Features
- `password_hash()` for all passwords
- Prepared statements (no SQL injection)
- `htmlspecialchars()` for all output
- File uploads: type-checked, size-limited, securely renamed
- `.htaccess` blocks PHP execution in upload folder
- Role-based access control on every page
