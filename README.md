# OptiGate — ZKTeco Gate Access Integration & Control System
**The Meru National Polytechnic** | *Skills for a Productive Nation*  
*Powered by Optimum ERP Systems*

---

## 1. Project Overview

**OptiGate** is an enterprise biometric and RFID gate access control system built for **The Meru National Polytechnic**. It bridges the college ERP (fees, enrolment, student registry, and HR) with physical **ZKTeco turnstiles, biometric scanners, and pedestrian gate barriers**.

Gate access is automatically granted or blocked in real time based on:
1. **Enrolment status** (`ACTIVE`, `SUSPENDED`, `DEFERRED`, `INACTIVE`).
2. **Fee clearance** against the institutional policy, grace periods, and allowed balance thresholds.
3. **Administrative & Disciplinary holds**.
4. **Temporary Overrides** authorized by Finance Bursars or the Super Admin.

---

## 2. Key Architecture & Features

```
ERP Modules (Fees, Enrolment, HR)
        │
        ▼ (Events & Nightly Cron)
Access Policy Engine ──► Evaluates: ALLOW / BLOCK per student/staff
        │
        ▼
AccessControl Interface ◄── Resolved dynamically by AccessControlFactory
        │
 ┌──────┼──────────────┬───────────────────┬──────────────┐
 ▼      ▼              ▼                   ▼              ▼
ZKBio  BioTime   Standalone Push     Standalone SDK   Fake/Simulator
adapter adapter  (ADMS) adapter      (TCP 4370)       adapter
```

- **Clean Decoupling**: The policy engine never interacts directly with hardware APIs. It communicates strictly through the `AccessControlInterface`.
- **Supported Adapters**:
  - `zkbio`: ZKBio CVSecurity / Security REST API + Access Tokens + `ACTIVE-GATE` level.
  - `biotime`: BioTime / ZKBio Time REST API + JWT (`/jwt-api-token-auth/`).
  - `standalone_push`: ADMS Push Protocol (`/iclock/*`) with command queuing.
  - `standalone_sdk`: Direct TCP socket commands on port 4370 (`pyzk` format).
  - `fake`: In-memory simulator for rapid testing, demos, and CI/CD pipelines.
- **Safety Brake**: `max_blocks_per_run` automatically aborts mass-sync lockouts if a policy change would unexpectedly block more people than the safety limit.
- **Dry-Run Mode**: Allows testing policy rule modifications safely without cutting off physical gates.
- **Segregation of Duties**: Gate Officers can request emergency overrides, but only Finance Bursars or Super Admins can approve them.

---

## 3. UI Implementation (Matching Attached Mockup Designs)

### A. Login & Landing Page (`/` and `/login`)
- **Atmospheric Background**: Blurred modern campus architecture with soft glass facade and natural environment depth.
- **Centered Floating Shell**: Dual-panel rounded card with organic S-curve separator and crimson red crest ribbon.
- **Left Panel (Optigate Ultimate Control System)**:
  - Official globe logo + brand mark (`OptiGate — Ultimate Control System —`).
  - Hero headline & secure access platform descriptor.
  - 6 Feature Cards: Access Control, Biometric Login, Visitor Logs, Attendance Sync, Alerts & Security, Admin Control.
- **Right Panel (Sign In)**:
  - Red accent bar + **Welcome Back** heading (`Sign in to your OptiGate account`).
  - Username or email input, password input with toggle, Remember Me, and Forgot Password modal.
  - Quick-test demo accounts bar (`Gate Officer`, `Finance Bursar`, `IT Admin`, `Super Admin`).

### B. Enterprise Management Dashboard (`/dashboard`)
Designed to match the **OptiGate Dashboard Code & Visual Design** (`media_1794495703141_d780a1ed.jpg`):
- **Deep Navy Sidebar Navigation**:
  - Pure white brand header with OptiGate globe logo, red top ribbon, and *Ultimate Control System* subtitle.
  - **MAIN Navigation**:
    - **Dashboard** (active crimson red gradient pill with glowing elevation).
    - **Member Management**: Comprehensive student/staff directory with live fee status, holds, and overrides.
    - **Policy Management**: Fee clearance policy, grace periods, allowed balance thresholds, and lockout brake.
    - **Gate Operations**: Turnstile devices status, live scanner simulator with instant granted/denied output.
    - **Overrides**: Pending & approved temporary clearances with Bursar / Super Admin action buttons.
    - **Reports**: Turnstile transaction logs, punch history, and print summaries.
  - **SYSTEM ADMINISTRATION**:
    - **User Management**: Master Administrator root console, operator provisioning, password reset, and self-deletion guard.
    - **Roles & Permissions**: Fine-grained RBAC matrix across all 6 administrative tiers.
    - **Integration (Expandable Submodule Tree)**:
      - **ZKTeco Hardware & Adapter Configuration**: Architecture selection (`zkbio`, `biotime`, `standalone_push`, `standalone_sdk`, `fake`), base URL, auth type, allowed gate access level, and connection testing.
      - **Biostar Suprema**: BioStar 2 REST server URL, Cloud API mode, FaceStation 2 3D facial template sync, BioStation 3, and CoreStation RFID gate sync.
      - **ERP Main API Configuration (Central API Configurations & Module Sync)**: Central registry for upstream ERP/Student/Attendance endpoints, API tokens, environment badges (`Development`, `Staging`, `Production`), assigned module mappings, and handshake diagnostics.
    - **Modules Manager**: Modular activation switches for Biometrics, RFID, ERP Fee Interlock, and Safety Brake.
    - **Audit Logs**: Immutable cryptographic event logging with timestamps and IP addresses.
  - **Subtle Globe Watermark**: Architectural brand watermark in the lower-left sidebar.
- **Topbar**:
  - Red vertical accent bar + dynamic heading.
  - Global real-time search input (`Search members, records or policies...`).
  - Notification alert bell with red count badge.
  - Profile avatar with role badge and secure CSRF Sign Out.
- **Main Canvas (`#f4f7fb`)**:
  - **System Overview Banner**: Soft light-blue gradient with glass campus building graphic and `● System Online` green pill badge.
  - **4 KPI Stat Cards**: `MEMBERS: 7`, `ACTIVE: 6`, `SUSPENDED: 1`, `GATE DEVICES: 4 Online`.
  - **Middle Grid**:
    - `Access Activity Trend`: Interactive 7-day SVG area chart with smooth gradient, data points, and days of the week.
    - `Member Status`: SVG Donut chart displaying 85.7% Active (navy) and 14.3% Suspended (red).
  - **Bottom Grid**:
    - `Recent Access Activity`: Real-time transaction feed with directional arrows and relative timestamps.
    - `Quick Actions`: 2x2 grid for `Add Member`, `Add Policy`, `Override Access`, and `Manage Modules`.

---

## 4. Master Administrator & User Management

### Default Master System Administrator Account
For global administration and managing all system users across OptiGate, the default root administrator credentials are:

- **Username**: `admin` *(alias `superadmin` also available)*
- **Email**: `admin@optigate.mnp.ac.ke`
- **Password**: `Admin@12345`
- **Role**: `super_admin` (Master Super Administrator)
- **Security**: Multi-Factor Authentication (MFA) Enabled

### Provision / Reset Master Administrator via CLI
You can initialize, re-provision, or reset the master admin credentials anytime using the Artisan console command:
```bash
# Provision or reset with default credentials
php artisan optigate:create-admin

# Or customize credentials on the fly
php artisan optigate:create-admin --username=rootadmin --email=root@institution.ac.ke --password=YourSecurePassword123! --name="Global System Admin"
```

### Dashboard User Management Console
Super Administrators have access to the dedicated **User Management** console at `http://127.0.0.1:8002/dashboard#users`:
- **Role-Based Access Control (RBAC)**: View, audit, and provision accounts across all system tiers (`super_admin`, `it_admin`, `finance_officer`, `registrar`, `gate_officer`, `auditor`).
- **Operator Provisioning Modal**: Rapidly create new staff/officer accounts with automated password hashing and optional MFA enforcement.
- **Credential Rotation**: Securely reset operator passwords with confirmation validation.
- **Self-Deletion Protection**: Critical security guard preventing administrators from accidentally or maliciously deleting their own active master account.
- **Full Audit Trail**: Every user creation, role modification, password reset, and deletion is immutably logged into `access_audit_logs`.

---

## 5. System Test Accounts

| Role | Username | Password | Purpose |
|---|---|---|---|
| **Master Super Admin** | `admin` / `superadmin` | `Admin@12345` | Master system owner, manage all users & policies |
| **IT Admin** | `itadmin` | `ItAdmin@12345` | ZKTeco adapters, hardware config, sync runner |
| **Finance Bursar** | `bursar` | `Finance@12345` | Fee policy rules, approve/reject overrides |
| **Registrar** | `registrar` | `Registrar@12345` | Enrolment statuses, toggle student holds |
| **Gate Officer** | `security` | `Gate@12345` | Turnstile live scanner, request overrides |
| **Auditor** | `auditor` | `Auditor@12345` | Immutable audit log review, compliance |

---

## 6. Sample Persons Seeded for Testing

| Person Name | Reg No | Enrolment | Fee Balance | Hold | Result | Reason |
|---|---|---|---|---|---|---|
| **Brian Mwiti** | `MNP/CS/2024/001` | ACTIVE | KES 0.00 | None | **ALLOW** | OK (Fully cleared) |
| **Faith Karimi** | `MNP/EE/2024/045` | ACTIVE | KES 3,500.00 | None | **ALLOW** | OK (Within KES 5,000 threshold) |
| **Dennis Mutwiri** | `MNP/ME/2023/112` | ACTIVE | KES 28,500.00 | None | **BLOCK** | FEE_BALANCE (Past 7-day grace) |
| **Mercy Kathure** | `MNP/BA/2023/078` | SUSPENDED | KES 0.00 | None | **BLOCK** | ENROLMENT_INACTIVE |
| **Kevin Kithinji** | `MNP/IT/2024/089` | ACTIVE | KES 1,200.00 | YES | **BLOCK** | HOLD (Library Equipment Replacement) |
| **Cynthia Gakii** | `MNP/AG/2023/034` | ACTIVE | KES 21,000.00 | None | **ALLOW** | OVERRIDE (Approved by Bursar) |
| **Dr. James Kirimi** | `MNP/STF/1042` | ACTIVE | KES 0.00 | None | **ALLOW** | OK (Faculty / Staff Access) |

---

## 7. How to Run

### 1. Launch the Server
Double-click `start-server.bat` or run:
```bash
php artisan serve --host=127.0.0.1 --port=8002
```
Open **[http://127.0.0.1:8002](http://127.0.0.1:8002)** in your browser.

### 2. Run Background Reconciliation Sync via CLI
```bash
# Safe Dry-Run (Simulation only)
php artisan optigate:sync --dry-run

# Live Sync (Pushes to ZKTeco hardware)
php artisan optigate:sync
```

### 3. Test Connection via CLI
```bash
php artisan optigate:test-connection
```

### 4. Test ERP Main API Module via CLI
Test the HTTP handshake probe and data synchronization against the target ERP API endpoint (defaulting to `http://127.0.0.1:1083/api`):
```bash
# Handshake diagnostics probe against default http://127.0.0.1:1083/api
php artisan optigate:test-erp-api

# Target specific URL or trigger live student synchronization
php artisan optigate:test-erp-api --url=http://127.0.0.1:1083/api --sync
```

### 5. Run Automated Test Suite
```bash
php artisan test
```
All 38 automated unit and feature tests pass with 100% assertions across policy logic, adapter interfaces, public lookup endpoints, portal public config, authentication flows, master user management, ZKTeco hardware configuration, Biostar Suprema settings, Central ERP Main API integration module, Member Categories, redesigned Member Directory columns, Member Management Action Toolbar, and the External ERP Sync Engine.

---

## 8. Integration Submodules & Central ERP API Architecture

Under the **Integration** sidebar menu, OptiGate provides three specialized submodules designed to mirror production hardware and enterprise middleware:

### A. ZKTeco Hardware & Adapter Configuration (`#integration-zkteco`)
- **Supported Architectures**: ZKBio CVSecurity / Security REST API (`zkbio`), BioTime / ZKBio Time JWT API (`biotime`), ADMS Push Protocol (`standalone_push`), Direct TCP Socket on Port 4370 (`standalone_sdk`), and in-memory test simulator (`fake`).
- **Configuration Controls**: Base server URL, authentication tokens/credentials, default gate authorization group (`ACTIVE-GATE`), dry-run safety toggle, and mass-lockout brake (`max_blocks_per_run`).

### B. Biostar Suprema Integration (`#integration-suprema`)
- **Device Support**: BioStar 2 REST server, CoreStation controllers, FaceStation 2, and BioStation 3.
- **Biometric & Credential Sync**: Granular toggles for 3D face templates, fingerprint templates, RFID smart cards, and user credentials.
- **Live Diagnostics**: Immediate connection test verifying TCP/REST reachability.

### C. ERP Main API Configuration & Module Sync (`#integration-erp`)
- **Target Endpoint**: Pre-configured to point to **`http://127.0.0.1:1083/api`** for high-speed campus ERP integration.
- **Assigned Module Mappings**: Multi-module subscription across `STUDENTS`, `ATTENDANCE`, `FEES`, and `ACADEMICS`.
- **Resilience Controls**: Configurable request timeouts, automated retries (default 3), cache freshness thresholds, and Bearer token authentication.
- **Operations & Action Bar**:
  - **Test Connection**: Executes a real-time latency-measured handshake probe against `http://127.0.0.1:1083/api`.
  - **Sync Students**: On-demand synchronization fetching active students and fee clearance directly into OptiGate's policy cache.
  - **Edit & Delete**: Full lifecycle management of registered external API endpoints.

---

## 9. Member Management Submodules & External ERP Sync Engine

Under the **Member Management** sidebar menu, OptiGate introduces an expandable sub-tree organizing institutional populations, policy groups, and external synchronization:

```
├── 👥 Member Management
│    ├── ├─ All Members Directory (#members)
│    ├── ├─ Member Categories (#member-categories)
│    └── └─ ERP Member Sync & Puller (#member-sync)
```

### A. All Members Directory (`#members`)
The member management directory table strictly displays the core institutional and gate mapping schema and features the quick action toolbar and real-time filter bar:
- **Action Buttons Toolbar** (Implemented from visual reference):
  - **`⚡ Trigger Auto-Sync`**: One-click instantaneous reconciliation with the external ERP endpoint (`http://127.0.0.1:1083/api`).
  - **`🕒 Auto-Sync & Cron`**: In-place modal for configuring recurring background synchronization schedules (Every 15 min, Hourly, Nightly at 02:00, or custom cron).
  - **`☁ Bulk Pull API Data`**: Modal to trigger multi-page bulk data pulls across students and staff.
  - **`🔄 Live Progress Puller`**: Interactive modal with animated progress bar, real-time page counter, and streaming telemetry terminal.
  - **`🧹 Clean Table`**: Quick modal providing options to reset active filters and purge ERP imported member data from the registry with confirmation.
- **Comprehensive Filter Options**:
  - **Live Search**: Instant multi-attribute search across Name, Member NO, GateID, Email, and Department.
  - **Member Category**: Dropdown filtering by `All Categories`, `Staff`, or `Student`.
  - **Department**: Dynamic dropdown containing all active faculties and corporate divisions.
  - **Gate Access Status**: Dropdown filtering by `ALLOW (Cleared)` or `BLOCK (Denied)`.
  - **Reset Filters**: One-click button restoring default view.
- **Table Columns**:
  - **Member NO:**: Formatted admission number (`admissionNo`) for students or staff payroll number (`employeeNo`) for employees.
  - **Name**: Member full names (`names`).
  - **Email**: Institutional email address or fallback identifier.
  - **Department**: Assigned academic faculty or corporate department.
  - **Member Group**: Primary cohort badge (`Student` or `Staff`) with associated sub-group tag.
  - **GateID**: Assigned biometric software ID (`access_person_map.zk_person_id` / card number) linking the member directly to the physical turnstiles and biometric hardware.

### B. Member Categories (`#member-categories`)
Faithfully implemented from the official visual design specification (`media_1794511706287_3f7db8d6.png`):
- **Overview Table**: Clean table showing `#`, `Category` (`Staff`, `Student`), and interactive `Select ⌵` dropdown actions.
  - **Select Actions**:
    - **View Directory**: Instantly filters and switches to the Members Directory for that cohort.
    - **Configure Sub-Groups**: Quick access to customize cohorts.
    - **Sync from ERP**: Direct one-click trigger to pull that cohort from the ERP API (`http://127.0.0.1:1083/api`).

### C. ERP Member Sync & Data Puller (`#member-sync`)
Integrated with `Optimum.SchoolPortal.Web.Core/Controllers/ExternalSyncApiController.cs` at `http://127.0.0.1:1083/api`:
- **Authentication**: Sends `X-Api-Key` and `Authorization: Bearer <key>` headers with `Accept: application/json`.
- **Supported Endpoints**:
  - **Students**: `/student/getstudents` (also `/api/student/getstudents`) with query parameters `page`, `pageSize`, `admissionNo`.
  - **Staff**: `/staff/getstaffs` (also `/api/staff/getstaffs`) with query parameters `page`, `pageSize`, `employeeNo`.
- **4 Key Operational Sub-Capabilities**:
  1. **Trigger Auto-Sync**: Instant single-click button executing real-time reconciliation across both student and staff endpoints.
  2. **Auto-Sync & Cron**: Scheduled background worker configuration with standard 5-field cron presets (Every 15 min, Hourly, Nightly at 02:00, Twice Daily), entity checkboxes, and batch size controls. Includes CLI worker `php artisan optigate:erp-sync-cron`.
  3. **Bulk Pull API Data**: Paged bulk ingestion following `hasNextPage` across all available remote pages to import and update the complete institutional roster.
  4. **Live Progress Puller per Member Group**: Real-time visual puller with an interactive animated progress bar (0% to 100%), pages counter, records reconciled counter, and a streaming monospace telemetry terminal window displaying incoming API payloads step-by-step.
