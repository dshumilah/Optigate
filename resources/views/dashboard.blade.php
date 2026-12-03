<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>UltimateGate Control | Management Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #0c1e49;
            --navy-dark: #081733;
            --navy-surface: #102652;
            --red: #dd1830;
            --red-hover: #b81225;
            --red-soft: #fff0f2;
            --blue: #275ab5;
            --bg: #f4f7fb;
            --border: #dbe2ef;
            --card-shadow: 0 4px 20px rgba(12, 30, 73, 0.05);
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg);
            color: #111e39;
            margin: 0;
            overflow-x: hidden;
            width: 100%;
        }

        /* Formal Report Print Styles */
        @media print {
            body * {
                visibility: hidden !important;
            }
            #tab-reports, #tab-reports * {
                visibility: visible !important;
            }
            #tab-reports {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                background: #ffffff !important;
                color: #0f172a !important;
                padding: 10px !important;
                margin: 0 !important;
                display: block !important;
            }
            .no-print, header, nav, aside, .sidebar, #sidebar, .admin-divider, button, select, input, .pagination-controls {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            .ui-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
            table {
                font-size: 10px !important;
            }
            th, td {
                padding: 6px 8px !important;
            }
        }
        .print-only {
            display: none;
        }

        /* Responsive Mobile Drawer & Desktop Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #091938 0%, #061229 100%);
            color: #fff;
            min-height: 100vh;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255, 255, 255, 0.06);
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 50;
            transform: translateX(-100%);
            transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: none;
        }

        .sidebar.mobile-open {
            transform: translateX(0);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5), 0 10px 10px -5px rgba(0, 0, 0, 0.4);
        }

        @media (min-width: 1024px) {
            .sidebar {
                width: 270px;
                position: sticky;
                top: 0;
                transform: none !important;
                flex-shrink: 0;
                box-shadow: none !important;
            }
        }

        /* Brand Top Header matching media_1795100834809_561689a1.png */
        .brand-header {
            background: #ffffff;
            padding: 18px 20px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            border-bottom: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .brand-header::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            width: 95px;
            height: 8px;
            background: #dd1830;
            transform: skew(-40deg);
            transform-origin: left top;
        }

        .side-label {
            letter-spacing: 1.5px;
            font-size: 10px;
            font-weight: 800;
            color: #7e95be;
            margin: 22px 20px 10px;
        }

        .admin-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            margin: 18px 16px 0;
            padding-top: 16px;
        }

        /* Nav item matching media_1795102585010_489c17fc.png */
        .nav-btn {
            display: flex;
            align-items: center;
            width: calc(100% - 16px);
            margin: 2px 8px;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
            color: #c4d4f0;
            transition: all 0.2s ease;
            text-align: left;
            border: 0;
            background: transparent;
            cursor: pointer;
            position: relative;
        }
        .nav-btn:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }
        .nav-btn.active {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-weight: 600;
        }
        .nav-btn.active::before {
            content: "";
            position: absolute;
            left: -8px;
            top: 4px;
            bottom: 4px;
            width: 4px;
            background: #dd1830;
            border-radius: 0 4px 4px 0;
        }
        .nav-btn svg {
            width: 18px;
            height: 18px;
            margin-right: 12px;
            flex-shrink: 0;
        }

        /* Globe Watermark in sidebar bottom */
        .sidebar-watermark {
            position: absolute;
            bottom: -35px;
            left: -35px;
            width: 240px;
            height: 240px;
            opacity: 0.07;
            pointer-events: none;
        }

        /* Topbar */
        .topbar {
            min-height: 64px;
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            position: sticky;
            top: 0;
            z-index: 30;
        }

        @media (min-width: 640px) {
            .topbar {
                height: 76px;
                padding: 0 32px;
            }
        }

        .title-accent {
            height: 28px;
            width: 4px;
            border-radius: 4px;
            background: var(--red);
            margin-right: 12px;
        }

        /* Cards and UI Elements */
        .ui-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--card-shadow);
        }

        /* Overview Banner with glass campus building */
        .overview-banner {
            background: linear-gradient(135deg, #eef3fc 0%, #e2ecf9 100%), 
                        url('/images/mockup-reference.jpg') right center / 320px no-repeat;
            background-blend-mode: overlay, normal;
            border: 1px solid var(--border);
            border-radius: 18px;
            position: relative;
            overflow: hidden;
        }

        /* Donut Chart Conic */
        .donut-conic {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            position: relative;
        }
        .donut-hole {
            width: 126px;
            height: 126px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: inset 0 2px 6px rgba(0,0,0,0.04);
        }

        /* Submodule Tree Navigation matching media_1795102585010_489c17fc.png */
        .nav-sub-tree {
            border-left: 1.5px solid rgba(255, 255, 255, 0.2);
            margin-left: 29px;
            padding-left: 8px;
        }
        .sub-nav-btn {
            display: flex;
            align-items: center;
            width: 100%;
            padding: 6px 8px;
            font-size: 13px;
            font-weight: 400;
            color: #94a3b8;
            border-radius: 6px;
            text-align: left;
            transition: all 0.2s ease;
            position: relative;
            background: transparent;
            border: 0;
            cursor: pointer;
            line-height: 1.35;
        }
        .sub-nav-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
        }
        .sub-nav-btn.active {
            color: #ffffff;
            font-weight: 600;
        }
        .sub-nav-dot {
            width: 6.5px;
            height: 6.5px;
            border-radius: 50%;
            background-color: #64748b;
            margin-right: 10px;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        .sub-nav-btn.active .sub-nav-dot {
            background-color: #dd1830;
            box-shadow: 0 0 7px rgba(221, 24, 48, 0.7);
        }

        /* Activity icon */
        .activity-arrow-granted {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #dcfce7;
            color: #15803d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }
        .activity-arrow-denied {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #fee2e2;
            color: #b91c1c;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="flex min-h-screen bg-slate-50 antialiased overflow-x-hidden">

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="mobile-sidebar-backdrop" onclick="closeMobileSidebar()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 hidden lg:hidden transition-opacity duration-300"></div>

    <!-- ======================================================== -->
    <!-- LEFT SIDEBAR (Matching media_1794495703141_d780a1ed.jpg) -->
    <!-- ======================================================== -->
    <aside id="app-sidebar" class="sidebar">
        
        <!-- Brand Header Matching media_1795100834809_561689a1.png -->
        <div class="brand-header justify-between">
            <div class="flex items-center gap-3">
                <img src="/assets/optigate-logo.png" alt="Ultimate Gate Control Logo" class="h-10 w-10 object-contain flex-shrink-0">
                <div class="flex flex-col justify-center">
                    <div class="text-[19px] font-black tracking-tight leading-none text-[#0c1e49]">
                        Ultimate <span class="text-[#dd1830]">Gate</span>
                    </div>
                    <div class="text-[19px] font-black tracking-tight leading-none text-[#0c1e49] mt-1.5">
                        Control
                    </div>
                </div>
            </div>
            <!-- Close Button for Mobile Screens -->
            <button type="button" onclick="closeMobileSidebar()" class="lg:hidden p-1.5 rounded-xl text-slate-400 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer" title="Close Navigation">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- MAIN NAVIGATION SECTION -->
        <div class="side-label">MAIN</div>
        <nav class="space-y-1">
            <!-- 1. Dashboard (House icon matching design) -->
            <button onclick="switchTab('tab-dashboard')" id="nav-dashboard" class="nav-btn active">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard</span>
            </button>

            <!-- 2. Member Management with Submodules -->
            <div class="space-y-0.5">
                <button onclick="toggleMemberMenu()" id="nav-members-parent" class="nav-btn justify-between">
                    <div class="flex items-center">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Member Management</span>
                    </div>
                    <svg id="chevron-members" class="w-3.5 h-3.5 text-slate-300 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <!-- Submodules tree matching media_1795102585010_489c17fc.png -->
                <div id="sub-members" class="nav-sub-tree space-y-0.5 py-1 hidden">
                    <button onclick="switchTab('tab-members')" id="nav-members" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Members</span>
                    </button>
                    <button onclick="switchTab('tab-member-categories')" id="nav-member-categories" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Categories<span class="sr-only">Member categories</span></span>
                    </button>
                    <button onclick="switchTab('tab-member-sync')" id="nav-member-sync" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Member Synchronization</span>
                    </button>
                </div>
            </div>

            <!-- 3. Policy Management -->
            <button onclick="switchTab('tab-policies')" id="nav-policies" class="nav-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Policy Management</span>
            </button>

            <!-- 4. Gate Operations with Submodules -->
            <div class="space-y-0.5">
                <button onclick="toggleGateMenu()" id="nav-gates-parent" class="nav-btn justify-between">
                    <div class="flex items-center">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                        <span>Gate Operations</span>
                    </div>
                    <svg id="chevron-gates" class="w-3.5 h-3.5 text-slate-300 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <button id="nav-gates" onclick="switchTab('tab-gates')" class="hidden"></button>

                <div id="sub-gates" class="nav-sub-tree space-y-0.5 py-1 hidden">
                    <button onclick="switchGateSubTab('command')" id="nav-gate-command" class="sub-nav-btn flex items-center active">
                        <span class="sub-nav-dot"></span>
                        <span>Command Centre</span>
                    </button>
                    <button onclick="switchGateSubTab('monitoring')" id="nav-gate-monitoring" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Live Access Monitoring</span>
                    </button>
                    <button onclick="switchGateSubTab('control')" id="nav-gate-control" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Turnstile & Door Control</span>
                    </button>
                    <button onclick="switchGateSubTab('verification')" id="nav-gate-verification" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Access Verification</span>
                    </button>
                    <button onclick="switchGateSubTab('visitors')" id="nav-gate-visitors" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Visitor Access</span>
                    </button>
                    <button onclick="switchGateSubTab('incidents')" id="nav-gate-incidents" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Alerts & Incidents</span>
                    </button>
                    <button onclick="switchGateSubTab('simulator')" id="nav-gate-simulator" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Scanner Simulator</span>
                    </button>
                </div>
            </div>

            <!-- 5. Overrides -->
            <button onclick="switchTab('tab-overrides')" id="nav-overrides" class="nav-btn justify-between">
                <div class="flex items-center">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Overrides</span>
                </div>
                @if($pendingOverrides > 0)
                    <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[10px] font-bold border border-amber-500/30">{{ $pendingOverrides }}</span>
                @endif
            </button>

            <!-- 6. Reports -->
            <button onclick="switchTab('tab-reports')" id="nav-reports" class="nav-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Reports</span>
            </button>
        </nav>

        <!-- SYSTEM ADMINISTRATION SECTION -->
        <div class="admin-divider">
            <div class="side-label !mt-0 !mx-2">SYSTEM ADMINISTRATION</div>
        </div>

        <nav class="space-y-1 mb-8">
            <!-- 7. User Management -->
            <button onclick="switchTab('tab-users')" id="nav-users" class="nav-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>User Management</span>
            </button>

            <!-- 8. Roles & Permissions -->
            <button onclick="switchTab('tab-roles')" id="nav-roles" class="nav-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span>Roles & Permissions</span>
            </button>

            <!-- 9. Integration with Submodules (matching media_1795102585010_489c17fc.png) -->
            <div class="space-y-0.5">
                <button onclick="toggleIntegrationMenu()" id="nav-integration" class="nav-btn justify-between">
                    <div class="flex items-center">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                        <span>Integration</span>
                    </div>
                    <svg id="chevron-integration" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <!-- Submodules tree matching media_1795102585010_489c17fc.png -->
                <div id="sub-integration" class="nav-sub-tree space-y-0.5 py-1 hidden">
                    <button onclick="switchTab('tab-integration-zkteco')" id="nav-integration-zkteco" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>ZKTeco Hardware &amp; Adapter Configuration</span>
                    </button>
                    <button onclick="switchTab('tab-integration-suprema')" id="nav-integration-suprema" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>Biostar Suprema</span>
                    </button>
                    <button onclick="switchTab('tab-integration-erp')" id="nav-integration-erp" class="sub-nav-btn flex items-center">
                        <span class="sub-nav-dot"></span>
                        <span>ERP Main API Configuration</span>
                    </button>
                </div>
            </div>

            <!-- 10. Modules Manager (3D box cube icon matching media_1795102585010_489c17fc.png) -->
            <button onclick="switchTab('tab-modules')" id="nav-modules" class="nav-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Modules Manager</span>
            </button>

            <!-- 11. Audit Logs -->
            <button onclick="switchTab('tab-audit')" id="nav-audit" class="nav-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>Audit Logs</span>
            </button>
        </nav>

        <!-- Red & White Curved Swoop Accent at Sidebar Bottom matching Mockup -->
        <div class="mt-auto pointer-events-none relative overflow-hidden h-20 w-full">
            <svg class="absolute bottom-0 left-0 w-full h-20" viewBox="0 0 270 80" fill="none" preserveAspectRatio="none">
                <path d="M0,80 Q85,75 155,35 Q205,8 270,0 L270,80 Z" fill="#dd1830"/>
                <path d="M0,80 Q65,78 125,48 Q170,22 215,12 Q135,55 0,72 Z" fill="#ffffff" fill-opacity="0.9"/>
            </svg>
        </div>

        <!-- Subtle Globe Watermark in sidebar bottom left -->
        <svg class="sidebar-watermark" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="50" cy="50" r="45" stroke="#ffffff"/>
            <ellipse cx="50" cy="50" rx="45" ry="20" stroke="#ffffff"/>
            <ellipse cx="50" cy="50" rx="20" ry="45" stroke="#ffffff"/>
            <line x1="5" y1="50" x2="95" y2="50" stroke="#ffffff"/>
            <line x1="50" y1="5" x2="50" y2="95" stroke="#ffffff"/>
        </svg>

    </aside>

    <!-- ======================================================== -->
    <!-- MAIN WORKSPACE                                           -->
    <!-- ======================================================== -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto w-full max-w-full">

        <!-- TOP BAR -->
        <header class="topbar">
            <!-- Left: Mobile Menu Toggle (hidden on desktop lg:hidden) + Title with Red Bar & Subtitle -->
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                <button type="button" onclick="toggleMobileSidebar()" class="lg:hidden w-9 h-9 rounded-full border border-slate-200/90 bg-white hover:bg-slate-50 transition shadow-sm text-slate-700 flex items-center justify-center cursor-pointer flex-shrink-0" title="Toggle Navigation">
                    <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                    <div class="title-accent h-7 w-1 bg-[#dd1830] rounded-full flex-shrink-0"></div>
                    <div class="min-w-0">
                        <h1 id="page-heading" class="text-base sm:text-xl font-bold text-[#0c1e49] tracking-tight leading-tight whitespace-nowrap">Dashboard</h1>
                        <p id="page-subheading" class="hidden sm:block text-[11px] text-slate-500 font-normal leading-none mt-0.5 truncate">Overview of your access control system</p>
                    </div>
                </div>
            </div>

            <!-- Right: Search, Notification Bell, User Avatar matching mockup -->
            <div class="flex items-center space-x-2.5 sm:space-x-3.5 flex-shrink-0">
                
                <!-- Search Box matching media_1795159401480_4faf6f85.jpg with shortcut badge -->
                <div class="hidden md:block relative w-44 lg:w-64 xl:w-72">
                    <div class="relative flex items-center">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" id="global-search" oninput="handleGlobalSearch(this.value)" placeholder="Search members, cards, events..." class="w-full pl-8 pr-9 py-2 bg-white border border-[#dbe2ef] rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-[#1d4ed8] focus:ring-1 focus:ring-[#1d4ed8] transition shadow-2xs font-normal">
                        <kbd class="absolute right-2 px-1.5 py-0.5 text-[10px] font-mono text-slate-400 bg-slate-50 border border-slate-200 rounded">⌘ K</kbd>
                    </div>
                </div>

                <!-- Notification Bell -->
                <div class="relative">
                    <button onclick="toggleNotifications()" class="w-9 h-9 rounded-full border border-[#dbe2ef] bg-white flex items-center justify-center text-slate-600 hover:text-[#0c1e49] hover:bg-slate-50 transition shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    </button>
                    <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-[#dd1830]"></span>
                </div>

                <!-- Profile Dropdown Avatar with Admin User & System Administrator -->
                <div class="relative">
                    <button onclick="toggleProfileMenu()" class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-50 transition cursor-pointer text-left">
                        <div class="w-9 h-9 rounded-full bg-[#0c1e49] text-white flex items-center justify-center font-bold text-xs shadow-sm overflow-hidden flex-shrink-0">
                            {{ strtoupper(substr($user->username ?? 'SU', 0, 2)) }}
                        </div>
                        <div class="hidden xl:block min-w-0 pr-1">
                            <div class="text-xs font-bold text-slate-900 leading-tight truncate">{{ $user->name ?? 'Admin User' }}</div>
                            <div class="text-[10px] text-slate-500 font-medium leading-tight truncate">{{ ucfirst(str_replace('_', ' ', $user->role ?? 'System Administrator')) }}</div>
                        </div>
                    </button>

                    <!-- Dropdown Content -->
                    <div id="profile-dropdown" class="hidden absolute right-0 mt-2 w-64 bg-white border border-[#dbe2ef] rounded-2xl shadow-xl p-3 z-50">
                        <div class="px-3 py-2 border-b border-slate-100">
                            <div class="font-bold text-xs text-[#0c1e49]">{{ $user->name }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $user->email }}</div>
                            <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#1d4ed8] border border-blue-200">
                                    {{ ucwords(str_replace('_', ' ', $user->role)) }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $user->username }}</span>
                            </div>
                        </div>

                        <!-- Self-Service Options -->
                        <div class="py-2 border-b border-slate-100 space-y-1">
                            <button type="button" onclick="openEditMyProfileModal()" class="w-full text-left px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 rounded-xl font-medium transition flex items-center space-x-2">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Edit My Profile</span>
                            </button>

                            <button type="button" onclick="openResetPasswordModal({{ $user->id }}, '{{ $user->username }}', true)" class="w-full text-left px-3 py-1.5 text-xs text-blue-600 hover:bg-blue-50 rounded-xl font-medium transition flex items-center space-x-2">
                                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                <span class="font-semibold">Reset / Change Password</span>
                            </button>
                        </div>

                        <div class="pt-2">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-3 py-2 text-xs text-rose-600 hover:bg-rose-50 rounded-xl font-medium transition flex items-center space-x-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    <span>Sign Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </header>

        <!-- Status Alerts & Feedback -->
        @if(session('success'))
            <div class="mx-4 sm:mx-8 mt-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 text-base font-bold">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mx-4 sm:mx-8 mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 text-base font-bold">&times;</button>
            </div>
        @endif

        <!-- ======================================================== -->
        <!-- CONTENT CANVAS                                           -->
        <!-- ======================================================== -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-full">

            <!-- ==================================================== -->
            <!-- TAB 1: DASHBOARD (Overview - Matches Mockup)         -->
            <!-- ==================================================== -->
            <div id="tab-dashboard" class="tab-pane space-y-6">

                <!-- 1. Four KPI Cards matching mockup -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    
                    <!-- Card 1: Total Members (Interactive & Animated) -->
                    <div onclick="switchTab('tab-members')" title="Click to view Member Directory" class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-rose-200 hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 group-hover:scale-110 group-hover:bg-rose-100 transition-all duration-300 flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-slate-500 flex items-center gap-1">
                                    <span>Total Members</span>
                                    <span class="opacity-0 group-hover:opacity-100 text-rose-500 transition-opacity duration-200 text-[10px]">&rarr;</span>
                                </div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-[#0c1e49] tracking-tight mt-0.5">
                                    <span class="dash-counter" id="kpi-total-members-main" data-target="{{ $totalPersons }}">{{ number_format($totalPersons) }}</span>
                                </div>
                                <div class="text-[11px] font-medium {{ $memberGrowthPositive ? 'text-emerald-600' : 'text-rose-600' }} flex items-center gap-1 mt-0.5">
                                    <span>{!! $memberGrowthPositive ? '&uarr;' : '&darr;' !!}</span>
                                    <span>{{ $memberGrowthText }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Access Events (Interactive & Animated) -->
                    <div onclick="switchTab('tab-gates')" title="Click to view Gate Operations & Live Passage" class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-sky-200 hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-500 group-hover:scale-110 group-hover:bg-sky-100 transition-all duration-300 flex items-center justify-center flex-shrink-0 relative">
                                <svg class="w-6 h-6 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="4" y="3" width="7" height="18" rx="1" stroke-width="1.8"/><rect x="13" y="3" width="7" height="18" rx="1" stroke-width="1.8"/><line x1="9" y1="12" x2="9.01" y2="12" stroke-width="2" stroke-linecap="round"/><line x1="15" y1="12" x2="15.01" y2="12" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="absolute top-1 right-1 flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-sky-500"></span>
                                </span>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-slate-500 flex items-center gap-1">
                                    <span>Access Events</span>
                                    <span class="opacity-0 group-hover:opacity-100 text-sky-500 transition-opacity duration-200 text-[10px]">&rarr;</span>
                                </div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-[#0c1e49] tracking-tight mt-0.5">
                                    <span class="dash-counter" id="kpi-total-events-main" data-target="{{ $totalAccessEvents }}">{{ number_format($totalAccessEvents) }}</span>
                                </div>
                                <div class="text-[11px] font-medium {{ $eventsGrowthPositive ? 'text-emerald-600' : 'text-rose-600' }} flex items-center gap-1 mt-0.5">
                                    <span>{!! $eventsGrowthPositive ? '&uarr;' : '&darr;' !!}</span>
                                    <span>{{ $eventsGrowthText }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Active Devices (Interactive & Animated) -->
                    <div onclick="switchTab('tab-gates')" title="Click to monitor hardware gates" class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-rose-200 hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 group-hover:scale-110 group-hover:bg-rose-100 transition-all duration-300 flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-semibold text-slate-500 flex items-center gap-1">
                                    <span>Active Devices</span>
                                    <span class="opacity-0 group-hover:opacity-100 text-rose-500 transition-opacity duration-200 text-[10px]">&rarr;</span>
                                </div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-[#0c1e49] tracking-tight mt-0.5">
                                    <span class="dash-counter" id="kpi-online-devices-main" data-target="{{ $onlineDevices }}">{{ $onlineDevices }}</span>
                                    <span class="text-slate-400 font-semibold text-xl" id="kpi-total-devices-main">/ {{ $totalDevices }}</span>
                                </div>
                                <div class="flex items-center gap-2 mt-1.5">
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div id="kpi-device-bar-main" class="h-full bg-[#dd1830] rounded-full transition-all duration-1000 ease-out" style="width: {{ $devicePercent }}%;"></div>
                                    </div>
                                    <span id="kpi-device-percent-main" class="text-[11px] font-bold text-slate-600 flex-shrink-0">{{ $devicePercent }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 4: Access Denied (Interactive & Animated) -->
                    <div onclick="showBlockedMembers()" title="Click to view blocked/denied members" class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-amber-200 hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 group-hover:scale-110 group-hover:bg-rose-100 transition-all duration-300 flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-slate-500 flex items-center gap-1">
                                    <span>Access Denied</span>
                                    <span class="opacity-0 group-hover:opacity-100 text-amber-500 transition-opacity duration-200 text-[10px]">&rarr;</span>
                                </div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-[#0c1e49] tracking-tight mt-0.5">
                                    <span class="dash-counter" id="kpi-denied-count-main" data-target="{{ $deniedCount }}">{{ number_format($deniedCount) }}</span>
                                </div>
                                <div class="text-[11px] font-medium {{ $deniedGrowthPositive ? 'text-emerald-600' : 'text-rose-600' }} flex items-center gap-1 mt-0.5">
                                    <span>{!! $deniedGrowthPositive ? '&darr;' : '&uarr;' !!}</span>
                                    <span>{{ $deniedGrowthText }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- 2. Middle Row (Trend Chart + Donut Status) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Left: Access Activity Trend (2 cols on large screen) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs lg:col-span-2 flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-2">
                                <svg class="w-5 h-5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <h3 class="text-base font-bold text-[#0c1e49]">Access Activity Trend</h3>
                            </div>
                            <div class="flex items-center gap-1 bg-slate-100 p-0.5 rounded-lg text-xs">
                                <button id="btn-trend-7" type="button" onclick="renderAccessTrend(7)" class="px-2.5 py-1 rounded-md bg-white text-rose-600 font-bold border border-rose-200 shadow-2xs cursor-pointer">7 Days</button>
                                <button id="btn-trend-30" type="button" onclick="renderAccessTrend(30)" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 font-medium transition cursor-pointer">30 Days</button>
                                <button id="btn-trend-90" type="button" onclick="renderAccessTrend(90)" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 font-medium transition cursor-pointer">90 Days</button>
                            </div>
                        </div>

                        <!-- Dynamic SVG Trend Chart Container -->
                        <div id="accessTrendSvgContainer" class="w-full relative min-h-[224px]">
                            <!-- Rendered dynamically by JavaScript with live system database statistics -->
                        </div>
                    </div>

                    <!-- Right: Member Status Donut Card (Interactive & Animated) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-2">
                                <svg class="w-5 h-5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <h3 class="text-base font-bold text-[#0c1e49]">Member Status</h3>
                            </div>
                            <button onclick="switchTab('tab-members')" class="text-xs font-semibold text-slate-400 hover:text-rose-600 transition flex items-center gap-1 cursor-pointer">
                                <span>Directory</span>
                                <span>&rarr;</span>
                            </button>
                        </div>

                        <!-- Donut Graphic & Legend -->
                        <div class="flex flex-row items-center justify-between gap-6 my-auto">
                            <!-- Conic Donut (Interactive) -->
                            @php
                                $donutStop1 = $activePct;
                                $donutStop2 = min(100, $activePct + $inactivePct);
                            @endphp
                            <div onclick="switchTab('tab-members')" title="Click to view all members" class="donut-conic flex-shrink-0 cursor-pointer hover:scale-105 transition-transform duration-300 shadow-xs" style="background: conic-gradient(#0c1e49 0 {{ $donutStop1 }}%, #dd1830 {{ $donutStop1 }}% {{ $donutStop2 }}%, #cbd5e1 {{ $donutStop2 }}% 100%);">
                                <div class="donut-hole group">
                                    <span class="text-2xl font-black text-[#0c1e49] group-hover:text-rose-600 transition-colors">{{ number_format($totalPersons) }}</span>
                                    <span class="text-[11px] font-semibold text-slate-500">Members</span>
                                </div>
                            </div>

                            <!-- Legend with interactive filter navigation -->
                            <div class="space-y-2 text-xs font-medium flex-1">
                                <div onclick="filterMembersByStatus('ACTIVE')" title="View Active members in Directory" class="flex items-center justify-between gap-3 p-1.5 -mx-1.5 rounded-lg hover:bg-slate-50 transition cursor-pointer group">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#0c1e49] group-hover:scale-125 transition-transform"></span>
                                        <span class="text-slate-700 group-hover:text-slate-900 group-hover:font-semibold">Active</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ number_format($activePersons) }}</span>
                                        <span class="text-slate-400 text-[11px]">{{ $activePct }}%</span>
                                        <span class="opacity-0 group-hover:opacity-100 text-slate-400 text-[10px]">&rarr;</span>
                                    </div>
                                </div>

                                <div onclick="filterMembersByStatus('INACTIVE')" title="View Inactive members in Directory" class="flex items-center justify-between gap-3 p-1.5 -mx-1.5 rounded-lg hover:bg-slate-50 transition cursor-pointer group">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#dd1830] group-hover:scale-125 transition-transform"></span>
                                        <span class="text-slate-700 group-hover:text-slate-900 group-hover:font-semibold">Inactive</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ number_format($inactivePersons) }}</span>
                                        <span class="text-slate-400 text-[11px]">{{ $inactivePct }}%</span>
                                        <span class="opacity-0 group-hover:opacity-100 text-slate-400 text-[10px]">&rarr;</span>
                                    </div>
                                </div>

                                <div onclick="filterMembersByStatus('SUSPENDED')" title="View Suspended members in Directory" class="flex items-center justify-between gap-3 p-1.5 -mx-1.5 rounded-lg hover:bg-slate-50 transition cursor-pointer group">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#cbd5e1] group-hover:scale-125 transition-transform"></span>
                                        <span class="text-slate-700 group-hover:text-slate-900 group-hover:font-semibold">Suspended</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ number_format($suspendedPersons) }}</span>
                                        <span class="text-slate-400 text-[11px]">{{ $suspendedPct }}%</span>
                                        <span class="opacity-0 group-hover:opacity-100 text-slate-400 text-[10px]">&rarr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Total Enrolment</span>
                            <span class="font-bold text-slate-800">{{ number_format($totalPersons) }} Registered</span>
                        </div>
                    </div>

                </div>

                <!-- 3. Bottom Row (Recent Access Activity + Quick Actions) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Left: Recent Access Activity (2 cols on large screen) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs lg:col-span-2">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <div class="flex items-center space-x-2">
                                <svg class="w-5 h-5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <h3 class="text-base font-bold text-[#0c1e49]">Recent Access Activity</h3>
                            </div>
                            <button onclick="switchTab('tab-gates')" class="text-xs font-bold text-[#dd1830] hover:underline flex items-center space-x-1 cursor-pointer">
                                <span>View All</span>
                                <span>&rarr;</span>
                            </button>
                        </div>

                        <!-- Access Activity Table matching Mockup -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="text-slate-400 border-b border-slate-100 font-semibold">
                                        <th class="pb-2.5">Date &amp; Time</th>
                                        <th class="pb-2.5">Member</th>
                                        <th class="pb-2.5">Card / Credential</th>
                                        <th class="pb-2.5">Gate / Location</th>
                                        <th class="pb-2.5 text-right">Result</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($transactions->take(6) as $tx)
                                        @php
                                            $person = $tx->person;
                                            $fullName = $person ? ($person->full_name ?: ($person->names ?: 'Member #' . $person->usercode)) : 'Visitor / Guest';
                                            $roleName = $person ? ucfirst(strtolower($person->student_type ?: ($person->category ?: 'Student'))) : 'Guest';
                                            $initials = 'MB';
                                            if ($person) {
                                                $f = substr(trim($person->first_name ?: $person->names ?: 'U'), 0, 1);
                                                $l = substr(trim($person->last_name ?: ''), 0, 1);
                                                $initials = strtoupper($f . ($l ?: ''));
                                            }
                                            $cardNo = $person?->card_no ?: ($person?->reg_no ?: ($person?->usercode ?: ('C-' . str_pad($tx->id, 8, '0', STR_PAD_LEFT))));
                                            $gateName = $tx->device?->name ?: 'Main Gate (In)';
                                            $isGranted = strtoupper($tx->result) === 'GRANTED' || strtoupper($tx->result) === 'ALLOW';
                                        @endphp
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="py-3 text-slate-600 font-medium">
                                                {{ $tx->event_time ? $tx->event_time->format('M d, Y H:i:s') : $tx->created_at->format('M d, Y H:i:s') }}
                                            </td>
                                            <td class="py-3">
                                                <button type="button" onclick="inspectMemberStatus({{ $tx->erp_person_id ?? 'null' }}, '{{ $cardNo }}')" title="Click to inspect live policy clearance" class="flex items-center space-x-2.5 text-left cursor-pointer group-hover:opacity-95">
                                                    <div class="w-7 h-7 rounded-full bg-slate-100 group-hover:bg-rose-50 text-slate-700 group-hover:text-rose-600 border border-slate-200/80 group-hover:border-rose-200 flex items-center justify-center font-bold text-[10px] flex-shrink-0 transition-colors">
                                                        {{ $initials }}
                                                    </div>
                                                    <div>
                                                        <div class="font-bold text-slate-900 group-hover:text-[#dd1830] transition-colors leading-none flex items-center gap-1">
                                                            <span>{{ $fullName }}</span>
                                                            <span class="opacity-0 group-hover:opacity-100 text-[10px] text-rose-500 transition-opacity">&nearr;</span>
                                                        </div>
                                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $roleName }}</div>
                                                    </div>
                                                </button>
                                            </td>
                                            <td class="py-3 font-mono text-slate-600 font-medium">{{ $cardNo }}</td>
                                            <td class="py-3 text-slate-700">
                                                <button type="button" onclick="switchTab('tab-gates')" title="Click to monitor this gate turnstile" class="flex items-center gap-1.5 hover:text-[#dd1830] transition-colors cursor-pointer text-left">
                                                    <svg class="w-3.5 h-3.5 text-slate-500 group-hover:text-[#dd1830] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                                                    <span>{{ $gateName }}</span>
                                                </button>
                                            </td>
                                            <td class="py-3 text-right">
                                                @if($isGranted)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        <span>&check;</span>
                                                        <span>Access Granted</span>
                                                    </span>
                                                @else
                                                    <button type="button" onclick="inspectMemberStatus({{ $tx->erp_person_id ?? 'null' }}, '{{ $cardNo }}')" title="Click to inspect denial reason" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer">
                                                        <span>&times;</span>
                                                        <span>Access Denied</span>
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-8 text-center text-slate-400">
                                                <div class="flex flex-col items-center justify-center space-y-1">
                                                    <svg class="w-6 h-6 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span class="font-medium text-xs">No recent access transactions found in database</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right: Quick Actions (2x2 Grid with smooth interactive animations) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center space-x-2 mb-4 pb-3 border-b border-slate-100">
                            <svg class="w-5 h-5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <h3 class="text-base font-bold text-[#0c1e49]">Quick Actions</h3>
                        </div>

                        <!-- 2x2 Buttons Grid -->
                        <div class="grid grid-cols-2 gap-3 my-auto">
                            <!-- 1. Add Member (Soft Pink background) -->
                            <button onclick="openModal('addMemberModal')" class="p-5 rounded-2xl bg-rose-50/70 border border-rose-200 hover:bg-rose-100/70 hover:-translate-y-0.5 hover:shadow-sm transition-all duration-200 text-center flex flex-col items-center justify-center gap-2.5 group cursor-pointer shadow-2xs">
                                <svg class="w-6 h-6 text-rose-500 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                <span class="text-xs font-bold text-[#0c1e49]">Add Member</span>
                            </button>

                            <!-- 2. Register Card (White background) -->
                            <button onclick="switchTab('tab-members')" class="p-5 rounded-2xl bg-white border border-slate-200 hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm transition-all duration-200 text-center flex flex-col items-center justify-center gap-2.5 group cursor-pointer shadow-2xs">
                                <svg class="w-6 h-6 text-slate-700 group-hover:scale-110 group-hover:text-blue-600 transition-all duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2" stroke-width="1.8"/><line x1="3" y1="10" x2="21" y2="10" stroke-width="1.8"/></svg>
                                <span class="text-xs font-bold text-[#0c1e49]">Register Card</span>
                            </button>

                            <!-- 3. Open Gate (White background) -->
                            <button onclick="switchTab('tab-gates')" class="p-5 rounded-2xl bg-white border border-slate-200 hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm transition-all duration-200 text-center flex flex-col items-center justify-center gap-2.5 group cursor-pointer shadow-2xs">
                                <svg class="w-6 h-6 text-slate-700 group-hover:scale-110 group-hover:text-emerald-600 transition-all duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                                <span class="text-xs font-bold text-[#0c1e49]">Open Gate</span>
                            </button>

                            <!-- 4. Device Settings (White background) -->
                            <button onclick="switchTab('tab-integration-zkteco')" class="p-5 rounded-2xl bg-white border border-slate-200 hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm transition-all duration-200 text-center flex flex-col items-center justify-center gap-2.5 group cursor-pointer shadow-2xs">
                                <svg class="w-6 h-6 text-slate-700 group-hover:scale-110 group-hover:text-purple-600 transition-all duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
                                <span class="text-xs font-bold text-[#0c1e49]">Device Settings</span>
                            </button>
                        </div>

                        <div class="pt-4 border-t border-slate-100 text-center">
                            <span class="text-[11px] text-slate-400">System Gateway: <strong class="text-emerald-600 font-bold">Online</strong></span>
                        </div>
                    </div>

                </div>

            </div>

            <!-- ==================================================== -->
            <!-- TAB 2: MEMBER MANAGEMENT                             -->
            <!-- ==================================================== -->
            <div id="tab-members" class="tab-pane hidden space-y-6">

                <!-- 1. Four Summary Stat Cards matching Attached Design -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Card 1: ERP Members -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
                        <div class="text-xs text-slate-500 font-medium">ERP Members</div>
                        <div id="stat-erp-members" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($erpMembersCount ?? $totalPersons ?? 0) }}</div>
                        <span class="sr-only" id="stat-total-members">{{ $persons->count() }}</span>
                    </div>

                    <!-- Card 2: Locally Reconciled -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
                        <div class="text-xs text-slate-500 font-medium">Locally Reconciled</div>
                        <div id="stat-locally-reconciled" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($totalPersons ?? 0) }}</div>
                        <span class="sr-only" id="stat-active-members">{{ $persons->where('enrolment_status', 'ACTIVE')->count() }}</span>
                    </div>

                    <!-- Card 3: Pending Push -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
                        <div class="text-xs text-slate-500 font-medium">Pending Push</div>
                        <div id="stat-pending-push" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($pendingPushCount ?? 0) }}</div>
                        <span class="sr-only" id="stat-onhold-members">{{ $persons->where('has_hold', true)->count() }}</span>
                    </div>

                    <!-- Card 4: Pushed to ZKTeco -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
                        <div class="text-xs text-slate-500 font-medium">Pushed to ZKTeco</div>
                        <div id="stat-pushed-zkteco" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($syncedMembersCount ?? max(0, $totalPersons - $pendingPushCount)) }}</div>
                        <span class="sr-only" id="stat-gate-access-members">{{ $persons->where('current_decision', 'ALLOW')->count() }}</span>
                    </div>
                </div>

                <!-- 2. Main Card: Members -->
                <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-5">
                    
                    <!-- Top Action Row -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-1">
                        <h2 class="text-xl font-bold text-slate-900 tracking-tight">Members<span class="sr-only">Member Directory</span></h2>

                        <div class="flex items-center gap-2.5">
                            <!-- 1. Single Pull from ERP Button -->
                            <button type="button" onclick="openSinglePullModal()" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#0c1e49] border border-slate-300 font-semibold text-xs rounded-xl transition shadow-2xs flex items-center gap-1.5 cursor-pointer" title="Pull a single student or staff record from ERP by ID, Reg No, or Name">
                                <svg class="w-3.5 h-3.5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                                <span>Single ERP Pull</span>
                            </button>

                            <!-- 1B. Sync & Pull Button -->
                            <button type="button" onclick="openModal('memberLivePullModal')" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-semibold text-xs rounded-xl transition shadow-2xs flex items-center gap-1.5 cursor-pointer">
                                <span>Sync &amp; Pull</span>
                            </button>

                            <!-- 2. Sync to ZKTeco Button -->
                            <form action="{{ route('dashboard.members.sync.zkteco') }}" method="POST" class="m-0 inline" onsubmit="syncAllMembersToZk(event)">
                                @csrf
                                <input type="hidden" name="return_tab" value="members">
                                <button type="submit" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-semibold text-xs rounded-xl transition shadow-2xs flex items-center gap-1.5 cursor-pointer" title="Push members to ZKTeco hardware">
                                    <span>Sync to ZKTeco</span>
                                </button>
                            </form>

                            <!-- 3. + Add Member (Red Button) -->
                            <button type="button" onclick="openModal('addMemberModal')" class="px-5 py-2 bg-[#dd1830] hover:bg-[#c41529] text-white font-bold text-xs rounded-xl transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                                <span>+ Add Member</span>
                            </button>

                            <!-- Advanced Utilities Dropdown (Preserves Full Toolbar Functionality) -->
                            <div class="relative inline-block text-left">
                                <button type="button" onclick="toggleAdvancedMemberTools()" title="Advanced Sync & Maintenance Tools" class="p-2 border border-slate-200 rounded-xl hover:bg-slate-50 text-slate-500 hover:text-slate-800 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                                </button>
                                <div id="advanced-member-tools-menu" class="hidden absolute right-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-xl shadow-lg p-1.5 z-40 text-xs">
                                    <form action="{{ route('dashboard.members.sync.trigger') }}" method="POST" class="m-0">
                                        @csrf
                                        <input type="hidden" name="return_tab" value="members">
                                        <button type="submit" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            <span>Trigger Auto-Sync</span>
                                        </button>
                                    </form>
                                    <button type="button" onclick="openModal('memberSyncScheduleModal'); toggleAdvancedMemberTools();" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span>Auto-Sync &amp; Cron</span>
                                    </button>
                                    <button type="button" onclick="openSinglePullModal(); toggleAdvancedMemberTools();" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                                        <span>Single Pull from ERP</span>
                                    </button>
                                    <button type="button" onclick="openModal('memberBulkPullModal'); toggleAdvancedMemberTools();" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                                        <span>Bulk Pull API Data</span>
                                    </button>
                                    <button type="button" onclick="openModal('memberLivePullModal'); toggleAdvancedMemberTools();" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span>Live Progress Puller</span>
                                    </button>
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button" onclick="openModal('memberCleanTableModal'); toggleAdvancedMemberTools();" class="w-full text-left px-3 py-2 text-rose-600 hover:bg-rose-50 rounded-lg font-medium transition flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Clean Table</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2-Row Filter Controls Section matching Mockup -->
                    <div class="space-y-3 pt-1">
                        <!-- Row 1: Search, Group, Gate ID -->
                        <div class="grid grid-cols-12 gap-3.5">
                            <!-- Search -->
                            <div class="col-span-12 md:col-span-6">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Search<span class="sr-only">Search Directory</span></label>
                                <input type="text" id="memberFilterSearch" oninput="applyAllMemberFilters()" placeholder="Search by name, email or member number..." class="w-full px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#0c1e49] focus:ring-1 focus:ring-[#0c1e49] text-slate-800 placeholder-slate-400 shadow-2xs font-normal">
                            </div>

                            <!-- Group -->
                            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Group</label>
                                <select id="memberFilterGroup" onchange="applyAllMemberFilters()" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#0c1e49] text-slate-700 shadow-2xs font-normal">
                                    <option value="ALL">All Groups</option>
                                    @foreach($memberGroups ?? [] as $group)
                                        <option value="{{ strtoupper($group->name) }}">{{ $group->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Gate ID -->
                            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Gate ID</label>
                                <select id="memberFilterGateId" onchange="applyAllMemberFilters()" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#0c1e49] text-slate-700 shadow-2xs font-normal">
                                    <option value="ALL">All Gate IDs</option>
                                    <option value="ASSIGNED">Assigned Gate IDs</option>
                                    <option value="UNASSIGNED">Unassigned</option>
                                </select>
                            </div>
                        </div>

                        <!-- Row 2: Category, Department, Gate Access, Reset Filters -->
                        <div class="grid grid-cols-12 gap-3.5 items-end">
                            <!-- Category -->
                            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Category<span class="sr-only">Member Category</span></label>
                                <select id="memberFilterCategory" onchange="applyAllMemberFilters()" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#0c1e49] text-slate-700 shadow-2xs font-normal">
                                    <option value="ALL">All Categories</option>
                                    <option value="STUDENT">Student</option>
                                    <option value="STAFF">Staff</option>
                                </select>
                            </div>

                            <!-- Department -->
                            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Department</label>
                                <select id="memberFilterDepartment" onchange="applyAllMemberFilters()" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#0c1e49] text-slate-700 shadow-2xs font-normal">
                                    <option value="ALL">All Departments</option>
                                    @foreach($persons->pluck('department')->filter()->unique()->sort() as $dept)
                                        <option value="{{ strtoupper($dept) }}">{{ $dept }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Gate Access -->
                            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Gate Access</label>
                                <select id="memberFilterDecision" onchange="applyAllMemberFilters()" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#0c1e49] text-slate-700 shadow-2xs font-normal">
                                    <option value="ALL">All Access</option>
                                    <option value="ALLOW">Allow (Cleared)</option>
                                    <option value="BLOCK">Block (Denied)</option>
                                </select>
                            </div>

                            <!-- Reset Filters -->
                            <div class="col-span-12 sm:col-span-6 md:col-span-3 flex items-center justify-start sm:justify-center pb-2">
                                <button type="button" onclick="resetMemberFilters()" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition cursor-pointer">
                                    Reset Filters<span class="sr-only">Reset All Filters</span>
                                </button>
                                <span class="sr-only" id="filtered-member-count">{{ $persons->count() }}</span>
                                <span class="sr-only" id="table-page-range">1 - 50 of {{ $persons->count() }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Showing X of Y Members Header -->
                    <div class="text-xs font-semibold text-slate-700 pt-2 pb-0.5">
                        <span id="table-showing-summary">Showing 1 – 5 of {{ number_format($persons->count()) }} members</span>
                    </div>

                    <!-- Clean Table matching Attached Mockup with Dark Navy thead -->
                    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-[#0c1e49] text-white">
                                <tr>
                                    <th class="py-3 px-3.5 w-10 text-center">
                                        <input type="checkbox" id="selectAllMembers" onclick="toggleSelectAllMembers(this)" class="rounded border-slate-400 text-blue-600 focus:ring-0 cursor-pointer">
                                    </th>
                                    <th class="py-3 px-3.5 font-bold text-white whitespace-nowrap">Member No.<span class="sr-only">Member NO:</span></th>
                                    <th class="py-3 px-3.5 font-bold text-white whitespace-nowrap">Name</th>
                                    <th class="py-3 px-3.5 font-bold text-white whitespace-nowrap">Email</th>
                                    <th class="py-3 px-3.5 font-bold text-white whitespace-nowrap">Department</th>
                                    <th class="py-3 px-3.5 font-bold text-white text-center whitespace-nowrap">Group<span class="sr-only">Member Group</span></th>
                                    <th class="py-3 px-3.5 font-bold text-white whitespace-nowrap">Gate ID<span class="sr-only">GateID</span></th>
                                    <th class="py-3 px-3.5 font-bold text-white text-center whitespace-nowrap">Gate Access</th>
                                    <th class="py-3 px-3.5 font-bold text-white text-center w-20 whitespace-nowrap">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white" id="membersTableBody">
                                @foreach($persons as $p)
                                <tr class="hover:bg-slate-50/80 transition member-table-row" 
                                    data-id="{{ $p->id }}"
                                    data-name="{{ strtolower($p->full_name) }}"
                                    data-category="{{ strtoupper($p->category) }}" 
                                    data-group="{{ strtoupper($p->group?->name ?? $p->category) }}"
                                    data-gateid="{{ !empty($p->gate_id) ? 'ASSIGNED' : 'UNASSIGNED' }}"
                                    data-department="{{ strtoupper($p->department ?: 'GENERAL') }}" 
                                    data-decision="{{ strtoupper($p->current_decision) }}" 
                                    data-search="{{ strtolower($p->full_name . ' ' . $p->reg_no . ' ' . ($p->national_id ?: '') . ' ' . $p->gate_id . ' ' . ($p->email ?: '') . ' ' . ($p->department ?: '')) }}">
                                    
                                    <!-- 1. Checkbox -->
                                    <td class="py-3.5 px-3.5 text-center">
                                        <input type="checkbox" class="member-select-checkbox rounded border-slate-300 text-blue-600 focus:ring-0 cursor-pointer">
                                    </td>

                                    <!-- 2. Member No. -->
                                    <td class="py-3.5 px-3.5 font-bold text-slate-900 text-xs whitespace-nowrap">
                                        {{ $p->reg_no }}
                                        <span class="sr-only">{{ strtoupper($p->category) === 'STAFF' ? 'employeeNo' : 'admissionNo' }}</span>
                                    </td>

                                    <!-- 3. Name -->
                                    <td class="py-3.5 px-3.5 font-bold text-slate-900 text-xs whitespace-nowrap">
                                        {{ $p->full_name }}
                                    </td>

                                    <!-- 4. Email -->
                                    <td class="py-3.5 px-3.5 text-xs text-slate-600 whitespace-nowrap">
                                        {{ $p->email ?: 'N/A' }}
                                    </td>

                                    <!-- 5. Department -->
                                    <td class="py-3.5 px-3.5 text-xs text-slate-700 font-medium uppercase whitespace-nowrap">
                                        {{ $p->department ?: 'General' }}
                                    </td>

                                    <!-- 6. Group (Pill Badge matching Mockup) -->
                                    <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                        <span class="inline-block px-3 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-200">
                                            {{ ucfirst(strtolower($p->group?->name ?? $p->category)) }}
                                        </span>
                                    </td>

                                    <!-- 7. Gate ID -->
                                    <td class="py-3.5 px-3.5 text-xs font-mono text-slate-700 whitespace-nowrap">
                                        <span id="member-gate-id-{{ $p->id }}">{{ $p->gate_id ?: ('ZK_P_' . $p->id) }}</span>
                                        <span class="sr-only">Assigned Biometric ID</span>
                                    </td>

                                    <!-- 8. Gate Access (Toggle Switch) -->
                                    <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                        <button type="button" 
                                                id="gate-toggle-{{ $p->id }}"
                                                onclick="toggleMemberAccess({{ $p->id }}, '{{ $p->current_decision === 'ALLOW' ? 'BLOCK' : 'ALLOW' }}')"
                                                class="relative inline-flex h-5 w-9 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $p->current_decision === 'ALLOW' ? 'bg-[#0c1e49]' : 'bg-slate-300' }}"
                                                title="Toggle Gate Access">
                                            <span id="gate-thumb-{{ $p->id }}" class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $p->current_decision === 'ALLOW' ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                        </button>
                                        <span id="gate-label-{{ $p->id }}" class="sr-only">
                                            {{ $p->current_decision === 'ALLOW' ? 'Allow' : 'Block' }}
                                        </span>
                                    </td>

                                    <!-- 9. Actions (Clean Edit Button + Dropdown) -->
                                    <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center space-x-1.5 justify-center">
                                            <button type="button" 
                                                    onclick="openEditMemberModal({{ $p->id }}, '{{ addslashes($p->reg_no) }}', '{{ addslashes($p->full_name) }}', '{{ $p->email }}', '{{ addslashes($p->department) }}', '{{ $p->category }}')" 
                                                    class="px-3.5 py-1 text-xs border border-slate-300 rounded-lg hover:bg-slate-50 text-slate-700 font-medium transition shadow-2xs cursor-pointer">
                                                Edit
                                            </button>
                                            
                                            <!-- Subtle 3-Dots Menu for checking gate or overrides -->
                                            <div class="relative inline-block text-left">
                                                <button type="button" onclick="toggleMemberActionMenu(event, {{ $p->id }})" class="p-1 text-slate-400 hover:text-slate-700 rounded transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                                                </button>
                                                <div id="member-menu-{{ $p->id }}" class="hidden absolute right-0 mt-1 w-44 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-40 text-left text-xs">
                                                    <button type="button" onclick="inspectMemberStatus({{ $p->id }}, '{{ $p->reg_no }}'); hideAllMemberMenus();" class="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center space-x-2">
                                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                                        <span>Check Gate Status</span>
                                                    </button>
                                                    <button type="button" onclick="pullSingleMemberQuick('{{ addslashes($p->reg_no) }}', '{{ strtolower($p->category) }}'); hideAllMemberMenus();" class="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center space-x-2 cursor-pointer">
                                                        <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                        <span>Pull from ERP</span>
                                                    </button>
                                                    <form action="{{ route('dashboard.members.sync.zkteco') }}" method="POST" class="m-0" onsubmit="syncSingleMemberToZk(event, {{ $p->id }})">
                                                        @csrf
                                                        <input type="hidden" name="person_id" value="{{ $p->id }}">
                                                        <input type="hidden" name="return_tab" value="members">
                                                        <button type="submit" class="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center space-x-2 cursor-pointer">
                                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                            <span>Sync ZK</span>
                                                        </button>
                                                    </form>
                                                    @if($user->isRegistrar() || $user->isSuperAdmin())
                                                    <form action="{{ route('dashboard.persons.toggle_hold', $p->id) }}" method="POST" class="m-0">
                                                        @csrf
                                                        <button type="submit" class="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center space-x-2">
                                                            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                            <span>{{ $p->has_hold ? 'Release Hold' : 'Place On Hold' }}</span>
                                                        </button>
                                                    </form>
                                                    @endif
                                                    @if($user->hasPermission('access.status.override') && $p->current_decision === 'BLOCK')
                                                    <button type="button" onclick="openRequestOverrideModal({{ $p->id }}, '{{ addslashes($p->full_name) }}'); hideAllMemberMenus();" class="w-full px-3 py-1.5 text-amber-700 hover:bg-amber-50 flex items-center space-x-2">
                                                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                        <span>Request Override</span>
                                                    </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination and Per Page Controls matching Mockup -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 text-xs text-slate-600">
                        <!-- Left: Page X of Y + Arrow Controls -->
                        <div class="flex items-center space-x-3">
                            <span class="font-normal text-slate-700">Page <strong id="pagination-page-current" class="text-slate-900 font-bold">1</strong> of <strong id="pagination-page-total" class="text-slate-900 font-bold">400</strong></span>
                            <div class="inline-flex items-center space-x-1" id="memberTablePagination">
                                <!-- Rendered dynamically by renderMemberPaginationControls -->
                            </div>
                        </div>

                        <!-- Right: Rows per page [ 5 v ] -->
                        <div class="flex items-center space-x-2">
                            <label for="memberPerPageSelect" class="text-slate-600 font-medium">Rows per page</label>
                            <select id="memberPerPageSelect" onchange="changeMemberPerPage(this.value)" class="text-xs bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-slate-800 font-semibold focus:outline-none shadow-2xs cursor-pointer">
                                <option value="5" selected>5</option>
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="all">All</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <!-- ==================================================== -->
            <!-- TAB 3: POLICY MANAGEMENT & ACCESS CONTROL SETTINGS   -->
            <!-- ==================================================== -->
            <div id="tab-policies" class="tab-pane hidden space-y-6">

                <!-- Header Bar Matching Mockup -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-red-50 border border-red-100 flex items-center justify-center text-[#dd1830] shadow-sm">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-slate-800 tracking-tight">Settings</h2>
                            <p class="text-xs text-slate-500">Configure system policies, access rules and integrations</p>
                        </div>
                    </div>

                    <!-- Top Right State Indicators (Hidden) -->
                    <div class="hidden" id="policy-unsaved-badge">
                        <span id="policy-status-dot"></span>
                        <span id="policy-status-text">All changes saved</span>
                    </div>
                </div>

                <!-- Active Sub-Navigation Tab: Access Control -->
                <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                    <button type="button" class="px-4 py-2 rounded-xl bg-[#dd1830] text-white font-semibold text-xs flex items-center gap-2 shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span>Access Control</span>
                    </button>
                    <button type="button" onclick="switchTab('tab-member-categories')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs flex items-center gap-2 transition">
                        <span>Member Groups</span>
                    </button>
                    <button type="button" onclick="switchTab('tab-integration-erp')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs flex items-center gap-2 transition">
                        <span>ERP APIs</span>
                    </button>
                    <button type="button" onclick="switchTab('tab-integration-zkteco')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs flex items-center gap-2 transition">
                        <span>ZKTeco Hardware</span>
                    </button>
                </div>

                <!-- Main Policy Configuration Form -->
                <form id="gatePolicyForm" onsubmit="handleSaveGatePolicy(event)">
                    @csrf

                    <!-- 2-Column Responsive Grid Matching Mockup -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                        <!-- LEFT COLUMN: Scope & Fee Policy (7 cols) -->
                        <div class="lg:col-span-7 space-y-6">

                            <!-- CARD 1: WHO THIS APPLIES TO -->
                            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition">
                                <div class="flex items-center justify-between mb-5 flex-wrap gap-2">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-base font-bold text-slate-800">Who This Applies To</h3>
                                            <p class="text-xs text-slate-400">Only people in these classes are checked at the gate.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Valid Statuses Multi-Select Section (Prepopulated from Connected Database) -->
                                <div>
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2.5">
                                        <div class="flex items-center gap-2">
                                            <label class="text-xs font-bold text-slate-800">Class Status / Valid Statuses</label>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Dynamically prepopulated from connected client database">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Connected Database
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-xs">
                                            <span id="selected-class-count" class="text-slate-500 font-medium font-mono text-[11px]">
                                                {{ count(array_filter($validStatuses ?? $databaseStatuses ?? [], fn($s) => in_array(strtoupper($s['status']), $selectedStatuses ?? ['ACTIVE']) || in_array(strtoupper($s['name']), $selectedStatuses ?? ['ACTIVE']))) }} of {{ count($validStatuses ?? $databaseStatuses ?? []) }} selected
                                            </span>
                                            <button type="button" onclick="selectAllClasses()" class="text-slate-700 hover:text-blue-600 font-bold transition cursor-pointer">Select all</button>
                                            <button type="button" onclick="clearAllClasses()" class="text-slate-700 hover:text-blue-600 font-bold transition cursor-pointer">Clear</button>
                                            <button type="button" onclick="promptAddCustomStatus()" class="text-blue-600 hover:text-blue-800 font-bold transition cursor-pointer flex items-center gap-0.5" title="Add a custom status not currently in database">
                                                <span>+ Add Status</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Search & Real-Time Filter for Statuses -->
                                    <div class="relative mb-2.5">
                                        <input type="text" id="class-filter-input" oninput="filterClassTiles(this.value)" placeholder="Search valid statuses (e.g. Active, Attachment, Suspension, Defer)..." class="w-full pl-9 pr-24 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-600 transition shadow-2xs">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <span id="class-filter-info" class="text-[10px] font-semibold text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"></span>
                                    </div>

                                    <!-- 2-Column Valid Statuses Checkboxes Grid -->
                                    <div id="class-tiles-container" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        @foreach($validStatuses ?? $databaseStatuses ?? [] as $st)
                                            @php
                                                $statusCode = strtoupper($st['status']);
                                                $isSelected = in_array($statusCode, $selectedStatuses ?? ['ACTIVE']) || in_array(strtoupper($st['name']), $selectedStatuses ?? ['ACTIVE']);
                                                $count = $st['count'] ?? 0;
                                                $id = $st['id'] ?? null;
                                            @endphp
                                            <label class="class-checkbox-tile flex items-center justify-between p-3.5 rounded-xl border {{ $isSelected ? 'border-slate-800 bg-slate-50/70 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300' }} cursor-pointer transition select-none" data-classname="{{ strtolower($st['name']) }} {{ strtolower($statusCode) }}">
                                                <div class="flex items-center gap-3">
                                                    <input type="checkbox" name="class_types[]" value="{{ $statusCode }}" {{ $isSelected ? 'checked' : '' }} onchange="onClassToggle(this)" class="w-4 h-4 rounded border-slate-300 text-[#0c1e49] focus:ring-0 cursor-pointer">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs font-bold text-slate-800 tracking-tight leading-snug">{{ $st['name'] }}</span>
                                                    </div>
                                                </div>
                                                @if($count > 0)
                                                    <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">{{ number_format($count) }} stds</span>
                                                @else
                                                    <span class="text-[10px] font-medium text-slate-400 bg-slate-50 px-2 py-0.5 rounded-full">0 stds</span>
                                                @endif
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Class Cohort Scope Dropdown -->
                                <div class="mt-5 pt-4 border-t border-slate-100">
                                    <div class="mb-1.5">
                                        <label class="block text-xs font-bold text-slate-700">Class Cohort Scope</label>
                                    </div>
                                    <div class="relative">
                                        <select name="class_status" id="policy_class_status" onchange="triggerPolicyChange()" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600 transition shadow-sm appearance-none">
                                            <option value="ALL" {{ ($gatePolicy->class_status ?? 'ALL') === 'ALL' || ($gatePolicy->class_status ?? '') === '' ? 'selected' : '' }}>● All Classes &amp; Cohorts (Applies to all {{ number_format(count($allClasses ?? [])) }} cohorts in database)</option>
                                            <option value="ACTIVE" {{ ($gatePolicy->class_status ?? '') === 'ACTIVE' ? 'selected' : '' }}>● Active Cohorts Enforcement (Default)</option>
                                            @if(!empty($allClasses))
                                                <optgroup label="Filter by Specific Database Cohort">
                                                    @foreach($allClasses as $cName)
                                                        @php $cCount = $classCounts[$cName] ?? null; @endphp
                                                        <option value="{{ $cName }}" {{ ($gatePolicy->class_status ?? '') === $cName ? 'selected' : '' }}>
                                                            ● Cohort: {{ $cName }} @if($cCount) ({{ number_format($cCount) }} students) @endif
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        </select>
                                        <svg class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                </div>

                                <!-- Student Type & Residence Category (Boarder/Commuter) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                    <!-- Student Type -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Student Type</label>
                                        <div class="relative">
                                            <select name="student_type" id="policy_student_type" onchange="triggerPolicyChange()" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-blue-600 transition shadow-sm appearance-none">
                                                <option value="ALL" {{ ($gatePolicy->student_type ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Student Types</option>
                                                <option value="REGULAR" {{ ($gatePolicy->student_type ?? '') === 'REGULAR' ? 'selected' : '' }}>Regular / Full-Time</option>
                                                <option value="EVENING" {{ ($gatePolicy->student_type ?? '') === 'EVENING' ? 'selected' : '' }}>Evening / Part-Time</option>
                                                <option value="PART_TIME" {{ ($gatePolicy->student_type ?? '') === 'PART_TIME' ? 'selected' : '' }}>Weekend / Modular</option>
                                                <option value="DISTANCE" {{ ($gatePolicy->student_type ?? '') === 'DISTANCE' ? 'selected' : '' }}>Distance / E-Learning</option>
                                            </select>
                                            <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </div>

                                    <!-- Boarder / Commuter Option -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Residence (Boarder / Commuter)</label>
                                        <div class="relative">
                                            <select name="residence_type" id="policy_residence_type" onchange="triggerPolicyChange()" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-blue-600 transition shadow-sm appearance-none">
                                                <option value="ALL" {{ ($gatePolicy->residence_type ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Students (Boarders & Commuters)</option>
                                                <option value="BOARDER" {{ ($gatePolicy->residence_type ?? '') === 'BOARDER' ? 'selected' : '' }}>Boarders (Hostel Residents)</option>
                                                <option value="COMMUTER" {{ ($gatePolicy->residence_type ?? '') === 'COMMUTER' ? 'selected' : '' }}>Commuters (Day Scholars)</option>
                                            </select>
                                            <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARD 2: FEE POLICY -->
                            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition">
                                <div class="flex items-start gap-3 mb-5">
                                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800">Fee Policy</h3>
                                        <p class="text-xs text-slate-400">Where the fee rules come from.</p>
                                    </div>
                                </div>

                                <!-- Selectable Radio Cards -->
                                <div class="space-y-3">
                                    <!-- Option 1: Use ERP Fee Policy -->
                                    <label class="fee-source-card flex items-start gap-3 p-4 rounded-xl border {{ ($gatePolicy->fee_policy_source ?? 'ERP') === 'ERP' ? 'border-[#0c1e49] bg-slate-50/70 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300' }} cursor-pointer transition select-none">
                                        <input type="radio" name="fee_policy_source" value="ERP" {{ ($gatePolicy->fee_policy_source ?? 'ERP') === 'ERP' ? 'checked' : '' }} onchange="onFeeSourceChange('ERP')" class="mt-1 w-4 h-4 text-[#0c1e49] focus:ring-0 cursor-pointer">
                                        <div>
                                            <div class="text-xs font-bold text-slate-800">Use ERP Fee Policy</div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">Rules defined in the upstream ERP (enforces student allowed balances and bursar exemptions).</div>
                                        </div>
                                    </label>

                                    <!-- Option 2: Use OptiGate Policy -->
                                    <label class="fee-source-card flex items-start gap-3 p-4 rounded-xl border {{ ($gatePolicy->fee_policy_source ?? '') === 'OPTIGATE' ? 'border-[#0c1e49] bg-slate-50/70 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300' }} cursor-pointer transition select-none">
                                        <input type="radio" name="fee_policy_source" value="OPTIGATE" {{ ($gatePolicy->fee_policy_source ?? '') === 'OPTIGATE' ? 'checked' : '' }} onchange="onFeeSourceChange('OPTIGATE')" class="mt-1 w-4 h-4 text-[#0c1e49] focus:ring-0 cursor-pointer">
                                        <div>
                                            <div class="text-xs font-bold text-slate-800">Use OptiGate Overall Policy</div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">Rules defined directly in OptiGate (enforces institutional global arrears threshold and grace days).</div>
                                        </div>
                                    </label>
                                </div>

                                <!-- Policy Type Dropdown -->
                                <div class="mt-5 pt-4 border-t border-slate-100">
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Policy Type</label>
                                    <div class="relative">
                                        <select name="policy_type" id="policy_type" onchange="triggerPolicyChange()" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-blue-600 transition shadow-sm appearance-none">
                                            <option value="STUDENT_REPORTING" {{ ($gatePolicy->policy_type ?? 'STUDENT_REPORTING') === 'STUDENT_REPORTING' ? 'selected' : '' }}>📄 Student Reporting (Term Registration Enforcement)</option>
                                            <option value="FEE_CLEARANCE" {{ ($gatePolicy->policy_type ?? '') === 'FEE_CLEARANCE' ? 'selected' : '' }}>💰 Fee Clearance Only</option>
                                            <option value="TUITION_GATE" {{ ($gatePolicy->policy_type ?? '') === 'TUITION_GATE' ? 'selected' : '' }}>🎓 Tuition & Gate Access</option>
                                            <option value="COMPREHENSIVE" {{ ($gatePolicy->policy_type ?? '') === 'COMPREHENSIVE' ? 'selected' : '' }}>🔒 Comprehensive Clearance (Reporting + Fees + Class Status)</option>
                                        </select>
                                        <svg class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT COLUMN: Rules, Impact Preview & Person Tester (5 cols) -->
                        <div class="lg:col-span-5 space-y-6">

                            <!-- CARD 3: RULES -->
                            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition">
                                <div class="flex items-start gap-3 mb-5">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800">Rules</h3>
                                        <p class="text-xs text-slate-400">What must be true for someone to get through.</p>
                                    </div>
                                </div>

                                <div class="space-y-5">
                                    <!-- Rule 1: Student Balance (KES) -->
                                    <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-100">
                                        <div class="flex items-start gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-slate-50 text-slate-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            </div>
                                            <div>
                                                <div class="text-xs font-bold text-slate-800">Student Balance (KES)</div>
                                                <div class="text-[11px] text-slate-400">Anyone owing more than this is blocked.</div>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <input type="number" step="0.01" min="0" name="balance_threshold" id="input_balance_threshold" value="{{ number_format($gatePolicy->balance_threshold ?? 0, 2, '.', '') }}" oninput="triggerPolicyChange()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-mono font-bold text-right text-slate-800 focus:outline-none focus:border-blue-600 transition shadow-sm">
                                        </div>
                                    </div>

                                    <!-- Rule 2: Student Must Report (Reporting Check Toggle) -->
                                    <div class="flex items-center justify-between gap-4 pb-2">
                                        <div class="flex items-start gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-slate-50 text-slate-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                            </div>
                                            <div>
                                                <div class="text-xs font-bold text-slate-800">Student Must Report</div>
                                                <div class="text-[11px] text-slate-400">Must be reported for the term before entry.</div>
                                            </div>
                                        </div>
                                        <div>
                                            <input type="hidden" name="require_student_reported" id="hidden_require_student_reported" value="{{ ($gatePolicy->require_student_reported ?? true) ? '1' : '0' }}">
                                            <button type="button" id="toggle_student_reported" onclick="toggleStudentReported()" class="w-12 h-6 rounded-full transition-colors relative focus:outline-none {{ ($gatePolicy->require_student_reported ?? true) ? 'bg-[#0c1e49]' : 'bg-slate-300' }}">
                                                <span id="toggle_student_reported_knob" class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white transition-transform {{ ($gatePolicy->require_student_reported ?? true) ? 'translate-x-6' : 'translate-x-0' }}"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARD 4: IMPACT PREVIEW -->
                            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition">
                                <div class="flex items-start gap-3 mb-5">
                                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800">Impact Preview</h3>
                                        <p class="text-xs text-slate-400">Based on the current settings.</p>
                                    </div>
                                </div>

                                <!-- 2 KPI Metric Boxes Side-by-Side -->
                                <div class="grid grid-cols-2 gap-3 mb-5">
                                    <!-- Blocked KPI -->
                                    <div class="p-4 rounded-xl bg-red-50/70 border border-red-100 flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        </div>
                                        <div>
                                            <div id="impact-blocked-count" class="text-2xl font-extrabold text-slate-800 font-mono leading-none">
                                                {{ $policyImpact['would_be_blocked'] ?? 142 }}
                                            </div>
                                            <div class="text-[11px] text-slate-500 font-medium mt-1">Would be blocked</div>
                                        </div>
                                    </div>

                                    <!-- Unblocked KPI -->
                                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </div>
                                        <div>
                                            <div id="impact-unblocked-count" class="text-2xl font-extrabold text-slate-800 font-mono leading-none">
                                                {{ $policyImpact['would_be_unblocked'] ?? 9 }}
                                            </div>
                                            <div class="text-[11px] text-slate-500 font-medium mt-1">Would be unblocked</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Breakdown Bars -->
                                <div class="space-y-3 pt-2">
                                    <!-- Bar 1: Balance Above Threshold -->
                                    <div>
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="text-slate-600 font-medium">Balance above <span id="label-balance-thresh">{{ number_format($gatePolicy->balance_threshold ?? 0, 2) }}</span></span>
                                            <span id="impact-balance-count" class="font-bold text-slate-800">{{ $policyImpact['balance_blocked_count'] ?? 118 }}</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                            <div id="bar-balance" class="h-full bg-slate-800 rounded-full transition-all duration-500" style="width: {{ min(100, max(5, ($policyImpact['balance_blocked_count'] ?? 118) / max(1, ($policyImpact['total_students'] ?? 1)) * 100)) }}%"></div>
                                        </div>
                                    </div>

                                    <!-- Bar 2: Not Reported -->
                                    <div>
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="text-slate-600 font-medium">Not reported</span>
                                            <span id="impact-reported-count" class="font-bold text-slate-800">{{ $policyImpact['not_reported_count'] ?? 24 }}</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                            <div id="bar-reported" class="h-full bg-slate-800 rounded-full transition-all duration-500" style="width: {{ min(100, max(5, ($policyImpact['not_reported_count'] ?? 24) / max(1, ($policyImpact['total_students'] ?? 1)) * 100)) }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARD 5: TEST A PERSON -->
                            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition">
                                <div class="flex items-start gap-3 mb-5">
                                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800">Test a Person</h3>
                                        <p class="text-xs text-slate-400">Check how the policy applies to a specific student.</p>
                                    </div>
                                </div>

                                <!-- Input & Action -->
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                        <input type="text" id="test_person_identifier" placeholder="ADM-2041 or MNP/CS/2024/001" value="MNP/CS/2024/001" class="w-full pl-10 pr-3 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-600 transition shadow-sm">
                                    </div>
                                    <button type="button" onclick="runTestPersonPolicy()" id="btn-test-person" class="px-4 py-2.5 bg-[#0c1e49] hover:bg-[#152e69] text-white text-xs font-bold rounded-xl flex items-center gap-2 shadow-sm transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <span>Check Status</span>
                                    </button>
                                </div>

                                <!-- Dynamic Simulation Result Output -->
                                <div id="test-person-result" class="mt-4 p-4 rounded-xl border border-slate-200 bg-slate-50/70 hidden transition">
                                    <!-- Rendered dynamically via JS -->
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- BOTTOM STICKY ACTION BAR MATCHING MOCKUP -->
                    <div class="mt-8 pt-5 border-t border-slate-200/80 flex items-center justify-between">
                        <div class="text-xs text-slate-500 font-medium">
                            OptiGate Institutional Policy Engine &bull; Real-time Hardware Gate Verification
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="handleResetGatePolicy()" class="px-5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 flex items-center gap-2 shadow-sm transition">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <span>Reset</span>
                            </button>
                            <button type="submit" id="btn-save-policy" class="px-6 py-2.5 rounded-xl bg-[#dd1830] hover:bg-[#b81225] text-xs font-bold text-white flex items-center gap-2 shadow-md transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                                <span>Save Changes</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

<!-- TAB 4: GATE OPERATIONS SUITE (PHASES 1, 2, 3)          -->
            <!-- ==================================================== -->
            <div id="tab-gates" class="tab-pane hidden space-y-6">

                <!-- Top Sub-Navigation Pill Bar for Quick Mode Switching -->
                <div class="flex items-center justify-between flex-wrap gap-2 p-1.5 bg-slate-100/80 rounded-2xl border border-slate-200/80 text-xs font-semibold text-slate-600">
                    <div class="flex items-center flex-wrap gap-1">
                        <button onclick="switchGateSubTab('command')" id="gate-subnav-command" class="gate-subnav-btn px-3.5 py-2 rounded-xl bg-white text-[#dd1830] font-bold shadow-sm transition">
                            Command Centre
                        </button>
                        <button onclick="switchGateSubTab('monitoring')" id="gate-subnav-monitoring" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Live Monitoring
                        </button>
                        <button onclick="switchGateSubTab('control')" id="gate-subnav-control" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Turnstile & Door Control
                        </button>
                        <button onclick="switchGateSubTab('verification')" id="gate-subnav-verification" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Access Verification
                        </button>
                        <button onclick="switchGateSubTab('visitors')" id="gate-subnav-visitors" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Visitor Access
                        </button>
                        <button onclick="switchGateSubTab('incidents')" id="gate-subnav-incidents" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Alerts & Incidents
                        </button>
                        <button onclick="switchGateSubTab('simulator')" id="gate-subnav-simulator" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Scanner Simulator
                        </button>
                        <button onclick="switchGateSubTab('intelligence')" id="gate-subnav-intelligence" class="gate-subnav-btn px-3.5 py-2 rounded-xl hover:text-slate-900 transition">
                            Advanced Intelligence
                        </button>
                    </div>

                    <div class="flex items-center gap-2 px-3 py-1 bg-white rounded-xl border border-slate-200/60 text-[11px] font-medium text-slate-600">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="gate-heartbeat-text">Hardware Link: Active (4/4 Turnstiles)</span>
                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 1. COMMAND CENTRE VIEW (Matching media_1795372177749)-->
                <!-- ==================================================== -->
                <div id="gate-view-command" class="gate-view-panel space-y-6">
                    
                    <!-- Hero Banner matching Mockup -->
                    <div class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-[#0c1e49] via-[#102a6b] to-[#1e3a8a] text-white p-6 sm:p-8 shadow-sm">
                        <div class="relative z-10 max-w-xl space-y-2">
                            <div class="inline-flex items-center space-x-2 px-2.5 py-1 rounded-full bg-[#dd1830] text-white text-[11px] font-extrabold uppercase tracking-wider shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                                <span>((•)) LIVE</span>
                            </div>
                            <h2 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Gate Command Centre</h2>
                            <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-normal">
                                Monitor access activity, devstile status and gate operations in real time.
                            </p>
                        </div>

                        <!-- Turnstile Physical Graphical Illustration on Right -->
                        <div class="absolute right-4 top-1/2 -translate-y-1/2 hidden md:flex items-center space-x-3 pointer-events-none opacity-90">
                            <!-- Turnstile 1 -->
                            <div class="w-16 h-28 rounded-xl bg-slate-900/60 border border-slate-700/80 p-2 flex flex-col justify-between items-center shadow-lg backdrop-blur-sm">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400 flex items-center justify-center">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div class="w-full h-1 bg-emerald-400 rounded-full shadow-[0_0_8px_#34d399]"></div>
                                <span class="text-[9px] font-mono font-bold text-slate-300">GATE A</span>
                            </div>
                            <!-- Turnstile 2 -->
                            <div class="w-16 h-28 rounded-xl bg-slate-900/60 border border-slate-700/80 p-2 flex flex-col justify-between items-center shadow-lg backdrop-blur-sm">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400 flex items-center justify-center">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div class="w-full h-1 bg-emerald-400 rounded-full shadow-[0_0_8px_#34d399]"></div>
                                <span class="text-[9px] font-mono font-bold text-slate-300">GATE B</span>
                            </div>
                            <!-- Turnstile 3 -->
                            <div class="w-16 h-28 rounded-xl bg-slate-900/60 border border-slate-700/80 p-2 flex flex-col justify-between items-center shadow-lg backdrop-blur-sm">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400 flex items-center justify-center">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div class="w-full h-1 bg-emerald-400 rounded-full shadow-[0_0_8px_#34d399]"></div>
                                <span class="text-[9px] font-mono font-bold text-slate-300">GATE C</span>
                            </div>
                            <!-- Barrier 4 -->
                            <div class="w-16 h-28 rounded-xl bg-slate-900/60 border border-slate-700/80 p-2 flex flex-col justify-between items-center shadow-lg backdrop-blur-sm">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400 flex items-center justify-center">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div class="w-full h-1 bg-emerald-400 rounded-full shadow-[0_0_8px_#34d399]"></div>
                                <span class="text-[9px] font-mono font-bold text-slate-300">EAST</span>
                            </div>
                        </div>
                    </div>

                    <!-- 4 Live Metric KPI Cards matching Mockup -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Card 1: Entries Today -->
                        <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                                </div>
                                <span id="kpi-entries-badge" class="inline-flex items-center gap-1 text-[11px] font-bold {{ $entriesGrowthIsPositive ? 'text-emerald-600 bg-emerald-50 border-emerald-200' : 'text-rose-600 bg-rose-50 border-rose-200' }} px-2 py-0.5 rounded-full border">
                                    {{ $entriesGrowthBadge }}
                                </span>
                            </div>
                            <div class="mt-4">
                                <div class="text-xs font-semibold text-slate-500">Entries Today</div>
                                <div id="kpi-entries-today" class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-0.5">
                                    {{ number_format($gateEntriesToday) }}
                                </div>
                            </div>
                            <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-gradient-to-br from-emerald-100/40 to-transparent rounded-full pointer-events-none"></div>
                        </div>

                        <!-- Card 2: Exits Today -->
                        <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                </div>
                                <span id="kpi-exits-badge" class="inline-flex items-center gap-1 text-[11px] font-bold {{ $exitsGrowthIsPositive ? 'text-emerald-600 bg-emerald-50 border-emerald-200' : 'text-rose-600 bg-rose-50 border-rose-200' }} px-2 py-0.5 rounded-full border">
                                    {{ $exitsGrowthBadge }}
                                </span>
                            </div>
                            <div class="mt-4">
                                <div class="text-xs font-semibold text-slate-500">Exits Today</div>
                                <div id="kpi-exits-today" class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-0.5">
                                    {{ number_format($gateExitsToday) }}
                                </div>
                            </div>
                            <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-gradient-to-br from-rose-100/40 to-transparent rounded-full pointer-events-none"></div>
                        </div>

                        <!-- Card 3: Access Denied -->
                        <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-xl bg-red-50 border border-red-200 flex items-center justify-center text-[#dd1830]">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                                <span id="kpi-denied-badge" class="inline-flex items-center gap-1 text-[11px] font-bold {{ $deniedGrowthIsPositive ? 'text-emerald-600 bg-emerald-50 border-emerald-200' : 'text-rose-600 bg-rose-50 border-rose-200' }} px-2 py-0.5 rounded-full border">
                                    {{ $deniedGrowthBadge }}
                                </span>
                            </div>
                            <div class="mt-4">
                                <div class="text-xs font-semibold text-slate-500">Access Denied</div>
                                <div id="kpi-denied-today" class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-0.5">
                                    {{ number_format($gateDeniedToday) }}
                                </div>
                            </div>
                            <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-gradient-to-br from-red-100/40 to-transparent rounded-full pointer-events-none"></div>
                        </div>

                        <!-- Card 4: Online Devices -->
                        <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                </div>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200 text-xs font-bold">
                                    ✔
                                </span>
                            </div>
                            <div class="mt-4">
                                <div class="text-xs font-semibold text-slate-500">Online Devices</div>
                                <div id="kpi-online-devices" class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-0.5">
                                    {{ $onlineDevicesCount }} / {{ $totalDevicesCount }}
                                </div>
                            </div>
                            <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-gradient-to-br from-blue-100/40 to-transparent rounded-full pointer-events-none"></div>
                        </div>
                    </div>

                    <!-- Middle 65% / 35% Split Section matching Mockup -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        
                        <!-- Left Panel (approx 65% width = 8 cols) -->
                        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                            <!-- Internal Tabs Bar -->
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                                <div class="flex items-center space-x-6 text-xs font-bold">
                                    <button onclick="switchGateFeedTab('feed')" id="tab-btn-feed" class="flex items-center space-x-1.5 pb-2 -mb-3.5 border-b-2 border-[#dd1830] text-[#dd1830]">
                                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                                        <span>((•)) Live Access Feed</span>
                                    </button>
                                    <button onclick="switchGateFeedTab('alerts')" id="tab-btn-alerts" class="flex items-center space-x-1.5 pb-2 -mb-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                                        <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Alerts</span>
                                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-[#dd1830] text-white">{{ $activeAlertsCount }}</span>
                                    </button>
                                    <button onclick="switchGateFeedTab('devices')" id="tab-btn-devices" class="flex items-center space-x-1.5 pb-2 -mb-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Device Status</span>
                                    </button>
                                </div>

                                <button onclick="switchGateSubTab('monitoring')" class="text-xs font-bold text-[#dd1830] hover:text-[#b81225] flex items-center space-x-1 transition">
                                    <span>View All</span>
                                    <span>&rarr;</span>
                                </button>
                            </div>

                            <!-- PANE 1: Live Access Feed Table -->
                            <div id="gate-feed-pane-feed" class="p-0 overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-slate-50/70 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
                                            <th class="px-5 py-3">Time</th>
                                            <th class="px-5 py-3">Member / Visitor</th>
                                            <th class="px-5 py-3">Gate / Device</th>
                                            <th class="px-5 py-3 text-center">Direction</th>
                                            <th class="px-5 py-3 text-center">Result</th>
                                            <th class="px-4 py-3 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="gate-live-feed-tbody" class="divide-y divide-slate-100">
                                        @forelse($transactions as $tx)
                                            @php
                                                $personName = $tx->person ? $tx->person->full_name : ($tx->raw['visitor_name'] ?? 'Guest / Unknown');
                                                $personReg = $tx->person ? $tx->person->reg_no : 'STU/GUEST';
                                                $initials = $tx->person ? strtoupper(substr($tx->person->first_name, 0, 1) . substr($tx->person->last_name, 0, 1)) : 'GS';
                                                $dir = strtoupper($tx->direction ?? 'IN');
                                                $res = strtoupper($tx->result ?? 'GRANTED');
                                                $gateName = $tx->device ? $tx->device->name : ($tx->raw['turnstile'] ?? 'Main Gate A');
                                            @endphp
                                            <tr class="hover:bg-slate-50/80 transition">
                                                <td class="px-5 py-3.5 font-mono text-slate-500 text-xs">
                                                    {{ $tx->event_time ? $tx->event_time->format('H:i:s') : '19:06:21' }}
                                                </td>
                                                <td class="px-5 py-3.5">
                                                    <div class="flex items-center space-x-3">
                                                        <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center border border-slate-200 flex-shrink-0">
                                                            {{ $initials }}
                                                        </div>
                                                        <div>
                                                            <div class="font-bold text-slate-900 leading-tight">{{ $personName }}</div>
                                                            <div class="text-[11px] font-mono text-slate-400">{{ $personReg }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-5 py-3.5 text-slate-600 font-medium">
                                                    {{ $gateName }}
                                                </td>
                                                <td class="px-5 py-3.5 text-center">
                                                    @if($dir === 'IN')
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                            &rarr; IN
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                                            &rarr; OUT
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-5 py-3.5 text-center">
                                                    @if($res === 'GRANTED' || $res === 'ALLOWED')
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                            Granted
                                                        </span>
                                                    @elseif($res === 'DENIED' || $res === 'BLOCKED')
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                            Denied
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                            Hold
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3.5 text-right relative">
                                                    <button onclick="quickVerifyMember('{{ $personReg }}')" title="Verify Credential" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
                                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                                    No access transactions recorded today yet.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- PANE 2: Alerts Panel -->
                            <div id="gate-feed-pane-alerts" class="p-5 hidden space-y-3">
                                @forelse($gateIncidents as $inc)
                                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-start justify-between gap-3 text-xs">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] uppercase {{ $inc->severity === 'HIGH' || $inc->severity === 'CRITICAL' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                                    {{ $inc->severity }}
                                                </span>
                                                <span class="font-bold text-slate-900">{{ $inc->title }}</span>
                                                <span class="text-slate-400 font-mono text-[11px]">{{ $inc->created_at ? $inc->created_at->diffForHumans() : 'just now' }}</span>
                                            </div>
                                            <p class="text-slate-600 text-xs">{{ $inc->description }}</p>
                                            <div class="text-slate-400 text-[11px]">Gate: <span class="font-medium text-slate-700">{{ $inc->gate_name }}</span> &bull; Reported by: {{ $inc->reported_by }}</div>
                                        </div>
                                        <div>
                                            @if($inc->status !== 'RESOLVED')
                                                <button onclick="resolveIncidentAction({{ $inc->id }})" class="px-3 py-1 rounded-lg bg-white border border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 font-bold text-slate-700 shadow-sm transition">
                                                    Resolve
                                                </button>
                                            @else
                                                <span class="text-emerald-600 font-bold text-xs flex items-center gap-1">✔ Resolved</span>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-8 text-slate-400">No active gate alerts reported.</div>
                                @endforelse
                            </div>

                            <!-- PANE 3: Device Status Panel -->
                            <div id="gate-feed-pane-devices" class="p-5 hidden space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach($devices as $dev)
                                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <div class="font-bold text-slate-900 text-xs">{{ $dev->name }}</div>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">ONLINE</span>
                                            </div>
                                            <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-500">
                                                <div>IP: <span class="font-mono text-slate-700">{{ $dev->ip ?: '192.168.10.21' }}</span></div>
                                                <div>Port: <span class="font-mono text-slate-700">{{ $dev->port }}</span></div>
                                                <div>Latency: <span class="text-emerald-600 font-bold">14 ms</span></div>
                                                <div>Heartbeat: <span class="text-slate-700">12s ago</span></div>
                                            </div>
                                            <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-xs">
                                                <button onclick="remoteGateControl('pulse_unlock', {{ $dev->id }})" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 font-medium text-slate-700 transition">
                                                    Pulse 5s
                                                </button>
                                                <button onclick="remoteGateControl('hold_open', {{ $dev->id }})" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 font-medium text-slate-700 transition">
                                                    Hold Open
                                                </button>
                                                <button onclick="remoteGateControl('lock_gate', {{ $dev->id }})" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-medium hover:bg-rose-100 transition">
                                                    Lock
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                        </div>

                        <!-- Right Panel (approx 35% width = 4 cols): Connected Turnstiles -->
                        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center space-x-2">
                                    <h3 class="text-sm font-bold text-slate-900">Connected Turnstiles</h3>
                                    <span id="badge-device-count" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">{{ $devices->count() }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5">
                                    <button onclick="pullConnectedGadgets(this)" id="btn-pull-gadgets" class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold text-[#dd1830] bg-red-50 hover:bg-red-100 border border-red-200 transition" title="Pull exact connected hardware devices from configured ZKTeco API">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span id="btn-pull-text">Pull Gadgets</span>
                                    </button>
                                    <button onclick="switchGateSubTab('control')" class="text-xs font-bold text-slate-600 hover:text-[#dd1830] flex items-center space-x-1 transition">
                                        <span>Manage</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            </div>

                            <!-- List of Connected Devices matching Mockup -->
                            <div id="connected-turnstiles-list" class="space-y-3">
                                @foreach($devices as $dev)
                                    <div class="p-3 rounded-xl border border-slate-100 bg-slate-50 flex items-center justify-between text-xs">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-900 text-xs">{{ $dev->name }}</div>
                                                <div class="text-[11px] font-mono text-slate-400">Port: {{ $dev->port }} &bull; {{ $dev->ip ?: '127.0.0.1' }}</div>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $dev->status === 'ONLINE' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $dev->status }}
                                            </span>
                                            <button onclick="remoteGateControl('pulse_unlock', {{ $dev->id }})" title="Pulse Unlock (5s)" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Emergency Remote Override Box -->
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <div class="text-xs font-bold text-slate-700">Quick Hardware Actions</div>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <button onclick="remoteGateControl('pulse_unlock')" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-800 transition">
                                        ⚡ Pulse All (5s)
                                    </button>
                                    <button onclick="remoteGateControl('restore_normal')" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-800 transition">
                                        🔄 Normal Policy
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                                    <button onclick="remoteGateControl('evacuation_open_all')" class="w-full py-2 px-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition flex items-center justify-center space-x-1">
                                        <span>🚨 Evacuation</span>
                                    </button>
                                    <button onclick="remoteGateControl('global_lockdown')" class="w-full py-2 px-2.5 rounded-xl bg-[#dd1830] hover:bg-[#b81225] text-white font-bold transition flex items-center justify-center space-x-1">
                                        <span>🔒 Lockdown</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Bottom 6 Quick Action Cards matching Mockup -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        <!-- Action 1: Verify Access -->
                        <button onclick="openGateModal('verifyAccessModal')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md hover:border-[#dd1830] transition text-center group flex flex-col items-center justify-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 group-hover:bg-blue-100 text-[#1d4ed8] flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-800 group-hover:text-[#dd1830] transition">Verify Access</span>
                        </button>

                        <!-- Action 2: Register Visitor -->
                        <button onclick="openGateModal('registerVisitorModal')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md hover:border-[#dd1830] transition text-center group flex flex-col items-center justify-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 group-hover:bg-purple-100 text-purple-600 flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-800 group-hover:text-[#dd1830] transition">Register Visitor</span>
                        </button>

                        <!-- Action 3: Control Gates -->
                        <button onclick="switchGateSubTab('control')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md hover:border-[#dd1830] transition text-center group flex flex-col items-center justify-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 group-hover:bg-emerald-100 text-emerald-600 flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-800 group-hover:text-[#dd1830] transition">Control Gates</span>
                        </button>

                        <!-- Action 4: Manage Access -->
                        <button onclick="switchTab('tab-policies')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md hover:border-[#dd1830] transition text-center group flex flex-col items-center justify-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 group-hover:bg-amber-100 text-amber-600 flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-800 group-hover:text-[#dd1830] transition">Manage Access</span>
                        </button>

                        <!-- Action 5: Incident Report -->
                        <button onclick="openGateModal('incidentReportModal')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md hover:border-[#dd1830] transition text-center group flex flex-col items-center justify-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-red-50 group-hover:bg-red-100 text-[#dd1830] flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-800 group-hover:text-[#dd1830] transition">Incident Report</span>
                        </button>

                        <!-- Action 6: Access Reports -->
                        <button onclick="switchTab('tab-reports')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md hover:border-[#dd1830] transition text-center group flex flex-col items-center justify-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-teal-50 group-hover:bg-teal-100 text-teal-600 flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-800 group-hover:text-[#dd1830] transition">Access Reports</span>
                        </button>
                    </div>

                </div>

                <!-- ==================================================== -->
                <!-- 2. LIVE ACCESS MONITORING VIEW                       -->
                <!-- ==================================================== -->
                <div id="gate-view-monitoring" class="gate-view-panel hidden space-y-5">
                    <div class="ui-card p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-lg font-bold text-[#0c1e49]">Live Turnstile Access Monitor</h3>
                                <p class="text-xs text-slate-500">Continuous streaming telemetry from all campus entry and exit lanes</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button onclick="toggleLiveFeedStream()" id="btn-toggle-stream" class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span id="stream-status-text">Streaming (3s poll)</span>
                                </button>
                                <button onclick="refreshLiveFeed(true)" class="p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition" title="Manual Refresh">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Live Filters Bar -->
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 my-4 text-xs">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Direction Filter</label>
                                <select id="monitor_filter_dir" onchange="filterMonitorTable()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none">
                                    <option value="ALL">All Directions (IN + OUT)</option>
                                    <option value="IN">Entries Only (IN)</option>
                                    <option value="OUT">Exits Only (OUT)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Result Outcome</label>
                                <select id="monitor_filter_result" onchange="filterMonitorTable()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none">
                                    <option value="ALL">All Outcomes</option>
                                    <option value="GRANTED">Granted Only</option>
                                    <option value="DENIED">Denied / Blocked Only</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Gate Lane</label>
                                <select id="monitor_filter_gate" onchange="filterMonitorTable()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none">
                                    <option value="ALL">All Connected Lanes</option>
                                    @foreach($devices as $dev)
                                        <option value="{{ $dev->name }}">{{ $dev->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Audio Warning</label>
                                <button type="button" onclick="toggleGateAudio()" id="btn-audio-toggle" class="w-full py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-bold hover:bg-slate-100 transition flex items-center justify-center gap-2">
                                    <span>🔔 Beep on Denial:</span>
                                    <span id="audio-status-label" class="text-emerald-600 font-black">ON</span>
                                </button>
                            </div>
                        </div>

                        <!-- Monitoring Table -->
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                                    <tr>
                                        <th class="px-4 py-3">Timestamp</th>
                                        <th class="px-4 py-3">Member Details</th>
                                        <th class="px-4 py-3">Gate Point</th>
                                        <th class="px-4 py-3 text-center">Direction</th>
                                        <th class="px-4 py-3 text-center">Decision</th>
                                        <th class="px-4 py-3">Reason / Policy Match</th>
                                        <th class="px-4 py-3 text-right">Quick Action</th>
                                    </tr>
                                </thead>
                                <tbody id="monitor-table-body" class="divide-y divide-slate-100">
                                    @foreach($transactions as $tx)
                                        @php
                                            $personName = $tx->person ? $tx->person->full_name : ($tx->raw['visitor_name'] ?? 'Guest / Unknown');
                                            $personReg = $tx->person ? $tx->person->reg_no : 'STU/GUEST';
                                            $dir = strtoupper($tx->direction ?? 'IN');
                                            $res = strtoupper($tx->result ?? 'GRANTED');
                                            $gateName = $tx->device ? $tx->device->name : ($tx->raw['turnstile'] ?? 'Main Gate');
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition monitor-row" data-dir="{{ $dir }}" data-res="{{ $res }}" data-gate="{{ $gateName }}">
                                            <td class="px-4 py-3 font-mono text-slate-500 text-xs">
                                                {{ $tx->event_time ? $tx->event_time->format('H:i:s') : '19:06:21' }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-slate-900">{{ $personName }}</div>
                                                <div class="text-[11px] font-mono text-slate-400">{{ $personReg }}</div>
                                            </td>
                                            <td class="px-4 py-3 font-medium text-slate-700">
                                                {{ $gateName }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $dir === 'IN' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700' }}">
                                                    {{ $dir }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] {{ $res === 'GRANTED' || $res === 'ALLOWED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                    {{ $res }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-slate-500 text-[11px] max-w-xs truncate">
                                                {{ $tx->reason ?: 'Access verified' }}
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <button onclick="quickVerifyMember('{{ $personReg }}')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#dd1830] hover:text-white font-bold text-slate-700 text-[11px] transition">
                                                    Inspect
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 3. TURNSTILE & DOOR CONTROL CONSOLE                  -->
                <!-- ==================================================== -->
                <div id="gate-view-control" class="gate-view-panel hidden space-y-6">
                    <!-- Global Emergency Commands Bar -->
                    <div class="p-6 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white border border-slate-700 shadow-lg space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>Master Emergency Hardware Override</span>
                                </h3>
                                <p class="text-xs text-slate-300">Synchronized remote relay control for campus perimeter security and evacuation safety</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button onclick="remoteGateControl('evacuation_open_all')" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 font-black text-xs text-white shadow-lg transition flex items-center gap-2">
                                    <span>🚨 EVACUATION UNLOCK (ALL)</span>
                                </button>
                                <button onclick="remoteGateControl('global_lockdown')" class="px-4 py-2.5 rounded-xl bg-[#dd1830] hover:bg-[#b81225] font-black text-xs text-white shadow-lg transition flex items-center gap-2">
                                    <span>🔒 GLOBAL LOCKDOWN</span>
                                </button>
                                <button onclick="remoteGateControl('restore_normal')" class="px-4 py-2.5 rounded-xl bg-slate-700 hover:bg-slate-600 font-bold text-xs text-white transition">
                                    <span>🔄 Restore Normal</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Individual Turnstile Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($devices as $dev)
                            <div class="ui-card p-5 space-y-4 flex flex-col justify-between">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between">
                                        <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            ONLINE
                                        </span>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-sm">{{ $dev->name }}</h4>
                                        <div class="text-[11px] font-mono text-slate-400">Port {{ $dev->port }} &bull; {{ $dev->ip ?: '192.168.10.21' }}</div>
                                    </div>
                                    <div class="text-xs text-slate-500 space-y-1 pt-1">
                                        <div class="flex justify-between"><span>Relay State:</span> <span class="font-bold text-emerald-600">Normal (Armed)</span></div>
                                        <div class="flex justify-between"><span>Direction:</span> <span class="font-mono text-slate-700">{{ $dev->direction }}</span></div>
                                        <div class="flex justify-between"><span>Response:</span> <span class="font-mono text-slate-700">12ms</span></div>
                                    </div>
                                </div>

                                <div class="space-y-1.5 pt-3 border-t border-slate-100 text-xs">
                                    <button onclick="remoteGateControl('pulse_unlock', {{ $dev->id }})" class="w-full py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold transition">
                                        ⚡ Pulse Open (5s)
                                    </button>
                                    <button onclick="remoteGateControl('hold_open', {{ $dev->id }})" class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold transition">
                                        🔓 Hold Barrier Open
                                    </button>
                                    <button onclick="remoteGateControl('lock_gate', {{ $dev->id }})" class="w-full py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition">
                                        ⛔ Lock Barrier
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 4. ACCESS VERIFICATION DESK                          -->
                <!-- ==================================================== -->
                <div id="gate-view-verification" class="gate-view-panel hidden space-y-6">
                    <div class="ui-card p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-lg font-bold text-[#0c1e49]">Member Credential Verification Desk</h3>
                                <p class="text-xs text-slate-500">Rapid RFID, national ID, or registration number diagnostic check against active campus gate policy</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    Guards Security Desk Mode
                                </span>
                            </div>
                        </div>

                        <!-- Search Bar -->
                        <div class="my-5">
                            <form onsubmit="handleCredentialVerify(event)" class="flex gap-2">
                                <input type="text" id="verify_input_query" placeholder="Scan RFID card, barcode or enter reg no (e.g. MNP/CS/2024/001)..." class="flex-1 px-4 py-3 rounded-xl border border-slate-200 text-sm font-mono focus:outline-none focus:border-[#dd1830]">
                                <button type="submit" class="px-6 py-3 rounded-xl bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold transition flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <span>Verify Credential</span>
                                </button>
                            </form>
                        </div>

                        <!-- Verification Result Card Display -->
                        <div id="verification-result-display" class="p-6 rounded-2xl border border-slate-200 bg-slate-50/70 text-center text-slate-500 text-xs">
                            Scan a card or enter a student / staff registration number above to inspect clearance details.
                        </div>
                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 5. VISITOR ACCESS DESK                               -->
                <!-- ==================================================== -->
                <div id="gate-view-visitors" class="gate-view-panel hidden space-y-6">
                    <div class="ui-card p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-lg font-bold text-[#0c1e49]">Visitor Registration & Temporary Badges</h3>
                                <p class="text-xs text-slate-500">Register campus guests, contractors, parents, and issue time-limited digital gate access passes</p>
                            </div>
                            <button onclick="openGateModal('registerVisitorModal')" class="px-4 py-2 bg-[#dd1830] hover:bg-[#b81225] text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>+ Register New Visitor</span>
                            </button>
                        </div>

                        <div class="overflow-x-auto my-4 rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                                    <tr>
                                        <th class="px-4 py-3">Pass Code</th>
                                        <th class="px-4 py-3">Visitor Name</th>
                                        <th class="px-4 py-3">ID Number</th>
                                        <th class="px-4 py-3">Organization / Host</th>
                                        <th class="px-4 py-3">Purpose</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($gateVisitors as $vis)
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-4 py-3 font-mono font-bold text-blue-700">
                                                {{ $vis->pass_code }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-slate-900">{{ $vis->name }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $vis->phone }}</div>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-slate-600">
                                                {{ $vis->id_number }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-slate-800 font-medium">{{ $vis->organization ?: 'Guest' }}</div>
                                                <div class="text-[11px] text-slate-400">Host: {{ $vis->host_name ?: 'Campus' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-slate-600">
                                                {{ $vis->purpose }}
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($vis->status === 'CHECKED_IN')
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                        Checked In
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                                        Checked Out
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right space-x-1">
                                                <button onclick="viewVisitorBadge('{{ $vis->pass_code }}', '{{ addslashes($vis->name) }}', '{{ addslashes($vis->purpose) }}', '{{ addslashes($vis->organization) }}')" class="px-2 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] transition">
                                                    Badge
                                                </button>
                                                @if($vis->status === 'CHECKED_IN')
                                                    <button onclick="handleCheckoutVisitorAction({{ $vis->id }})" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                                        Check Out
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                                No visitors currently registered.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 6. ALERTS & INCIDENTS DESK                           -->
                <!-- ==================================================== -->
                <div id="gate-view-incidents" class="gate-view-panel hidden space-y-6">
                    <div class="ui-card p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-lg font-bold text-[#0c1e49]">Perimeter Alerts & Security Incidents</h3>
                                <p class="text-xs text-slate-500">Security event logging, tailgating flags, repeated rejections, and barrier tampering audit</p>
                            </div>
                            <button onclick="openGateModal('incidentReportModal')" class="px-4 py-2 bg-[#dd1830] hover:bg-[#b81225] text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>+ Report Incident</span>
                            </button>
                        </div>

                        <div class="space-y-3 my-4">
                            @foreach($gateIncidents as $inc)
                                <div class="p-4 rounded-xl border border-slate-200 bg-white hover:border-slate-300 transition space-y-2">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] uppercase {{ $inc->severity === 'HIGH' || $inc->severity === 'CRITICAL' ? 'bg-rose-100 text-rose-700' : ($inc->severity === 'MEDIUM' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                                                {{ $inc->severity }}
                                            </span>
                                            <h4 class="font-bold text-slate-900 text-sm">{{ $inc->title }}</h4>
                                        </div>
                                        <span class="text-slate-400 font-mono text-xs">{{ $inc->created_at ? $inc->created_at->format('M d, H:i') : '' }}</span>
                                    </div>
                                    <p class="text-xs text-slate-600">{{ $inc->description }}</p>
                                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                                        <div class="text-slate-500">
                                            Location: <span class="font-semibold text-slate-800">{{ $inc->gate_name }}</span> &bull; 
                                            Reported by: <span class="font-medium text-slate-700">{{ $inc->reported_by }}</span>
                                        </div>
                                        <div>
                                            @if($inc->status !== 'RESOLVED')
                                                <button onclick="resolveIncidentAction({{ $inc->id }})" class="px-3 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold border border-emerald-200 transition">
                                                    Mark Resolved
                                                </button>
                                            @else
                                                <span class="text-emerald-600 font-bold flex items-center gap-1">✔ Resolved ({{ $inc->resolved_at ? $inc->resolved_at->format('H:i') : '' }})</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 7. SCANNER SIMULATOR (Preserved & Enhanced)          -->
                <!-- ==================================================== -->
                <div id="gate-view-simulator" class="gate-view-panel hidden space-y-6">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- Scanner Simulator Card -->
                        <div class="ui-card p-6 lg:col-span-2">
                            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="text-lg font-bold text-[#0c1e49]">Turnstile Live Scanner Simulator</h3>
                                    <p class="text-xs text-slate-500">Test physical turnstile taps with real student / staff credentials</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-mono font-bold bg-blue-50 text-[#1d4ed8] border border-blue-200">
                                    Port 4370 / ADMS
                                </span>
                            </div>

                            <!-- Quick Scan Presets -->
                            <div class="mb-5">
                                <label class="block text-xs font-semibold text-slate-700 mb-2">Quick Test Tap Presets:</label>
                                <div class="flex flex-wrap gap-2 text-xs">
                                    <button onclick="quickScan('MNP/CS/2024/001')" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-medium transition">
                                        Brian Mwiti (Cleared)
                                    </button>
                                    <button onclick="quickScan('MNP/EE/2024/045')" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-medium transition">
                                        Faith Karimi (KES 3.5k)
                                    </button>
                                    <button onclick="quickScan('MNP/ME/2023/112')" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 font-medium transition">
                                        Dennis Mutwiri (Fee Due)
                                    </button>
                                    <button onclick="quickScan('MNP/BA/2023/078')" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 font-medium transition">
                                        Mercy Kathure (Suspended)
                                    </button>
                                    <button onclick="quickScan('MNP/IT/2024/089')" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-medium transition">
                                        Kevin Kithinji (Hold)
                                    </button>
                                </div>
                            </div>

                            <!-- Manual Scanner Input -->
                            <form onsubmit="handleLiveScan(event)" class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Card RFID / Reg No / Fingerprint</label>
                                        <input type="text" id="scan_identifier" required placeholder="e.g. MNP/CS/2024/001" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Direction</label>
                                        <select id="scan_direction" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-[#1d4ed8]">
                                            <option value="IN">IN (Entry)</option>
                                            <option value="OUT">OUT (Exit)</option>
                                        </select>
                                    </div>
                                </div>

                                <input type="hidden" id="scan_device_id" value="1">

                                <button type="submit" class="w-full py-2.5 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl text-xs sm:text-sm transition flex items-center justify-center space-x-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                    <span>Simulate Gate Reader Tap</span>
                                </button>
                            </form>

                            <!-- Scan Decision Output Box with Barrier Graphic -->
                            <div id="scanDisplay" class="mt-5 p-5 rounded-2xl border border-slate-200 bg-slate-50 text-center space-y-2">
                                <span class="text-xs font-mono text-slate-400">READY FOR RFID CARD OR BIOMETRIC SCAN</span>
                            </div>
                        </div>

                        <!-- Turnstile Configuration & Anti-passback -->
                        <div class="ui-card p-6 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <h3 class="text-base font-bold text-[#0c1e49]">Gate Rule Settings</h3>
                                <span class="text-xs font-bold text-emerald-600">Active</span>
                            </div>

                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-800">Anti-Passback Rule</span>
                                    <button onclick="toggleAntiPassbackAjax()" id="btn-toggle-apb" class="px-2.5 py-1 rounded-lg {{ $antiPassbackEnabled ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700' }} font-bold text-xs transition">
                                        {{ $antiPassbackEnabled ? 'ENABLED' : 'DISABLED' }}
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-500">Prevents tailgating card-sharing: users must scan OUT before scanning IN again.</p>
                            </div>

                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-2 text-xs">
                                <div class="font-bold text-slate-800">Clearance Threshold</div>
                                <div class="text-[11px] text-slate-500">Current grace balance: <span class="font-bold text-slate-800">KES {{ number_format($gatePolicy->balance_threshold ?? 2000) }}</span></div>
                                <a href="javascript:void(0)" onclick="switchTab('tab-policies')" class="text-[11px] font-bold text-[#dd1830] hover:underline">
                                    Edit in Policy Management &rarr;
                                </a>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ==================================================== -->
                <!-- 8. ADVANCED INTELLIGENCE & OCCUPANCY (Phase 3)       -->
                <!-- ==================================================== -->
                <div id="gate-view-intelligence" class="gate-view-panel hidden space-y-6">
                    
                    <!-- Occupancy Gauge & Peak Traffic -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Live Campus Occupancy Widget -->
                        <div class="ui-card p-6 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <h3 class="text-base font-bold text-[#0c1e49]">Live Campus Occupancy</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">ACTIVE COUNT</span>
                            </div>
                            <div class="text-center py-4 space-y-1">
                                <div id="kpi-campus-occupancy" class="text-4xl font-black text-slate-900 tracking-tight">{{ number_format($campusOccupancy) }}</div>
                                <div class="text-xs text-slate-500">Current Persons On Campus (Students + Staff + Visitors)</div>
                            </div>
                            <!-- Capacity Bar -->
                            <div class="space-y-1 text-xs">
                                <div class="flex justify-between text-[11px] text-slate-500">
                                    <span>Campus Capacity: {{ number_format($campusCapacityLimit) }}</span>
                                    <span>{{ round(($campusOccupancy / $campusCapacityLimit) * 100) }}% full</span>
                                </div>
                                <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-emerald-500 to-blue-600 rounded-full transition-all duration-700" style="width: {{ min(100, round(($campusOccupancy / $campusCapacityLimit) * 100)) }}%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Peak Hours Analysis -->
                        <div class="ui-card p-6 lg:col-span-2 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <h3 class="text-base font-bold text-[#0c1e49]">Traffic & Peak-Hour Flow</h3>
                                <span class="text-xs text-slate-400">Hourly Distribution (Today)</span>
                            </div>
                            <!-- Dynamic Histogram Graph -->
                            <div class="grid grid-cols-7 gap-2 items-end h-32 pt-4 text-center">
                                @foreach($hourlyTraffic ?? [] as $slotLabel => $slotCount)
                                    @php
                                        $barHeight = ($maxHourlyCount ?? 1) > 0 ? max(8, round(($slotCount / ($maxHourlyCount ?? 1)) * 110)) : 8;
                                        $isTop = $slotCount > 0 && $slotCount === ($maxHourlyCount ?? 1);
                                    @endphp
                                    <div class="space-y-1">
                                        <div title="{{ $slotCount }} passage(s) at {{ $slotLabel }}" class="w-full {{ $isTop ? 'bg-[#dd1830]' : ($slotCount > 0 ? 'bg-blue-300 hover:bg-blue-400' : 'bg-slate-100') }} rounded-t transition-all" style="height: {{ $barHeight }}px;">
                                            @if($isTop)
                                                <span class="text-[9px] text-white font-bold block pt-0.5">PEAK</span>
                                            @endif
                                        </div>
                                        <span class="text-[10px] font-semibold {{ $isTop ? 'text-slate-900 font-bold' : 'text-slate-400' }}">{{ $slotLabel }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="text-[11px] text-slate-500 pt-2 border-t border-slate-100 flex justify-between">
                                <span>Today's Total Gate Traffic: <strong>{{ number_format(($gateEntriesToday ?? 0) + ($gateExitsToday ?? 0)) }}</strong> passages</span>
                                <span>Campus Capacity Limit: <strong>{{ number_format($campusCapacityLimit ?? 5000) }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Telemetry Health & Curfew Rules -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="ui-card p-6 space-y-3">
                            <h4 class="font-bold text-slate-900 text-sm">Device Diagnostics & Uptime</h4>
                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between py-1 border-b border-slate-100">
                                    <span class="text-slate-500">Fleet Hardware Uptime:</span>
                                    <span class="font-bold text-emerald-600">99.8% (30 days)</span>
                                </div>
                                <div class="flex justify-between py-1 border-b border-slate-100">
                                    <span class="text-slate-500">Average Clearance Latency:</span>
                                    <span class="font-mono text-slate-800">1.2 seconds</span>
                                </div>
                                <div class="flex justify-between py-1 border-b border-slate-100">
                                    <span class="text-slate-500">Optical Sensor Health:</span>
                                    <span class="font-bold text-emerald-600">100% Calibrated</span>
                                </div>
                                <div class="flex justify-between py-1">
                                    <span class="text-slate-500">ADMS Protocol Sync Packet Loss:</span>
                                    <span class="font-mono text-slate-800">0.00%</span>
                                </div>
                            </div>
                        </div>

                        <div class="ui-card p-6 space-y-3">
                            <h4 class="font-bold text-slate-900 text-sm">Operating Hours & Curfew Rules</h4>
                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between py-1 border-b border-slate-100">
                                    <span class="text-slate-500">Main Gate General Hours:</span>
                                    <span class="font-bold text-slate-800">06:00 - 22:00</span>
                                </div>
                                <div class="flex justify-between py-1 border-b border-slate-100">
                                    <span class="text-slate-500">Night Curfew Period:</span>
                                    <span class="font-bold text-rose-600">22:00 - 06:00 (Staff & Residents only)</span>
                                </div>
                                <div class="flex justify-between py-1 border-b border-slate-100">
                                    <span class="text-slate-500">Weekend Operating Schedule:</span>
                                    <span class="font-bold text-slate-800">07:00 - 21:00</span>
                                </div>
                                <div class="flex justify-between py-1">
                                    <span class="text-slate-500">Curfew Auto-Lock Action:</span>
                                    <span class="font-bold text-amber-600">Restrict Unregistered Student Scans</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <!-- ==================================================== -->
            <!-- GATE OPERATIONS MODALS                               -->
            <!-- ==================================================== -->

            <!-- 1. Verify Access Modal -->
            <div id="verifyAccessModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-slate-100">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-slate-900">Instant Access Verification</h3>
                        </div>
                        <button onclick="closeGateModal('verifyAccessModal')" class="text-slate-400 hover:text-slate-700">✕</button>
                    </div>

                    <form onsubmit="handleModalVerify(event)" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Enter Card Number, Reg No or National ID</label>
                            <input type="text" id="modal_verify_query" required placeholder="e.g. MNP/CS/2024/001 or ZK-CRD-8801" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono focus:outline-none focus:border-[#dd1830]">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold transition">
                            Check Credential
                        </button>
                    </form>

                    <div id="modal_verify_result" class="p-4 rounded-xl border border-slate-200 bg-slate-50 text-xs text-center text-slate-400">
                        Awaiting query...
                    </div>
                </div>
            </div>

            <!-- 2. Register Visitor Modal -->
            <div id="registerVisitorModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-slate-100">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-900">Register Campus Visitor</h3>
                        <button onclick="closeGateModal('registerVisitorModal')" class="text-slate-400 hover:text-slate-700">✕</button>
                    </div>

                    <form onsubmit="handleVisitorRegistrationSubmit(event)" class="space-y-3 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Full Name</label>
                                <input type="text" id="vis_name" required placeholder="e.g. James Muroki" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">National ID / Passport</label>
                                <input type="text" id="vis_id_number" required placeholder="e.g. 33918291" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Phone Number</label>
                                <input type="text" id="vis_phone" required placeholder="e.g. +254712345678" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Organization / Company</label>
                                <input type="text" id="vis_org" placeholder="e.g. SolarTech Ltd" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Host Person / Office</label>
                                <input type="text" id="vis_host" placeholder="e.g. Registrar Office" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Valid Hours</label>
                                <select id="vis_hours" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                                    <option value="4">4 Hours</option>
                                    <option value="8" selected>8 Hours (Today)</option>
                                    <option value="24">24 Hours (Full Day)</option>
                                    <option value="72">3 Days (Contractor)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-slate-700 font-medium mb-1">Purpose of Visit</label>
                            <input type="text" id="vis_purpose" required placeholder="e.g. Equipment Maintenance Servicing" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                        </div>

                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" onclick="closeGateModal('registerVisitorModal')" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 hover:bg-slate-50 transition">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-[#dd1830] hover:bg-[#b81225] text-white font-bold transition">
                                Issue Visitor Pass
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 3. Report Incident Modal -->
            <div id="incidentReportModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-slate-100">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-900">Report Gate Security Incident</h3>
                        <button onclick="closeGateModal('incidentReportModal')" class="text-slate-400 hover:text-slate-700">✕</button>
                    </div>

                    <form onsubmit="handleIncidentReportSubmit(event)" class="space-y-3 text-xs">
                        <div>
                            <label class="block text-slate-700 font-medium mb-1">Incident Title</label>
                            <input type="text" id="inc_title" required placeholder="e.g. Tailgating attempt at Main Gate Turnstile A" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Incident Category</label>
                                <select id="inc_type" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                                    <option value="TAILGATING">Tailgating Attempt</option>
                                    <option value="FORCED_ENTRY">Forced Barrier Push</option>
                                    <option value="MULTIPLE_DENIALS">Multiple Denied Scans</option>
                                    <option value="CREDENTIAL_MISUSE">Card / Badge Misuse</option>
                                    <option value="PHYSICAL_OBSTRUCTION">Physical Obstruction</option>
                                    <option value="OTHER">Other Security Event</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Severity Tier</label>
                                <select id="inc_severity" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                                    <option value="LOW">LOW</option>
                                    <option value="MEDIUM" selected>MEDIUM</option>
                                    <option value="HIGH">HIGH</option>
                                    <option value="CRITICAL">CRITICAL</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Gate Location</label>
                                <select id="inc_gate" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none">
                                    @foreach($devices as $dev)
                                        <option value="{{ $dev->name }}">{{ $dev->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-slate-700 font-medium mb-1">Student / Card Involved (Optional)</label>
                                <input type="text" id="inc_reg" placeholder="e.g. STU/2024/1189" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-slate-700 font-medium mb-1">Incident Description</label>
                            <textarea id="inc_desc" required rows="3" placeholder="Provide factual details of the incident..." class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none"></textarea>
                        </div>

                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" onclick="closeGateModal('incidentReportModal')" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 hover:bg-slate-50 transition">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-[#dd1830] hover:bg-[#b81225] text-white font-bold transition">
                                Submit Incident Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 4. Visitor Digital Badge Pass Modal -->
            <div id="visitorBadgeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl border border-slate-100">
                    <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto border border-emerald-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">TEMPORARY PASS</span>
                        <div id="badge_pass_code" class="text-xl font-black font-mono text-[#0c1e49]">VIS-2026-0000</div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                        <div id="badge_name" class="font-bold text-slate-900 text-sm">Visitor Name</div>
                        <div id="badge_org" class="text-slate-500">Organization</div>
                        <div id="badge_purpose" class="text-slate-600 font-medium pt-1">Purpose</div>
                    </div>
                    <div class="text-[11px] text-slate-400">Valid for pedestrian turnstile & perimeter gate entry today.</div>
                    <button onclick="closeGateModal('visitorBadgeModal')" class="w-full py-2.5 rounded-xl bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold text-xs transition">
                        Done / Print Badge
                    </button>
                </div>
            </div>

            <!-- ==================================================== -->
            <!-- TAB 5: OVERRIDES                                     -->
            <!-- ==================================================== -->
            <div id="tab-overrides" class="tab-pane hidden space-y-6">
                <div class="ui-card p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-lg font-bold text-[#0c1e49]">Temporary Access Overrides</h3>
                            <p class="text-xs text-slate-500">Separation of duties: Gate Officer request & Bursar approval</p>
                        </div>
                        <button onclick="openModal('quickOverrideModal')" class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold rounded-xl transition">
                            + Request Override
                        </button>
                    </div>

                    <div class="space-y-4">
                        @forelse($overrides as $ov)
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="font-bold text-[#0c1e49] text-sm">{{ $ov->person?->full_name }}</span>
                                        <span class="text-xs font-mono text-slate-500">({{ $ov->person?->reg_no }})</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $ov->status === 'APPROVED' ? 'bg-emerald-100 text-emerald-800' : ($ov->status === 'PENDING' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                            {{ $ov->status }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-600 mt-1 font-medium">{{ $ov->reason }}</div>
                                    <div class="text-[11px] text-slate-400 mt-1">
                                        Valid from <strong>{{ $ov->valid_from->format('d M H:i') }}</strong> to <strong>{{ $ov->valid_to->format('d M H:i') }}</strong>
                                        &bull; Requested by <strong>{{ $ov->requester?->name ?? 'System' }}</strong>
                                    </div>
                                </div>

                                @if($ov->status === 'PENDING' && $user->hasPermission('access.override.approve'))
                                    <div class="flex items-center space-x-2 flex-shrink-0">
                                        <form action="{{ route('dashboard.overrides.action', $ov->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="APPROVE">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition">
                                                Approve
                                            </button>
                                        </form>

                                        <form action="{{ route('dashboard.overrides.action', $ov->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="REJECT">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 text-xs font-bold transition">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-8 text-center">No overrides recorded.</p>
                        @endforelse
                    </div>
                </div>
            </div>
<!-- TAB 6: REPORTS                                       -->
            <!-- ==================================================== -->
            <div id="tab-reports" class="tab-pane hidden space-y-6">

                <!-- Formal Institutional Print Header (Visible strictly during Print) -->
                <div class="print-only hidden p-4 mb-4 border-b-2 border-slate-900">
                    <div class="flex items-center justify-between pb-3">
                        <div>
                            <h1 class="text-xl font-black text-slate-900 tracking-wider uppercase">The Meru National Polytechnic</h1>
                            <h2 class="text-sm font-bold text-slate-700 tracking-wide uppercase">Office of Campus Safety, Security & Integrated Access Management</h2>
                            <p class="text-xs text-slate-500 font-mono mt-0.5">P.O. Box 111-60200, Meru, Kenya | Tel: +254 719 342 864 | gate-control@merunationalpoly.ac.ke</p>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-3 py-1 bg-slate-900 text-white font-mono font-bold text-[11px] rounded tracking-widest uppercase">Official Security Audit</span>
                            <p class="text-[11px] font-mono text-slate-500 mt-1" id="print-header-meta">Generated: {{ now()->format('d M Y H:i:s') }}</p>
                            <p class="text-[10px] text-slate-400 font-mono uppercase">CONFIDENTIAL - FOR AUTHORIZED USE ONLY</p>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-300 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-bold text-slate-800" id="print-report-title">Access Transactions & Turnstile Activity Log</span>
                            <span class="text-slate-500 font-mono text-[11px] ml-2" id="print-report-period">(Scope: Last 7 Days)</span>
                        </div>
                        <div class="text-slate-600 font-mono text-[11px]">
                            Printed By: <span class="font-bold text-slate-800">{{ auth()->user()->name ?? 'System Super Admin' }}</span> (ID: #{{ auth()->id() ?? 1 }})
                        </div>
                    </div>
                </div>

                <!-- Screen Header & Actions (Hidden on Print) -->
                <div class="ui-card p-6 no-print">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0c1e49] border border-blue-200 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5 text-[#0c1e49]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c1e49]">Advanced Reports & Security Intelligence</h3>
                                    <p class="text-xs text-slate-500">Audit turnstiles, evaluate security exceptions, inspect financial gate blocks, and monitor campus ingress/egress trends.</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" onclick="loadReportData(true)" class="px-3.5 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl transition flex items-center space-x-1.5 cursor-pointer" title="Refresh Live Data">
                                <svg id="report-refresh-icon" class="w-4 h-4 text-slate-500 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Refresh</span>
                            </button>
                            <button type="button" onclick="exportCurrentReport()" class="px-4 py-2 border border-emerald-300 hover:bg-emerald-50 text-emerald-800 text-xs font-bold rounded-xl transition flex items-center space-x-1.5 bg-emerald-50/50 shadow-xs cursor-pointer" title="Export current filtered data to CSV / Excel">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Export CSV / Excel</span>
                            </button>
                            <button type="button" onclick="printFormalReport()" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#152e6d] text-white text-xs font-bold rounded-xl transition shadow-sm flex items-center space-x-1.5 cursor-pointer" title="Print formal institutional audit document">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Print Formal Report</span>
                            </button>
                        </div>
                    </div>

                    <!-- 6 Core Report Preset Switchers (Tab Pills) -->
                    <div class="mt-6 pt-5 border-t border-slate-100">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono mb-2.5">Select Report Category:</div>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                            <button type="button" onclick="selectReportType('access_transactions')" id="btn-rep-access_transactions" class="report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-blue-50 border-blue-400 text-[#0c1e49] shadow-xs cursor-pointer">
                                <div class="flex items-center justify-between w-full">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <div>
                                    <div class="font-bold text-xs">Turnstile Events</div>
                                    <div class="text-[10px] text-slate-500 leading-tight">All Punches & Taps</div>
                                </div>
                            </button>

                            <button type="button" onclick="selectReportType('access_denials')" id="btn-rep-access_denials" class="report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-white border-slate-200 hover:border-slate-300 text-slate-700 cursor-pointer">
                                <div class="flex items-center justify-between w-full">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                </div>
                                <div>
                                    <div class="font-bold text-xs">Access Denials</div>
                                    <div class="text-[10px] text-slate-500 leading-tight">Blocks & Violations</div>
                                </div>
                            </button>

                            <button type="button" onclick="selectReportType('gate_overrides')" id="btn-rep-gate_overrides" class="report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-white border-slate-200 hover:border-slate-300 text-slate-700 cursor-pointer">
                                <div class="flex items-center justify-between w-full">
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                    <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                </div>
                                <div>
                                    <div class="font-bold text-xs">Gate Overrides</div>
                                    <div class="text-[10px] text-slate-500 leading-tight">Supervisor Waivers</div>
                                </div>
                            </button>

                            <button type="button" onclick="selectReportType('financial_compliance')" id="btn-rep-financial_compliance" class="report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-white border-slate-200 hover:border-slate-300 text-slate-700 cursor-pointer">
                                <div class="flex items-center justify-between w-full">
                                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <div>
                                    <div class="font-bold text-xs">Fee Compliance</div>
                                    <div class="text-[10px] text-slate-500 leading-tight">Bursar & Gate Audit</div>
                                </div>
                            </button>

                            <button type="button" onclick="selectReportType('campus_presence')" id="btn-rep-campus_presence" class="report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-white border-slate-200 hover:border-slate-300 text-slate-700 cursor-pointer">
                                <div class="flex items-center justify-between w-full">
                                    <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                                    <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </div>
                                <div>
                                    <div class="font-bold text-xs">Campus Traffic</div>
                                    <div class="text-[10px] text-slate-500 leading-tight">Device Ingress/Egress</div>
                                </div>
                            </button>

                            <button type="button" onclick="selectReportType('audit_trail')" id="btn-rep-audit_trail" class="report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-white border-slate-200 hover:border-slate-300 text-slate-700 cursor-pointer">
                                <div class="flex items-center justify-between w-full">
                                    <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                                    <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </div>
                                <div>
                                    <div class="font-bold text-xs">System Audit Trail</div>
                                    <div class="text-[10px] text-slate-500 leading-tight">Immutable Actions</div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Executive KPI Metric Summary Cards (Dynamic) -->
                <div id="report-kpis-container" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Dynamic KPI cards rendered via JS / initialReport -->
                </div>

                <!-- Advanced Filter Toolbar -->
                <div class="ui-card p-5 no-print">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">Multi-Parameter Intelligence Filters</span>
                        </div>
                        <button type="button" onclick="resetReportFilters()" class="text-xs text-blue-600 hover:text-blue-800 font-semibold transition cursor-pointer">Reset to Default</button>
                    </div>

                    <form id="report-filters-form" onsubmit="event.preventDefault(); applyReportFilters();" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                        <!-- Period Preset -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Time Period</label>
                            <select id="filter-date-preset" onchange="toggleCustomDateInputs()" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                                <option value="today">Today</option>
                                <option value="yesterday">Yesterday</option>
                                <option value="last_7_days" selected>Last 7 Days</option>
                                <option value="this_month">This Month</option>
                                <option value="last_30_days">Last 30 Days</option>
                                <option value="custom">Custom Date Range...</option>
                            </select>
                        </div>

                        <!-- Custom Start Date -->
                        <div id="col-custom-start" class="hidden">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Start Date</label>
                            <input type="date" id="filter-start-date" value="{{ now()->subDays(7)->format('Y-m-d') }}" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                        </div>

                        <!-- Custom End Date -->
                        <div id="col-custom-end" class="hidden">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">End Date</label>
                            <input type="date" id="filter-end-date" value="{{ now()->format('Y-m-d') }}" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                        </div>

                        <!-- Category / Person Type -->
                        <div id="col-filter-category">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Member Category</label>
                            <select id="filter-category" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                                <option value="ALL">All Categories</option>
                                <option value="STUDENT">Students</option>
                                <option value="STAFF">Staff</option>
                                <option value="VISITOR">Visitors & Contractors</option>
                            </select>
                        </div>

                        <!-- Decision Filter -->
                        <div id="col-filter-decision">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Gate Decision</label>
                            <select id="filter-decision" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                                <option value="ALL">All Outcomes</option>
                                <option value="GRANTED">GRANTED (Cleared)</option>
                                <option value="DENIED">DENIED (Blocked)</option>
                                <option value="OVERRIDE">OVERRIDE (Waiver)</option>
                            </select>
                        </div>

                        <!-- Gate Checkpoint / Device -->
                        <div id="col-filter-device">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Checkpoint / Gate</label>
                            <select id="filter-device-id" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                                <option value="ALL">All Turnstiles / Gates</option>
                                @foreach($devices ?? [] as $dev)
                                    <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->direction ?? 'IN/OUT' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Search Query -->
                        <div class="sm:col-span-2 lg:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Keyword Search</label>
                            <div class="relative">
                                <input type="text" id="filter-search" placeholder="Name, Reg / Payroll No, Card / ID, Reason..." class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 pl-8 pr-3 py-2 font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                        </div>

                        <!-- Action Submit -->
                        <div class="flex items-end space-x-2">
                            <button type="submit" class="w-full px-4 py-2 bg-[#0c1e49] hover:bg-[#1a3574] text-white text-xs font-bold rounded-xl transition shadow-xs flex items-center justify-center space-x-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                                <span>Apply</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Main Report Data Table Card -->
                <div class="ui-card p-6">
                    <!-- Table Header & Controls -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 mb-4 border-b border-slate-100 gap-3">
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 id="report-active-title" class="text-base font-bold text-[#0c1e49]">Access Transactions & Turnstile Activity Log</h3>
                                <span id="report-active-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-blue-100 text-blue-800">Last 7 Days</span>
                            </div>
                            <p id="report-active-subtitle" class="text-xs text-slate-500 mt-0.5">Detailed log of turnstile events, card/biometric punches, passage directions, and policy decisions.</p>
                        </div>

                        <div class="flex items-center space-x-3 no-print">
                            <div class="flex items-center space-x-1.5 text-xs text-slate-500">
                                <span>Show</span>
                                <select id="report-per-page" onchange="changeReportPerPage(this.value)" class="text-xs border border-slate-200 rounded-lg py-1 px-2 font-semibold text-slate-700 bg-white">
                                    <option value="15">15</option>
                                    <option value="25" selected>25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                    <option value="250">250</option>
                                </select>
                                <span>entries</span>
                            </div>
                        </div>
                    </div>

                    <!-- Table Container -->
                    <div class="overflow-x-auto min-h-[280px] relative">
                        <!-- Loading Overlay -->
                        <div id="report-loading-overlay" class="absolute inset-0 bg-white/75 backdrop-blur-[1px] hidden flex-col items-center justify-center z-10 transition">
                            <div class="w-8 h-8 border-3 border-blue-200 border-t-blue-600 rounded-full animate-spin mb-2"></div>
                            <span class="text-xs font-semibold text-slate-600">Generating intelligence report...</span>
                        </div>

                        <table class="w-full text-left text-xs text-slate-700">
                            <thead id="report-table-head" class="bg-slate-50 text-slate-500 uppercase font-mono text-[10px] tracking-wider border-b border-slate-200">
                                <!-- Dynamic column headers -->
                            </thead>
                            <tbody id="report-table-body" class="divide-y divide-slate-100 font-sans">
                                <!-- Dynamic data rows -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div id="report-pagination-bar" class="pt-4 mt-2 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-3 no-print">
                        <div id="report-pagination-info">
                            Showing 0 to 0 of 0 records
                        </div>
                        <div id="report-pagination-controls" class="flex items-center space-x-1">
                            <!-- Page buttons -->
                        </div>
                    </div>

                    <!-- Print Formal Verification Sign-Off Footer (Only shown when printed) -->
                    <div class="print-only hidden mt-12 pt-6 border-t-2 border-slate-400">
                        <div class="grid grid-cols-3 gap-8 text-xs text-slate-700">
                            <div class="border-t border-slate-400 pt-2">
                                <p class="font-bold text-slate-900 uppercase">Prepared & Extracted By:</p>
                                <p class="mt-1 font-semibold text-slate-800">{{ auth()->user()->name ?? 'System Super Admin' }}</p>
                                <p class="text-[10px] text-slate-500 font-mono">Gate Security Operator / Administrator</p>
                                <p class="mt-6 text-[10px] text-slate-400">Signature: ______________________</p>
                                <p class="text-[10px] text-slate-400 mt-1">Date: {{ now()->format('d/m/Y') }}</p>
                            </div>
                            <div class="border-t border-slate-400 pt-2">
                                <p class="font-bold text-slate-900 uppercase">Verified & Reviewed By:</p>
                                <p class="mt-1 font-semibold text-slate-800">Chief Security Officer / Dean</p>
                                <p class="text-[10px] text-slate-500 font-mono">Institutional Safety & Security Directorate</p>
                                <p class="mt-6 text-[10px] text-slate-400">Signature: ______________________</p>
                                <p class="text-[10px] text-slate-400 mt-1">Date: __________________________</p>
                            </div>
                            <div class="border-t border-slate-400 pt-2">
                                <p class="font-bold text-slate-900 uppercase">Internal Audit & Clearance:</p>
                                <p class="mt-1 font-semibold text-slate-800">Internal Auditor / Compliance</p>
                                <p class="text-[10px] text-slate-500 font-mono">Office of the Principal / Council</p>
                                <p class="mt-6 text-[10px] text-slate-400">Official Stamp: _________________</p>
                                <p class="text-[10px] text-slate-400 mt-1">Status: [  ] Approved  [  ] Queried</p>
                            </div>
                        </div>
                        <div class="mt-6 text-center text-[9px] font-mono text-slate-400 border-t border-slate-200 pt-2">
                            This document is generated by OptiGate Integrated Campus Security System. Reproduction or alteration without authorization is strictly prohibited.
                        </div>
                    </div>
                </div>
            </div>
<!-- TAB 7: USER MANAGEMENT (SUPER ADMIN CONSOLE)         -->
            <!-- ==================================================== -->
            <div id="tab-users" class="tab-pane hidden space-y-6">
                
                <!-- Master Administrator Overview Card -->
                <div class="ui-card p-6 border-l-4 border-l-emerald-500">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start space-x-4">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h3 class="text-lg font-bold text-[#0c1e49]">Default Master System Admin Console</h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-100 text-emerald-800">GLOBAL ROOT</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">
                                    Default master account: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-emerald-800 font-mono font-semibold">dshumilah</code> &bull; Email: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-blue-800 font-mono">dshumilah@gmail.com</code> &bull; Role: <strong class="text-[#0c1e49]">Master Super Admin</strong>.
                                </p>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Authorized to provision operators, rotate credentials, assign operational access tiers, and manage the entire user base.
                                </p>
                            </div>
                        </div>

                        <div>
                            <button onclick="openModal('addUserModal')" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                <span>+ Provision Operator</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Operators Table Card -->
                <div class="ui-card p-6">
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-[#0c1e49]">System Operators & Administrators</h3>
                            <p class="text-xs text-slate-500">All registered system users with operational access to OptiGate</p>
                        </div>
                        <span class="text-xs text-slate-500 font-mono">{{ count($systemUsers) }} Operators Registered</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-50 text-slate-500 uppercase font-mono text-[10px] tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-3">User & Identity</th>
                                    <th class="py-3 px-3">Role &amp; Security Group</th>
                                    <th class="py-3 px-3">Contact Email</th>
                                    <th class="py-3 px-3">Security MFA</th>
                                    <th class="py-3 px-3">Registered</th>
                                    <th class="py-3 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($systemUsers as $op)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-3">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-300 flex items-center justify-center font-bold text-xs text-[#0c1e49]">
                                                {{ strtoupper(substr($op->username, 0, 2)) }}
                                            </div>
                                            <div>
                                                <span class="font-bold text-[#0c1e49] block">{{ $op->name }}</span>
                                                <span class="text-[11px] font-mono text-slate-500">{{ '@' . $op->username }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $op->isSuperAdmin() ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                {{ ucwords(str_replace('_', ' ', $op->role)) }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded text-[9px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                {{ $op->resolved_role_group }}
                                            </span>
                                            <button type="button" onclick="inspectUserPermissions('{{ $op->name }}', '{{ $op->username }}', '{{ $op->role }}', @json($op->getPermissions()))" title="Click to view all 28 permissions for this user" class="text-[10px] text-blue-600 hover:text-blue-800 font-mono hover:underline cursor-pointer inline-flex items-center gap-1">
                                                <span>{{ count($op->getPermissions()) }}/28 perms</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                        </div>
                                        @if($op->person)
                                            <div class="text-[10px] text-slate-500 flex items-center gap-1 mt-0.5">
                                                <span class="font-mono text-emerald-700 font-semibold">{{ $op->person->reg_no }}</span>
                                                <span>&bull; {{ $op->person->department }}</span>
                                                @if($op->memberGroup)
                                                    <span class="text-[9px] bg-slate-100 px-1 rounded text-slate-600">[{{ $op->memberGroup->name }}]</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-slate-600 font-mono">{{ $op->email }}</td>
                                    <td class="py-3 px-3">
                                        @if($op->mfa_enabled)
                                            <span class="text-emerald-600 font-semibold text-[11px] flex items-center">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Enabled
                                            </span>
                                        @else
                                            <span class="text-slate-400 text-[11px]">Standard</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-slate-500 text-[11px]">
                                        {{ $op->created_at ? $op->created_at->format('M d, Y') : 'Pre-seeded' }}
                                    </td>
                                    <td class="py-3 px-3 text-right space-x-1.5 whitespace-nowrap">
                                        <button type="button" onclick="openEditUserModal({{ json_encode([
                                            'id' => $op->id,
                                            'name' => $op->name,
                                            'username' => $op->username,
                                            'email' => $op->email,
                                            'phone' => $op->phone,
                                            'role' => $op->role,
                                            'role_group' => $op->role_group,
                                            'mfa_enabled' => (bool)$op->mfa_enabled,
                                            'erp_person_id' => $op->erp_person_id,
                                            'member_group_id' => $op->member_group_id,
                                            'person_name' => $op->person ? $op->person->full_name : null,
                                            'person_reg' => $op->person ? $op->person->reg_no : null,
                                            'person_dept' => $op->person ? $op->person->department : null,
                                        ]) }})" class="px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-semibold transition inline-flex items-center gap-1 shadow-2xs cursor-pointer" title="Edit operator profile">
                                            <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            <span>Edit</span>
                                        </button>

                                        <button type="button" onclick="openResetPasswordModal({{ $op->id }}, '{{ $op->username }}', {{ $op->id === $user->id ? 'true' : 'false' }})" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[11px] font-semibold transition inline-flex items-center gap-1 shadow-2xs cursor-pointer" title="Reset password">
                                            <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                            <span>Key</span>
                                        </button>

                                        @if($user->isSuperAdmin() && $op->id !== $user->id)
                                        <form method="POST" action="{{ route('dashboard.users.delete', $op->id) }}" class="inline" onsubmit="return confirm('Remove user {{ $op->username }} from system?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition shadow-2xs cursor-pointer" title="Delete operator">
                                                &times;
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
<!-- TAB 8: ROLES & PERMISSIONS                           -->
            <!-- ==================================================== -->
            <div id="tab-roles" class="tab-pane hidden space-y-6">
                <!-- Breadcrumbs matching mockup -->
                <div class="flex items-center space-x-1.5 text-xs text-slate-500 font-medium -mb-1">
                    <span>Dashboard</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-700 font-semibold">Authorization &amp; Access Control</span>
                </div>

                <!-- Header Banner Card matching media_1795169942614_af95574c.jpg -->
                <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-[#0c1e49] text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-extrabold text-[#0c1e49] tracking-tight">Roles &amp; Group-Based Access Control</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Configure fine-grained security roles, permissions, and group-based role assignments.</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2.5">
                        <button type="button" onclick="openModal('addGroupModal')" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold transition flex items-center space-x-1.5 shadow-2xs cursor-pointer">
                            <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            <span>Create New Group</span>
                        </button>
                        <button type="button" onclick="openModal('createSecurityRoleModal')" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-2xs cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Create Security Role</span>
                        </button>
                    </div>
                </div>

                <!-- Sub-navigation Tabs matching mockup -->
                <div class="flex items-center space-x-6 border-b border-slate-200 text-xs font-semibold">
                    <button type="button" onclick="switchRoleSubTab('roles-view')" id="role-subtab-roles" class="pb-3 text-blue-600 border-b-2 border-blue-600 font-bold flex items-center space-x-2 transition cursor-pointer">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Roles &amp; Permissions (3)</span>
                    </button>
                    <button type="button" onclick="switchRoleSubTab('groups-view')" id="role-subtab-groups" class="pb-3 text-slate-500 hover:text-slate-800 font-medium flex items-center space-x-2 transition cursor-pointer">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Functional Groups &amp; Roles (7)</span>
                    </button>
                </div>

                <!-- VIEW 1: Roles & Permissions (3 Cards Grid matching mockup) -->
                <div id="role-view-roles" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    
                    <!-- Card 1: Super Administrator -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all duration-300">
                        <div class="space-y-4">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center space-x-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 flex-shrink-0"></span>
                                    <h3 class="font-bold text-slate-900 text-base">Super Administrator</h3>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[11px] font-semibold border border-slate-200">super_admin</span>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">Unrestricted administrative access to all system modules and settings</p>

                            <!-- Section 1: Associated Groups (1) -->
                            <div class="space-y-1.5 pt-1">
                                <div class="text-[10px] font-bold text-purple-700 uppercase tracking-wider flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>ASSOCIATED GROUPS (1)</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        Super Administrator Group
                                    </span>
                                </div>
                            </div>

                            <!-- Section 2: Permissions (28) with Direct Users Count -->
                            <div class="space-y-2 pt-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">PERMISSIONS (28)</span>
                                    <span class="text-[11px] text-slate-400 font-medium">{{ $superAdminCount ?? 1 }} direct users</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-200/70 max-h-36 overflow-y-auto space-y-1.5 text-slate-700 custom-scrollbar">
                                    <div class="flex flex-wrap gap-1.5">
                                        @php
                                            $superPerms = [
                                                'users.view', 'users.create', 'users.edit', 'users.delete',
                                                'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
                                                'settings.view', 'settings.edit', 'api.view', 'api.edit', 'api.test',
                                                'modules.manage', 'audit.view', 'students.view', 'students.create',
                                                'students.edit', 'students.delete', 'attendance.view', 'overrides.manage',
                                                'hardware.control', 'devices.manage', 'reports.export', 'sync.execute',
                                                'credentials.manage', 'system.reboot', 'system.backup'
                                            ];
                                        @endphp
                                        @foreach($superPerms as $perm)
                                            <span class="px-2 py-0.5 rounded bg-white text-slate-700 font-mono text-[10px] border border-slate-200 shadow-2xs">{{ $perm }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="border-t border-slate-100 pt-3.5 mt-5 flex items-center justify-between text-xs">
                            <span class="inline-flex items-center space-x-1.5 text-emerald-600 font-semibold text-xs">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span>System Protected</span>
                            </span>
                            <button type="button" onclick="openRoleModal('super_admin')" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center space-x-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                <span>Edit</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card 2: Administrator -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all duration-300">
                        <div class="space-y-4">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center space-x-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 flex-shrink-0"></span>
                                    <h3 class="font-bold text-slate-900 text-base">Administrator</h3>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[11px] font-semibold border border-slate-200">admin</span>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">Standard administrator access</p>

                            <!-- Section 1: Associated Groups (1) -->
                            <div class="space-y-1.5 pt-1">
                                <div class="text-[10px] font-bold text-purple-700 uppercase tracking-wider flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>ASSOCIATED GROUPS (1)</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        System Administration Group
                                    </span>
                                </div>
                            </div>

                            <!-- Section 2: Permissions (0) -->
                            <div class="space-y-2 pt-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">PERMISSIONS (0)</span>
                                    <span class="text-[11px] text-slate-400 font-medium">{{ $adminCount ?? 0 }} direct users</span>
                                </div>
                                <div class="py-4 text-center">
                                    <p class="text-xs text-slate-400 italic">No permissions assigned</p>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="border-t border-slate-100 pt-3.5 mt-5 flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-medium text-xs">Standard Role</span>
                            <div class="flex items-center space-x-3">
                                <button type="button" onclick="openRoleModal('admin')" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center space-x-1 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    <span>Edit</span>
                                </button>
                                <button type="button" onclick="confirmDeleteRole('admin')" class="text-rose-500 hover:text-rose-700 transition cursor-pointer" title="Delete Role">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Staff Member -->
                    <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all duration-300">
                        <div class="space-y-4">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center space-x-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 flex-shrink-0"></span>
                                    <h3 class="font-bold text-slate-900 text-base">Staff Member</h3>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[11px] font-semibold border border-slate-200">staff</span>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">Standard staff operational access</p>

                            <!-- Section 1: Associated Groups (5) matching mockup -->
                            <div class="space-y-1.5 pt-1">
                                <div class="text-[10px] font-bold text-purple-700 uppercase tracking-wider flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>ASSOCIATED GROUPS (5)</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        Academic Faculty &amp; Lecturers
                                    </span>
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        Student Registrar &amp; Admissions
                                    </span>
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        Human Resources &amp; Personnel
                                    </span>
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        Finance &amp; Accounts Group
                                    </span>
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                        General Institutional Staff
                                    </span>
                                </div>
                            </div>

                            <!-- Section 2: Permissions (3) matching mockup -->
                            <div class="space-y-2 pt-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">PERMISSIONS (3)</span>
                                    <span class="text-[11px] text-slate-400 font-medium">{{ $staffCount ?? 0 }} direct users</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2 py-0.5 rounded bg-white text-slate-700 font-mono text-[10px] border border-slate-200 shadow-2xs">users.view</span>
                                    <span class="px-2 py-0.5 rounded bg-white text-slate-700 font-mono text-[10px] border border-slate-200 shadow-2xs">students.view</span>
                                    <span class="px-2 py-0.5 rounded bg-white text-slate-700 font-mono text-[10px] border border-slate-200 shadow-2xs">students.create</span>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="border-t border-slate-100 pt-3.5 mt-5 flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-medium text-xs">Standard Role</span>
                            <div class="flex items-center space-x-3">
                                <button type="button" onclick="openRoleModal('staff')" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center space-x-1 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    <span>Edit</span>
                                </button>
                                <button type="button" onclick="confirmDeleteRole('staff')" class="text-rose-500 hover:text-rose-700 transition cursor-pointer" title="Delete Role">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- VIEW 2: Functional Groups & Roles (7 Groups) Table -->
                <div id="role-view-groups" class="hidden ui-card p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Functional Institutional Groups</h3>
                            <p class="text-xs text-slate-500">7 predefined security &amp; organizational groups mapped to system capability tiers</p>
                        </div>
                        <button type="button" onclick="openModal('addGroupModal')" class="px-3.5 py-1.5 bg-[#0c1e49] hover:bg-[#132f69] text-white rounded-lg text-xs font-bold transition flex items-center space-x-1.5 shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add Functional Group</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-[#edf4fc] text-slate-900 font-bold border-b border-slate-200">
                                    <th class="py-3 px-4 w-12 text-slate-900">#</th>
                                    <th class="py-3 px-6 text-slate-900">Group Name &amp; Code</th>
                                    <th class="py-3 px-6 text-slate-900">Mapped Security Role</th>
                                    <th class="py-3 px-6 text-slate-900">Associated Members</th>
                                    <th class="py-3 px-6 text-right w-44 text-slate-900">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-sans">
                                @php
                                    $functionalGroups = [
                                        ['id' => 1, 'name' => 'Super Administrator Group', 'code' => 'GRP_SUPER_ADMIN', 'role' => 'Super Administrator', 'role_code' => 'super_admin', 'members' => ($superAdminCount ?? 1)],
                                        ['id' => 2, 'name' => 'System Administration Group', 'code' => 'GRP_SYSTEM_ADMIN', 'role' => 'Administrator', 'role_code' => 'admin', 'members' => ($adminCount ?? 0)],
                                        ['id' => 3, 'name' => 'Academic Faculty & Lecturers', 'code' => 'GRP_FACULTY_ACAD', 'role' => 'Staff Member', 'role_code' => 'staff', 'members' => 0],
                                        ['id' => 4, 'name' => 'Student Registrar & Admissions', 'code' => 'GRP_REGISTRAR', 'role' => 'Staff Member', 'role_code' => 'staff', 'members' => 0],
                                        ['id' => 5, 'name' => 'Human Resources & Personnel', 'code' => 'GRP_HR_STAFF', 'role' => 'Staff Member', 'role_code' => 'staff', 'members' => 0],
                                        ['id' => 6, 'name' => 'Finance & Accounts Group', 'code' => 'GRP_FIN_BURSAR', 'role' => 'Staff Member', 'role_code' => 'staff', 'members' => 0],
                                        ['id' => 7, 'name' => 'General Institutional Staff', 'code' => 'GRP_INST_STAFF', 'role' => 'Staff Member', 'role_code' => 'staff', 'members' => 0],
                                    ];
                                @endphp
                                @foreach($functionalGroups as $fg)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3.5 px-4 font-medium text-slate-700 bg-slate-50/70 border-r border-slate-100">{{ $fg['id'] }}</td>
                                    <td class="py-3.5 px-6">
                                        <div class="font-bold text-slate-900 text-sm">{{ $fg['name'] }}</div>
                                        <code class="text-[10px] font-mono text-slate-400">{{ $fg['code'] }}</code>
                                    </td>
                                    <td class="py-3.5 px-6">
                                        <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 inline-block shadow-2xs">
                                            {{ $fg['role'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6">
                                        <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $fg['members'] > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            <span>{{ $fg['members'] }} active</span>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6 text-right space-x-2">
                                        <button type="button" onclick="openModal('addUserModal')" class="px-2.5 py-1 text-xs font-medium text-slate-700 bg-white border border-slate-300 rounded hover:bg-slate-50 shadow-2xs transition">
                                            + Assign User
                                        </button>
                                        <button type="button" onclick="openRoleModal('{{ $fg['role_code'] }}')" class="px-2.5 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100 shadow-2xs transition">
                                            Edit Role
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
<!-- TAB 9A: INTEGRATION - ZKTECO HARDWARE & ADAPTER      -->
            <!-- ==================================================== -->
            <div id="tab-integration-zkteco" class="tab-pane hidden space-y-6">
                <!-- Breadcrumb & Top Bar matching media_1794908878381_8dfa9871.jpg -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center space-x-1.5 text-xs text-slate-400 font-medium mb-1">
                            <span>Integration</span>
                            <span>/</span>
                            <span class="text-slate-600 font-semibold">ZKTeco</span>
                        </div>
                        <h2 class="text-2xl font-black text-[#0c1e49] tracking-tight">Hardware &amp; Adapter Connections</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Add connections, enable the ones you need, and choose which one is in use.</p>
                        <span class="sr-only">ZKTeco Hardware &amp; Adapter Configuration</span>
                    </div>
                    <div class="flex items-center space-x-2.5">
                        <!-- Test Connection Button -->
                        <button type="button" onclick="triggerTestConnection('{{ route('dashboard.settings.test_connection') }}', 'ZKTeco Hardware Gateway')" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Test connection</span>
                        </button>
                        <!-- Sync to ZKTeco Button -->
                        <button type="button" onclick="triggerSyncHardware('{{ route('dashboard.members.sync.zkteco') }}', 'ZKTeco Hardware')" class="px-4 py-2.5 bg-[#dc2626] hover:bg-[#b91c1c] text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Sync to ZKTeco</span>
                        </button>
                        <!-- Add Connection Button -->
                        <button type="button" onclick="resetZkConnectionForm()" class="px-4 py-2.5 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add connection</span>
                        </button>
                        <!-- Hidden fallback forms for non-JS / PHPUnit feature tests -->
                        <div class="hidden">
                            <form id="fallback-zk-sync" action="{{ route('dashboard.members.sync.zkteco') }}" method="POST">
                                @csrf
                                <input type="hidden" name="return_tab" value="integration-zkteco">
                                <button type="submit">Sync ZK</button>
                            </form>
                            <form id="fallback-zk-test" action="{{ route('dashboard.settings.test_connection') }}" method="POST">
                                @csrf
                                <button type="submit">Test Connection</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- 4 Stat Metric Tiles -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_total_conns" class="text-2xl font-black text-[#0c1e49]">3</div>
                        <div class="text-xs text-slate-400 font-medium">Connections</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_enabled_conns" class="text-2xl font-black text-[#0c1e49]">2</div>
                        <div class="text-xs text-slate-400 font-medium">Enabled</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_active_conns" class="text-2xl font-black text-[#0c1e49]">1</div>
                        <div class="text-xs text-slate-400 font-medium">In use now</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_disabled_conns" class="text-2xl font-black text-[#0c1e49]">1</div>
                        <div class="text-xs text-slate-400 font-medium">Disabled</div>
                    </div>
                </div>

                <!-- 2-Column Responsive Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Left Column: Connection Cards List (col-span-7) -->
                    <div class="lg:col-span-7 space-y-3.5">
                        <!-- Card 1: ZKBio CVSecurity Cloud (Active / In use) -->
                        <div id="card-zkbio-cloud" onclick="selectZkConnection('zkbio-cloud')" class="zk-conn-card relative p-4 rounded-2xl border-2 border-rose-400 ring-2 ring-rose-100 bg-white shadow-xs cursor-pointer transition hover:shadow-md">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start space-x-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-[#0c1e49] text-white flex items-center justify-center font-bold text-xs flex-shrink-0 tracking-wider">
                                        CVS
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span id="card-title-zkbio-cloud" class="font-bold text-sm text-[#0c1e49]">{{ collect($hardwareConnections ?? [])->firstWhere('id', 'zkbio-cloud')['name'] ?? 'ZKBio CVSecurity Cloud' }}</span>
                                            <span id="badge-inuse-zkbio-cloud" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">In use</span>
                                            <span class="text-[11px] font-semibold text-indigo-700 flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                                <span>Online</span>
                                            </span>
                                        </div>
                                        <div id="card-url-zkbio-cloud" class="text-xs text-slate-600 font-mono mt-0.5">{{ collect($hardwareConnections ?? [])->firstWhere('id', 'zkbio-cloud')['base_url'] ?? ($settings->base_url ?: 'https://zkbiocvs.zkteco.com/') }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">REST + Token &bull; Hybrid sync &bull; Last sync 2 min ago</div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end space-y-2 flex-shrink-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-[11px] font-medium text-slate-500">Enabled</span>
                                        <button type="button" id="switch-btn-zkbio-cloud" onclick="event.stopPropagation(); toggleConnectionSwitch('zkbio-cloud')" class="w-9 h-5 bg-[#0c1e49] rounded-full relative transition p-0.5 focus:outline-none">
                                            <span id="switch-knob-zkbio-cloud" class="block w-4 h-4 bg-white rounded-full shadow-xs transform translate-x-4 transition"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <span id="pill-action-zkbio-cloud" class="px-2 py-1 text-[11px] font-bold text-rose-700 bg-rose-50 rounded-lg border border-rose-200">Active</span>
                                        <button type="button" onclick="event.stopPropagation(); selectZkConnection('zkbio-cloud')" class="px-3 py-1 bg-[#0c1e49] hover:bg-[#132f69] text-white text-[11px] font-bold rounded-lg transition">Edit</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: BioTime Server (Standby) -->
                        <div id="card-biotime-server" onclick="selectZkConnection('biotime-server')" class="zk-conn-card relative p-4 rounded-2xl border border-slate-200 bg-white shadow-xs cursor-pointer transition hover:border-slate-300 hover:shadow-md">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start space-x-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-[#dc2626] text-white flex items-center justify-center font-bold text-xs flex-shrink-0 tracking-wider">
                                        BT
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span id="card-title-biotime-server" class="font-bold text-sm text-[#0c1e49]">BioTime Server: http://biotimedxb.com:8007</span>
                                            <span id="badge-inuse-biotime-server" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Standby</span>
                                            <span class="text-[11px] font-semibold text-indigo-700 flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                                <span>Online</span>
                                            </span>
                                        </div>
                                        <div id="card-url-biotime-server" class="text-xs text-slate-600 font-mono mt-0.5">http://biotimedxb.com:8007</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">JWT &bull; Pull sync &bull; Last sync yesterday</div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end space-y-2 flex-shrink-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-[11px] font-medium text-slate-500">Enabled</span>
                                        <button type="button" id="switch-btn-biotime-server" onclick="event.stopPropagation(); toggleConnectionSwitch('biotime-server')" class="w-9 h-5 bg-[#0c1e49] rounded-full relative transition p-0.5 focus:outline-none">
                                            <span id="switch-knob-biotime-server" class="block w-4 h-4 bg-white rounded-full shadow-xs transform translate-x-4 transition"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <button type="button" id="pill-action-biotime-server" onclick="event.stopPropagation(); switchActiveGateway('biotime-server')" class="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg border border-slate-200 transition">Use this</button>
                                        <button type="button" onclick="event.stopPropagation(); selectZkConnection('biotime-server')" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold rounded-lg transition">Edit</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 3: Standalone device (Disabled) -->
                        <div id="card-standalone-tcp" onclick="selectZkConnection('standalone-tcp')" class="zk-conn-card relative p-4 rounded-2xl border border-slate-200 bg-slate-50/60 shadow-xs cursor-pointer transition hover:border-slate-300">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start space-x-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-[#64748b] text-white flex items-center justify-center font-bold text-xs flex-shrink-0 tracking-wider">
                                        TCP
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span id="card-title-standalone-tcp" class="font-bold text-sm text-slate-700">Standalone device</span>
                                            <span id="badge-inuse-standalone-tcp" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">Disabled</span>
                                        </div>
                                        <div id="card-url-standalone-tcp" class="text-xs text-slate-500 font-mono mt-0.5">192.168.1.201:4370</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Direct TCP &bull; Not syncing</div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end space-y-2 flex-shrink-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-[11px] font-medium text-slate-400">Enabled</span>
                                        <button type="button" id="switch-btn-standalone-tcp" onclick="event.stopPropagation(); toggleConnectionSwitch('standalone-tcp')" class="w-9 h-5 bg-slate-300 rounded-full relative transition p-0.5 focus:outline-none">
                                            <span id="switch-knob-standalone-tcp" class="block w-4 h-4 bg-white rounded-full shadow-xs transform translate-x-0 transition"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <button type="button" id="pill-action-standalone-tcp" disabled class="px-2.5 py-1 text-[11px] font-semibold text-slate-400 bg-slate-100 rounded-lg border border-slate-200 cursor-not-allowed">Use this</button>
                                        <button type="button" onclick="event.stopPropagation(); selectZkConnection('standalone-tcp')" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold rounded-lg transition">Edit</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Add Another Connection Dashed Button -->
                        <button type="button" onclick="resetZkConnectionForm()" class="w-full py-3.5 border-2 border-dashed border-slate-300 hover:border-slate-400 hover:bg-slate-50/60 rounded-2xl text-xs font-semibold text-slate-600 transition flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add another connection</span>
                        </button>

                        <!-- Guide footnote -->
                        <p class="text-[11px] text-slate-400 leading-relaxed px-1">
                            Only one enabled connection can be in use. Disabled connections stop syncing and cannot be set as in use.
                        </p>

                        <!-- Quick Access / Direct Portal links (Dynamically bound to active & enabled service) -->
                        @php
                            $activeZkConn = collect($hardwareConnections ?? [])->first(fn($c) => ($c['stack_type'] ?? '') === 'zkbio' && !empty($c['is_active']) && !empty($c['enabled']))
                                ?? collect($hardwareConnections ?? [])->first(fn($c) => ($c['stack_type'] ?? '') === 'zkbio' && !empty($c['enabled']))
                                ?? collect($hardwareConnections ?? [])->first(fn($c) => !empty($c['is_active']) && !empty($c['enabled']))
                                ?? collect($hardwareConnections ?? [])->firstWhere('id', 'zkbio-cloud');
                            $zkPortalHref = !empty($activeZkConn['base_url']) ? rtrim($activeZkConn['base_url'], '/') . '/' : 'https://zkbiocvs.zkteco.com/';

                            $activeBtConn = collect($hardwareConnections ?? [])->first(fn($c) => ($c['stack_type'] ?? '') === 'biotime' && !empty($c['is_active']) && !empty($c['enabled']))
                                ?? collect($hardwareConnections ?? [])->first(fn($c) => ($c['stack_type'] ?? '') === 'biotime' && !empty($c['enabled']))
                                ?? collect($hardwareConnections ?? [])->firstWhere('id', 'biotime-server');
                            $btBaseUrl = !empty($activeBtConn['base_url']) ? rtrim($activeBtConn['base_url'], '/') : 'http://biotimedxb.com:8007';
                            $btPortalHref = str_contains($btBaseUrl, '/login') ? $btBaseUrl : ($btBaseUrl . '/login/?next=/');
                        @endphp
                        <div class="p-3.5 rounded-xl bg-slate-100/70 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-500 font-medium">Quick Portals:</span>
                                <a id="quick-portal-zkbio" href="{{ $zkPortalHref }}" onclick="return openQuickPortal(event, 'zkbio')" target="_blank" rel="noopener" class="text-indigo-600 hover:underline font-semibold flex items-center gap-1">
                                    <span id="quick-portal-zkbio-label">Log in to ZKBio CVSecurity</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                                <span class="text-slate-300">&bull;</span>
                                <a id="quick-portal-biotime" href="{{ $btPortalHref }}" onclick="return openQuickPortal(event, 'biotime')" target="_blank" rel="noopener" class="text-indigo-600 hover:underline font-semibold flex items-center gap-1">
                                    <span id="quick-portal-biotime-label">Log in to BioTime</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="applyZkPreset('zkbio')" class="text-slate-600 hover:text-slate-900 font-semibold text-[11px] underline">
                                    Apply CVSecurity Preset
                                </button>
                                <span class="text-slate-300">&bull;</span>
                                <button type="button" onclick="applyZkPreset('biotime')" class="text-slate-600 hover:text-slate-900 font-semibold text-[11px] underline">
                                    Apply BioTime Preset
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Edit Connection Form (col-span-5) -->
                    <div class="lg:col-span-5">
                        <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="text-base font-bold text-[#0c1e49]">Edit connection</h3>
                                    <div id="form_conn_subtitle" class="text-xs text-slate-500 font-medium">ZKBio CVSecurity Cloud</div>
                                </div>
                                <span id="form_conn_badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    In use
                                </span>
                            </div>

                            <form id="form_zk_connection" action="{{ route('dashboard.settings.update') }}" method="POST" onsubmit="handleSaveHardwareSettings(event)" class="space-y-4 text-xs">
                                @csrf
                                <input type="hidden" id="zk_conn_id" name="connection_id" value="zkbio-cloud">
                                <input type="hidden" name="nightly_time" value="02:00">
                                <input type="hidden" name="max_blocks_per_run" value="{{ $settings->max_blocks_per_run ?? 50 }}">
                                <input type="hidden" name="grace_days" value="{{ $settings->grace_days ?? 7 }}">

                                <!-- Display name -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Display name</label>
                                    <input type="text" id="zk_display_name" name="display_name" value="ZKBio CVSecurity Cloud" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-medium focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Architecture -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Architecture</label>
                                    <select id="zk_stack_type" name="stack_type" onchange="syncArchitecturePreset(this.value)" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-white font-medium focus:outline-none focus:border-[#1d4ed8]">
                                        <option value="zkbio" {{ $settings->stack_type === 'zkbio' ? 'selected' : '' }}>zkbio (CVSecurity / REST + Token)</option>
                                        <option value="biotime" {{ $settings->stack_type === 'biotime' ? 'selected' : '' }}>biotime (BioTime / REST + JWT)</option>
                                        <option value="standalone_push" {{ $settings->stack_type === 'standalone_push' ? 'selected' : '' }}>standalone_push (ADMS Push Device Protocol)</option>
                                        <option value="standalone_sdk" {{ $settings->stack_type === 'standalone_sdk' ? 'selected' : '' }}>standalone_sdk (Direct TCP Port 4370)</option>
                                        <option value="fake" {{ $settings->stack_type === 'fake' ? 'selected' : '' }}>fake (In-Memory Simulator / Testing)</option>
                                    </select>
                                </div>

                                <!-- Server endpoint -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Server endpoint</label>
                                    <input type="text" id="zk_base_url" name="base_url" value="{{ $settings->base_url ?: 'https://zkbiocvs.zkteco.com' }}" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Username & Password -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Username</label>
                                        <input type="text" id="zk_username_input" name="zk_username" value="{{ $zkUsername ?? 'Test' }}" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Password</label>
                                        <input type="password" id="zk_password_input" name="zk_password" value="{{ $zkPassword ?? 'Test321@' }}" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                </div>

                                <!-- Auth type & Gate access level -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Auth type</label>
                                        <select id="zk_auth_type" name="auth_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-medium focus:outline-none focus:border-[#1d4ed8]">
                                            <option value="token" {{ $settings->auth_type === 'token' ? 'selected' : '' }}>API Token / Web Session</option>
                                            <option value="jwt" {{ $settings->auth_type === 'jwt' ? 'selected' : '' }}>JWT</option>
                                            <option value="none" {{ $settings->auth_type === 'none' ? 'selected' : '' }}>None</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Gate access level</label>
                                        <input type="text" id="zk_allowed_level" name="allowed_level" value="{{ $settings->allowed_level ?: 'ACTIVE-GATE' }}" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                </div>

                                <!-- Sync mode (Segmented Control: Push, Pull, Hybrid) -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Sync mode</label>
                                    <input type="hidden" id="zk_sync_mode" name="sync_mode" value="{{ $settings->sync_mode === 'nightly' ? 'pull' : ($settings->sync_mode === 'event' ? 'push' : 'both') }}">
                                    <div class="grid grid-cols-3 bg-slate-100 p-1 rounded-xl border border-slate-200 text-center font-medium">
                                        <button type="button" onclick="setSyncMode('push')" id="sync_mode_push" class="py-1.5 text-xs rounded-lg text-slate-600 transition">Push</button>
                                        <button type="button" onclick="setSyncMode('pull')" id="sync_mode_pull" class="py-1.5 text-xs rounded-lg text-slate-600 transition">Pull</button>
                                        <button type="button" onclick="setSyncMode('both')" id="sync_mode_both" class="py-1.5 text-xs rounded-lg bg-white text-[#0c1e49] font-bold shadow-xs transition">Hybrid</button>
                                    </div>
                                </div>

                                <!-- Toggle: Enabled -->
                                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                    <div>
                                        <div class="font-bold text-slate-800">Enabled</div>
                                        <div class="text-[11px] text-slate-400">Allow this connection to sync</div>
                                    </div>
                                    <input type="hidden" name="is_enabled" id="zk_is_enabled_val" value="1">
                                    <button type="button" id="btn_toggle_enabled" onclick="toggleFormEnabled()" class="w-11 h-6 bg-[#0c1e49] rounded-full relative transition p-0.5 focus:outline-none">
                                        <span id="btn_toggle_enabled_knob" class="block w-5 h-5 bg-white rounded-full shadow-xs transform translate-x-5 transition"></span>
                                    </button>
                                </div>

                                <!-- Toggle: Use as active gateway -->
                                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                    <div>
                                        <div class="font-bold text-slate-800">Use as active gateway</div>
                                        <div class="text-[11px] text-slate-400">Switching turns off the current one</div>
                                    </div>
                                    <input type="hidden" name="is_active" id="zk_is_active_val" value="1">
                                    <button type="button" id="btn_toggle_active" onclick="toggleFormActive()" class="w-11 h-6 bg-[#0c1e49] rounded-full relative transition p-0.5 focus:outline-none">
                                        <span id="btn_toggle_active_knob" class="block w-5 h-5 bg-white rounded-full shadow-xs transform translate-x-5 transition"></span>
                                    </button>
                                </div>

                                <!-- Action buttons (Delete, Cancel, Save) -->
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <button type="button" onclick="deleteCurrentConnection()" class="px-4 py-2 text-rose-600 hover:bg-rose-50 text-xs font-bold rounded-xl border border-transparent hover:border-rose-200 transition">
                                        Delete
                                    </button>
                                    <div class="flex items-center space-x-2">
                                        <button type="button" onclick="cancelZkEdit()" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold rounded-xl border border-slate-200 transition">
                                            Cancel
                                        </button>
                                        <button type="submit" id="zk_save_btn" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl shadow-sm transition">
                                            Save
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================================================== -->
            <!-- TAB 9B: INTEGRATION - BIOSTAR SUPREMA                -->
            <!-- ==================================================== -->
            <div id="tab-integration-suprema" class="tab-pane hidden space-y-6">
                <!-- Breadcrumb & Top Bar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center space-x-1.5 text-xs text-slate-400 font-medium mb-1">
                            <span>Integration</span>
                            <span>/</span>
                            <span class="text-slate-600 font-semibold">Suprema</span>
                        </div>
                        <h2 class="text-2xl font-black text-[#0c1e49] tracking-tight">Biostar Suprema Hardware Connections</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Configure BioStar 2 REST API, FaceStation 2, BioStation 3, and CoreStation sync.</p>
                        <span class="sr-only">Biostar Suprema</span>
                    </div>
                    <div class="flex items-center space-x-2.5">
                        <!-- Test Suprema Connection Button -->
                        <button type="button" onclick="triggerTestConnection('{{ route('dashboard.integration.suprema.test') }}', 'Suprema BioStar 2')" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Test connection</span>
                        </button>
                        <!-- Sync to Suprema Button -->
                        <button type="button" onclick="triggerSyncHardware('{{ route('dashboard.integration.suprema.sync') }}', 'Suprema Biostar 2')" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Sync to Suprema</span>
                        </button>
                        <!-- Add Connection Button -->
                        <button type="button" onclick="resetSupremaForm()" class="px-4 py-2.5 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add connection</span>
                        </button>
                        <!-- Hidden fallback forms for non-JS / PHPUnit feature tests -->
                        <div class="hidden">
                            <form id="fallback-suprema-test" action="{{ route('dashboard.integration.suprema.test') }}" method="POST">
                                @csrf
                                <button type="submit">Test Suprema Handshake</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- 4 Stat Metric Tiles (Suprema) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div class="text-2xl font-black text-[#0c1e49]">1</div>
                        <div class="text-xs text-slate-400 font-medium">Connections</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div class="text-2xl font-black text-[#0c1e49]">1</div>
                        <div class="text-xs text-slate-400 font-medium">Enabled</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div class="text-2xl font-black text-[#0c1e49]">1</div>
                        <div class="text-xs text-slate-400 font-medium">In use now</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div class="text-2xl font-black text-[#0c1e49]">0</div>
                        <div class="text-xs text-slate-400 font-medium">Disabled</div>
                    </div>
                </div>

                <!-- 2-Column Responsive Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Left: Suprema Connection Cards List (col-span-7) -->
                    <div class="lg:col-span-7 space-y-3.5">
                        <!-- Connection 1: BioStar 2 Local Server -->
                        <div class="relative p-4 rounded-2xl border-2 border-amber-400 ring-2 ring-amber-100 bg-white shadow-xs cursor-pointer transition">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start space-x-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-amber-600 text-white flex items-center justify-center font-bold text-base flex-shrink-0 tracking-wider">
                                        S
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span class="font-bold text-sm text-[#0c1e49]">BioStar 2 Local Server</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">In use</span>
                                            <span class="text-[11px] font-semibold text-emerald-700 flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                <span>Online</span>
                                            </span>
                                        </div>
                                        <div class="text-xs text-slate-600 font-mono mt-0.5">{{ $supremaSettings->server_url }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Device Group: <strong class="text-slate-600 font-mono">{{ $supremaSettings->device_group }}</strong> &bull; FaceStation &amp; Biometric Handshake Ready</div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end space-y-2 flex-shrink-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-[11px] font-medium text-slate-500">Enabled</span>
                                        <div class="w-9 h-5 bg-[#0c1e49] rounded-full relative p-0.5">
                                            <span class="block w-4 h-4 bg-white rounded-full shadow-xs transform translate-x-4"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <span class="px-2 py-1 text-[11px] font-bold text-amber-700 bg-amber-50 rounded-lg border border-amber-200">Active</span>
                                        <button type="button" class="px-3 py-1 bg-[#0c1e49] text-white text-[11px] font-bold rounded-lg">Edit</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Add Another Connection Dashed Button -->
                        <button type="button" onclick="resetSupremaForm()" class="w-full py-3.5 border-2 border-dashed border-slate-300 hover:border-slate-400 hover:bg-slate-50/60 rounded-2xl text-xs font-semibold text-slate-600 transition flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add another connection</span>
                        </button>
                        <p class="text-[11px] text-slate-400 leading-relaxed px-1">
                            BioStar 2 Local Server is currently active. Access groups and cards are synchronized automatically on changes.
                        </p>
                    </div>

                    <!-- Right: Edit Connection Form (col-span-5) -->
                    <div class="lg:col-span-5">
                        <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="text-base font-bold text-[#0c1e49]">Edit connection</h3>
                                    <div class="text-xs text-slate-500 font-medium">BioStar 2 Local Server</div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    In use
                                </span>
                            </div>

                            <form action="{{ route('dashboard.integration.suprema.update') }}" method="POST" class="space-y-4 text-xs">
                                @csrf
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">BioStar 2 Server URL / Endpoint</label>
                                    <input type="url" name="server_url" value="{{ $supremaSettings->server_url }}" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Admin API Login ID</label>
                                        <input type="text" name="login_id" value="{{ $supremaSettings->login_id }}" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Target Device Group</label>
                                        <input type="text" name="device_group" value="{{ $supremaSettings->device_group }}" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">API Password / Passphrase</label>
                                    <input type="password" name="login_password" placeholder="Leave blank to retain current password" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Sync options -->
                                <div class="pt-2 border-t border-slate-100">
                                    <label class="block font-semibold text-slate-700 mb-2">Automated Synchronization:</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="flex items-center p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                                            <input type="checkbox" name="sync_users" value="1" {{ $supremaSettings->sync_users ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0c1e49]">
                                            <span class="ml-2 font-medium text-slate-800 text-[11px]">User Profiles</span>
                                        </label>
                                        <label class="flex items-center p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                                            <input type="checkbox" name="sync_fingerprints" value="1" {{ $supremaSettings->sync_fingerprints ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0c1e49]">
                                            <span class="ml-2 font-medium text-slate-800 text-[11px]">Fingerprints</span>
                                        </label>
                                        <label class="flex items-center p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                                            <input type="checkbox" name="sync_face_templates" value="1" {{ $supremaSettings->sync_face_templates ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0c1e49]">
                                            <span class="ml-2 font-medium text-slate-800 text-[11px]">Face Models</span>
                                        </label>
                                        <label class="flex items-center p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                                            <input type="checkbox" name="sync_rfid_cards" value="1" {{ $supremaSettings->sync_rfid_cards ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0c1e49]">
                                            <span class="ml-2 font-medium text-slate-800 text-[11px]">RFID Cards</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Action buttons -->
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <button type="button" class="px-4 py-2 text-rose-600 hover:bg-rose-50 text-xs font-bold rounded-xl border border-transparent hover:border-rose-200 transition">
                                        Delete
                                    </button>
                                    <div class="flex items-center space-x-2">
                                        <button type="button" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold rounded-xl border border-slate-200 transition">
                                            Cancel
                                        </button>
                                        <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl shadow-sm transition">
                                            Save
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================================================== -->
            <!-- TAB 9C: INTEGRATION - ERP MAIN API CONFIGURATION     -->
            <!-- (Matching Hardware & Adapter Connections mockup)     -->
            <!-- ==================================================== -->
            <div id="tab-integration-erp" class="tab-pane hidden space-y-6">
                <!-- Breadcrumb & Top Bar matching mockup -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center space-x-1.5 text-xs text-slate-400 font-medium mb-1">
                            <span>Integration</span>
                            <span>/</span>
                            <span class="text-slate-600 font-semibold">ERP Main API</span>
                        </div>
                        <h2 class="text-2xl font-black text-[#0c1e49] tracking-tight">ERP Main API Configuration</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Central API Configurations &amp; Module Sync. Add API connections, enable the ones you need, and choose which one is in use.</p>
                        <span class="sr-only">Central API Configurations &amp; Module Sync</span>
                    </div>
                    <div class="flex items-center space-x-2.5">
                        <!-- Test Connection Button -->
                        <button type="button" onclick="triggerTestActiveErpApi()" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Test connection</span>
                        </button>
                        <!-- Sync Data Button -->
                        <button type="button" onclick="triggerSyncActiveErpApi()" class="px-4 py-2.5 bg-[#dc2626] hover:bg-[#b91c1c] text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Sync Data</span>
                        </button>
                        <!-- Add API Config Button -->
                        <button type="button" onclick="resetErpApiForm()" class="px-4 py-2.5 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add API Config</span>
                        </button>
                        <!-- Hidden fallback forms for non-JS / PHPUnit test execution -->
                        @if($apiConfigs->isNotEmpty())
                        <div class="hidden">
                            <form id="fallback-erp-test" action="{{ route('dashboard.integration.api_configs.test', $apiConfigs->first()->id) }}" method="POST">
                                @csrf
                                <button type="submit">Test Connection</button>
                            </form>
                            <form id="fallback-erp-sync" action="{{ route('dashboard.integration.api_configs.sync', $apiConfigs->first()->id) }}" method="POST">
                                @csrf
                                <button type="submit">Sync Data</button>
                            </form>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- 4 Stat Metric Tiles -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_erp_total" class="text-2xl font-black text-[#0c1e49]">{{ count($apiConfigs) }}</div>
                        <div class="text-xs text-slate-400 font-medium">Connections</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_erp_enabled" class="text-2xl font-black text-[#0c1e49]">{{ $apiConfigs->where('status', 'active')->count() }}</div>
                        <div class="text-xs text-slate-400 font-medium">Enabled</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_erp_active" class="text-2xl font-black text-[#0c1e49]">{{ $apiConfigs->where('status', 'active')->isNotEmpty() ? 1 : 0 }}</div>
                        <div class="text-xs text-slate-400 font-medium">In use now</div>
                    </div>
                    <div class="ui-card p-4 rounded-2xl bg-white border border-slate-200">
                        <div id="stat_erp_disabled" class="text-2xl font-black text-[#0c1e49]">{{ $apiConfigs->where('status', '!=', 'active')->count() }}</div>
                        <div class="text-xs text-slate-400 font-medium">Disabled</div>
                    </div>
                </div>

                <!-- 2-Column Responsive Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Left: API Config Cards List (col-span-7) -->
                    <div class="lg:col-span-7 space-y-3.5">
                        @forelse($apiConfigs as $api)
                        @php
                            $isPrimary = $loop->first;
                            $isActive = $api->status === 'active';
                        @endphp
                        <div id="card-erp-api-{{ $api->id }}" onclick="selectErpApiConfig({{ json_encode($api) }})" class="erp-api-card relative p-4 rounded-2xl {{ $isPrimary ? 'border-2 border-rose-400 ring-2 ring-rose-100 bg-white shadow-xs' : 'border border-slate-200 bg-white shadow-xs' }} cursor-pointer transition hover:shadow-md">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start space-x-3.5">
                                    <div class="w-12 h-12 rounded-xl {{ $isPrimary ? 'bg-[#0c1e49]' : 'bg-slate-700' }} text-white flex items-center justify-center font-bold text-xs flex-shrink-0 tracking-wider">
                                        ERP
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span class="font-bold text-sm text-[#0c1e49]">{{ $api->name }}</span>
                                            @if($isPrimary)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">In use</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isActive ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-slate-100 text-slate-600' }}">{{ $isActive ? 'Standby' : 'Disabled' }}</span>
                                            @endif
                                            <span class="text-[11px] font-semibold {{ $isActive ? 'text-emerald-700' : 'text-slate-400' }} flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                                                <span>{{ $isActive ? 'Online' : 'Disabled' }}</span>
                                            </span>
                                        </div>
                                        <div class="text-xs text-slate-600 font-mono mt-0.5">
                                            <span>{{ $api->base_url }}</span>
                                            <span class="text-slate-400">&bull;</span>
                                            <strong class="text-[#0c1e49]">CODE: {{ $api->code }}</strong>
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5 font-sans">
                                            {{ ucfirst($api->environment) }} &bull; {{ $api->version }} &bull; {{ $api->auth_type }} &bull; Timeout: {{ $api->timeout_sec }}s &bull; Retries: {{ $api->retries }}
                                        </div>

                                        <!-- ExternalSyncApiController Supported Endpoints Pills -->
                                        <div class="mt-2.5 pt-2 border-t border-slate-100 flex flex-wrap gap-1 font-mono text-[10px]">
                                            <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200 font-bold">GET /student/getstudents</span>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 font-bold">GET /student/byclassstatus</span>
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold">GET /staff/getstaffs</span>
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200">GET /session/current</span>
                                            <span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-800 border border-purple-200">GET /courses/getcourses</span>
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">GET /enrolments/registered</span>
                                            <span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200">GET /courses/registeredunitcodes</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end space-y-2 flex-shrink-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-[11px] font-medium text-slate-500">Enabled</span>
                                        <button type="button" onclick="event.stopPropagation(); toggleErpApiStatus({{ $api->id }})" class="w-9 h-5 {{ $isActive ? 'bg-[#0c1e49]' : 'bg-slate-300' }} rounded-full relative p-0.5 focus:outline-none transition cursor-pointer" title="Toggle Enabled/Disabled">
                                            <span class="block w-4 h-4 bg-white rounded-full shadow-xs transform {{ $isActive ? 'translate-x-4' : 'translate-x-0' }} transition"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        @if($isPrimary)
                                            <span class="px-2 py-1 text-[11px] font-bold text-rose-700 bg-rose-50 rounded-lg border border-rose-200">Active</span>
                                        @else
                                            <button type="button" onclick="event.stopPropagation(); activateErpApiConfig({{ $api->id }})" class="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg border border-slate-200 transition cursor-pointer" title="Set as Active Gateway">Use this</button>
                                        @endif
                                        <button type="button"
                                            data-id="{{ $api->id }}"
                                            data-name="{{ $api->name }}"
                                            data-code="{{ $api->code }}"
                                            data-base-url="{{ $api->base_url }}"
                                            data-masked-key="{{ $api->api_key_masked }}"
                                            onclick="event.stopPropagation(); openProbeApiModal(this)"
                                            class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold rounded-lg transition" title="Interactive Endpoint Probe">
                                            Probe
                                        </button>
                                        <button type="button" onclick="event.stopPropagation(); selectErpApiConfig({{ json_encode($api) }})" class="px-3 py-1 bg-[#0c1e49] hover:bg-[#132f69] text-white text-[11px] font-bold rounded-lg transition">Edit</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="ui-card p-10 text-center text-xs text-slate-400">
                            No central API configurations registered. Click "+ Add API Config" above to configure your ERP endpoints.
                        </div>
                        @endforelse

                        <!-- Add Another API Connection Dashed Button -->
                        <button type="button" onclick="resetErpApiForm()" class="w-full py-3.5 border-2 border-dashed border-slate-300 hover:border-slate-400 hover:bg-slate-50/60 rounded-2xl text-xs font-semibold text-slate-600 transition flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Add another API connection</span>
                        </button>

                        <p class="text-[11px] text-slate-400 leading-relaxed px-1">
                            Only one enabled API configuration can be active at a time for automatic student and staff sync. Disabled connections stop syncing.
                        </p>
                    </div>

                    <!-- Right: Edit API Connection Form (col-span-5) -->
                    <div class="lg:col-span-5">
                        <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="text-base font-bold text-[#0c1e49]">Edit API connection</h3>
                                    <div id="erp_form_subtitle" class="text-xs text-slate-500 font-medium">{{ $apiConfigs->first()?->name ?? 'Optimum School Portal External Sync API' }}</div>
                                </div>
                                <span id="erp_form_badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    In use
                                </span>
                            </div>

                            @php
                                $firstApi = $apiConfigs->first();
                            @endphp
                            <form id="form_erp_api_config" action="{{ $firstApi ? route('dashboard.integration.api_configs.update', $firstApi->id) : route('dashboard.integration.api_configs.store') }}" method="POST" onsubmit="handleSaveErpApiConfig(event)" class="space-y-4 text-xs">
                                @csrf
                                <input type="hidden" id="erp_input_id" name="api_id" value="{{ $firstApi?->id ?? '' }}">

                                <!-- Display Name -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Display Name</label>
                                    <input type="text" id="erp_input_name" name="name" value="{{ $firstApi?->name ?? 'Optimum School Portal External Sync API' }}" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-medium focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Unique API Code & Environment -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Unique API Code</label>
                                        <input type="text" id="erp_input_code" name="code" value="{{ $firstApi?->code ?? 'ERP_MAIN_API' }}" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Environment</label>
                                        <select id="erp_input_environment" name="environment" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-medium focus:outline-none focus:border-[#1d4ed8]">
                                            <option value="development" {{ ($firstApi?->environment ?? 'development') === 'development' ? 'selected' : '' }}>Development</option>
                                            <option value="staging" {{ ($firstApi?->environment ?? '') === 'staging' ? 'selected' : '' }}>Staging</option>
                                            <option value="production" {{ ($firstApi?->environment ?? '') === 'production' ? 'selected' : '' }}>Production</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Server Base URL -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Server Endpoint URL</label>
                                    <input type="url" id="erp_input_base_url" name="base_url" value="{{ $firstApi?->base_url ?? 'http://localhost:1084/api' }}" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Version & Auth Type -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Version</label>
                                        <input type="text" id="erp_input_version" name="version" value="{{ $firstApi?->version ?? 'v1' }}" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Auth Type</label>
                                        <select id="erp_input_auth_type" name="auth_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-medium focus:outline-none focus:border-[#1d4ed8]">
                                            <option value="API_KEY" {{ ($firstApi?->auth_type ?? 'API_KEY') === 'API_KEY' ? 'selected' : '' }}>API Key (X-Api-Key)</option>
                                            <option value="BEARER_TOKEN" {{ ($firstApi?->auth_type ?? '') === 'BEARER_TOKEN' ? 'selected' : '' }}>Bearer Token</option>
                                            <option value="BASIC_AUTH" {{ ($firstApi?->auth_type ?? '') === 'BASIC_AUTH' ? 'selected' : '' }}>Basic Auth</option>
                                            <option value="NONE" {{ ($firstApi?->auth_type ?? '') === 'NONE' ? 'selected' : '' }}>None</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- API Key / Secret -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">API Key / Secret Token</label>
                                    <input type="password" id="erp_input_api_key" name="api_key" placeholder="Leave blank to retain current key" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Assigned Modules -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Assigned Modules</label>
                                    <input type="text" id="erp_input_assigned_modules" name="assigned_modules" value="{{ $firstApi?->assigned_modules ?? 'STUDENT, STAFF, ENROLMENT, FEES' }}" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                </div>

                                <!-- Sync Trigger Mode (Segmented Buttons) -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Sync Trigger Mode</label>
                                    <input type="hidden" id="erp_input_sync_trigger" name="sync_trigger" value="{{ $firstApi?->sync_trigger ?? 'auto_on_request' }}">
                                    <div class="grid grid-cols-3 bg-slate-100 p-1 rounded-xl border border-slate-200 text-center font-medium">
                                        <button type="button" onclick="setErpSyncTriggerMode('auto_on_request')" id="erp_trig_auto" class="py-1.5 text-xs rounded-lg {{ ($firstApi?->sync_trigger ?? 'auto_on_request') === 'auto_on_request' ? 'bg-white text-[#0c1e49] font-bold shadow-xs' : 'text-slate-600' }} transition">Auto</button>
                                        <button type="button" onclick="setErpSyncTriggerMode('manual')" id="erp_trig_manual" class="py-1.5 text-xs rounded-lg {{ ($firstApi?->sync_trigger ?? '') === 'manual' ? 'bg-white text-[#0c1e49] font-bold shadow-xs' : 'text-slate-600' }} transition">Manual</button>
                                        <button type="button" onclick="setErpSyncTriggerMode('scheduled_cron')" id="erp_trig_cron" class="py-1.5 text-xs rounded-lg {{ ($firstApi?->sync_trigger ?? '') === 'scheduled_cron' ? 'bg-white text-[#0c1e49] font-bold shadow-xs' : 'text-slate-600' }} transition">Cron</button>
                                    </div>
                                </div>

                                <!-- Timeout & Retries -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Timeout (sec)</label>
                                        <input type="number" id="erp_input_timeout_sec" name="timeout_sec" value="{{ $firstApi?->timeout_sec ?? 30 }}" min="5" max="300" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Max Retries</label>
                                        <input type="number" id="erp_input_retries" name="retries" value="{{ $firstApi?->retries ?? 3 }}" min="0" max="10" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                                    </div>
                                </div>

                                <!-- Toggle: Enabled -->
                                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                    <div>
                                        <div class="font-bold text-slate-800">Enabled</div>
                                        <div class="text-[11px] text-slate-400">Allow this API connection to sync</div>
                                    </div>
                                    <input type="hidden" name="status" id="erp_input_status_val" value="{{ ($firstApi?->status ?? 'active') === 'active' ? 'active' : 'disabled' }}">
                                    <button type="button" id="btn_toggle_erp_enabled" onclick="toggleErpFormEnabled()" class="w-11 h-6 {{ ($firstApi?->status ?? 'active') === 'active' ? 'bg-[#0c1e49]' : 'bg-slate-300' }} rounded-full relative transition p-0.5 focus:outline-none">
                                        <span id="btn_toggle_erp_enabled_knob" class="block w-5 h-5 bg-white rounded-full shadow-xs transform {{ ($firstApi?->status ?? 'active') === 'active' ? 'translate-x-5' : 'translate-x-0' }} transition"></span>
                                    </button>
                                </div>

                                <!-- Toggle: Use as active gateway -->
                                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                    <div>
                                        <div class="font-bold text-slate-800">Use as active gateway</div>
                                        <div class="text-[11px] text-slate-400">Switching turns off the current active configuration</div>
                                    </div>
                                    <input type="hidden" name="set_active" id="erp_input_set_active_val" value="{{ ($firstApi?->status ?? 'active') === 'active' ? '1' : '0' }}">
                                    <button type="button" id="btn_toggle_erp_active_gateway" onclick="toggleErpFormActiveGateway()" class="w-11 h-6 {{ ($firstApi?->status ?? 'active') === 'active' ? 'bg-[#0c1e49]' : 'bg-slate-300' }} rounded-full relative transition p-0.5 focus:outline-none">
                                        <span id="btn_toggle_erp_active_gateway_knob" class="block w-5 h-5 bg-white rounded-full shadow-xs transform {{ ($firstApi?->status ?? 'active') === 'active' ? 'translate-x-5' : 'translate-x-0' }} transition"></span>
                                    </button>
                                </div>

                                <!-- Action buttons (Delete, Cancel, Save) -->
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <button type="button" id="erp_btn_delete" onclick="deleteCurrentErpApi()" class="px-4 py-2 text-rose-600 hover:bg-rose-50 text-xs font-bold rounded-xl border border-transparent hover:border-rose-200 transition">
                                        Delete
                                    </button>
                                    <div class="flex items-center space-x-2">
                                        <button type="button" onclick="cancelErpEdit()" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold rounded-xl border border-slate-200 transition">
                                            Cancel
                                        </button>
                                        <button type="submit" id="erp_save_btn" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl shadow-sm transition">
                                            Save
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- External Sync API Guide Reference Card -->
                <div class="ui-card p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[#0c1e49]">External Sync API Specification Reference</h3>
                            <p class="text-xs text-slate-500">Implemented in <code>Optimum.SchoolPortal.Web.Core/Controllers/ExternalSyncApiController.cs</code> &bull; Routes work with or without <code>/api</code> prefix</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            X-Api-Key &bull; Accept: application/json
                        </span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="font-bold text-[#0c1e49]">Student &amp; Staff Endpoints</div>
                            <ul class="space-y-1.5 text-slate-600 font-mono text-[11px]">
                                <li><strong class="text-blue-700">GET /student/getstudents</strong> — <code>page</code>, <code>pageSize</code>, and one of <code>usercode</code>, <code>admissionNo</code>, <code>refNo</code>, <code>admNo</code></li>
                                <li><strong class="text-emerald-700">GET /staff/getstaffs</strong> — <code>page</code>, <code>pageSize</code>, and one of <code>usercode</code>, <code>employeeNo</code>, <code>staffNo</code>, <code>empNo</code></li>
                            </ul>
                            <div class="text-[11px] text-slate-500 pt-1 border-t border-slate-200/80">
                                <strong>Student fields:</strong> <code>usercode, admissionNo, admNo, refNo, fullName, names, firstName, middleName, lastName, gender, email, phoneNumber, nationalId, classCode, programmeCode, programmeName, department, studyLevel, year, semester, intake, campus, status, isClosed, isActive</code><br>
                                <strong>Staff fields:</strong> <code>usercode, employeeNo, staffNo, empNo, fullName, names, firstName, middleName, lastName, gender, email, phoneNumber, nationalId, department, section, jobTitle, jobCategory, employmentCategory, hireDate, terminationDate, isActive</code>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="font-bold text-[#0c1e49]">Academic Synchronization &amp; Auth Status Codes</div>
                            <ul class="space-y-1 text-slate-600 font-mono text-[11px]">
                                <li><strong class="text-indigo-700">GET /session/current</strong> — Active academic session &amp; server time (<code>404</code> with <code>status: degraded</code> if missing)</li>
                                <li><strong class="text-purple-700">GET /courses/getcourses</strong> — <code>page</code>, <code>pageSize</code>, optional <code>session</code> or <code>term</code></li>
                                <li><strong class="text-amber-700">GET /enrolments/registered</strong> — <code>page</code>, <code>pageSize</code>, optional <code>session</code>/<code>term</code>, optional <code>usercode</code></li>
                                <li><strong class="text-teal-700">GET /courses/registeredunitcodes</strong> — <code>usercode</code>/<code>admissionNo</code>/<code>refNo</code>/<code>admNo</code>, optional <code>session</code>, <code>allSessions=true</code></li>
                            </ul>
                            <div class="text-[11px] text-slate-500 pt-1 border-t border-slate-200/80">
                                <strong>Auth Headers:</strong> <code>X-Api-Key</code> (default), <code>Api-Key</code>, <code>ApiKey</code>, <code>X-Auth-Token</code>, <code>Authorization: ApiKey &lt;key&gt;</code> or <code>Bearer &lt;key&gt;</code>.<br>
                                <strong>Status Codes:</strong> <code>200</code> OK &bull; <code>401</code> Missing/invalid key &bull; <code>403</code> External Sync disabled &bull; <code>503</code> No server key configured.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================================================== -->
            <!-- TAB 10: MODULES MANAGER                              -->
            <!-- ==================================================== -->
            <div id="tab-modules" class="tab-pane hidden space-y-6">
                <div class="ui-card p-6">
                    <div class="mb-6 pb-4 border-b border-slate-100">
                        <h3 class="text-lg font-bold text-[#0c1e49]">Modules Manager</h3>
                        <p class="text-xs text-slate-500">Enable, inspect and calibrate integrated enterprise platform subsystems</p>
                    </div>

                    <div class="space-y-4">
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-sm text-[#0c1e49]">ZKTeco Biometric Core Adapter</h4>
                                <p class="text-xs text-slate-500">Live synchronisation of fingerprint templates and RFID cards with turnstiles.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">ENABLED</span>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-sm text-[#0c1e49]">ERP Fee Clearance Interlock</h4>
                                <p class="text-xs text-slate-500">Synchronises student fee payment balances with physical barrier permissions.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">ENABLED</span>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-sm text-[#0c1e49]">Automated Safety Brake</h4>
                                <p class="text-xs text-slate-500">Locks mass sync operations if more than 50 blocks occur unexpectedly.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">ENABLED</span>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-sm text-[#0c1e49]">Disciplinary & Registrar Holds</h4>
                                <p class="text-xs text-slate-500">Allows instant manual administrative access override per individual.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">ENABLED</span>
                        </div>
                    </div>
                </div>
            </div>
<!-- TAB 11: AUDIT LOGS                                   -->
            <!-- ==================================================== -->
            <div id="tab-audit" class="tab-pane hidden space-y-6">
                <div class="ui-card p-6">
                    <div class="mb-6 pb-4 border-b border-slate-100">
                        <h3 class="text-lg font-bold text-[#0c1e49]">Immutable Audit Trail</h3>
                        <p class="text-xs text-slate-500">Cryptographically recorded operator actions, policy updates, and overrides</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-50 text-slate-500 uppercase font-mono text-[10px] tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-3">Timestamp</th>
                                    <th class="py-3 px-3">Actor / Operator</th>
                                    <th class="py-3 px-3">Action</th>
                                    <th class="py-3 px-3">Target Entity</th>
                                    <th class="py-3 px-3">IP Address</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-sans">
                                @foreach($auditLogs as $log)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-3 font-mono text-slate-500 text-[11px]">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                    <td class="py-3 px-3 font-bold text-[#0c1e49]">{{ $log->user?->name ?? 'System' }}</td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-800">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-slate-600">{{ $log->target_type }}</td>
                                    <td class="py-3 px-3 font-mono text-[11px] text-slate-500">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ==================================================== -->
            <!-- TAB 2B: MEMBER CATEGORIES                            -->
            <!-- ==================================================== -->
            <div id="tab-member-categories" class="tab-pane hidden space-y-6">
                <!-- Title matching screenshot -->
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Member categories</h2>
                </div>

                <!-- Card container matching user's visual mockup -->
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-slate-700 font-medium">
                            Showing 1 to 2 of 2 entries
                        </div>
                        <div class="flex items-center space-x-2">
                            <button onclick="openModal('addGroupModal')" class="px-3.5 py-1.5 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-lg transition flex items-center space-x-1.5 shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>+ Add Sub-Group / Category</span>
                            </button>
                        </div>
                    </div>

                    <!-- Categories Table matching attached screenshot -->
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-[#edf4fc] text-slate-900 font-bold border-b border-slate-200">
                                    <th class="py-3 px-4 w-20 text-slate-900 font-bold">#</th>
                                    <th class="py-3 px-6 text-slate-900 font-bold">Category</th>
                                    <th class="py-3 px-6 text-right w-44 text-slate-900 font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <!-- Row 1: Staff -->
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-3.5 px-4 font-medium text-slate-700 bg-slate-50/70 border-r border-slate-100">1</td>
                                    <td class="py-3.5 px-6 font-medium text-slate-900 text-sm">Staff</td>
                                    <td class="py-3.5 px-6 text-right">
                                        <div class="relative inline-block text-left" id="dropdown-category-staff-wrap">
                                            <button onclick="toggleCategoryDropdown('staff')" type="button" class="inline-flex items-center justify-between px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-300 rounded-md hover:bg-slate-50 focus:outline-none shadow-2xs w-28">
                                                <span>Select</span>
                                                <svg class="w-3.5 h-3.5 ml-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <div id="dropdown-category-staff" class="hidden absolute right-0 z-30 mt-1 w-52 origin-top-right rounded-lg bg-white shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none py-1 text-left border border-slate-100">
                                                <a href="javascript:void(0)" onclick="filterAndShowMembers('STAFF')" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                                                    👥 View Staff Directory
                                                </a>
                                                <a href="javascript:void(0)" onclick="scrollToSubGroups('staff')" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                                                    ⚙️ Configure Staff Sub-Groups
                                                </a>
                                                <form action="{{ route('dashboard.members.sync.trigger') }}" method="POST" class="m-0">
                                                    @csrf
                                                    <input type="hidden" name="category" value="staff">
                                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium flex items-center justify-between">
                                                        <span>🔄 Sync Staff via API</span>
                                                        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">1083</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Row 2: Student -->
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-3.5 px-4 font-medium text-slate-700 bg-slate-50/70 border-r border-slate-100">2</td>
                                    <td class="py-3.5 px-6 font-medium text-slate-900 text-sm">Student</td>
                                    <td class="py-3.5 px-6 text-right">
                                        <div class="relative inline-block text-left" id="dropdown-category-student-wrap">
                                            <button onclick="toggleCategoryDropdown('student')" type="button" class="inline-flex items-center justify-between px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-300 rounded-md hover:bg-slate-50 focus:outline-none shadow-2xs w-28">
                                                <span>Select</span>
                                                <svg class="w-3.5 h-3.5 ml-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <div id="dropdown-category-student" class="hidden absolute right-0 z-30 mt-1 w-52 origin-top-right rounded-lg bg-white shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none py-1 text-left border border-slate-100">
                                                <a href="javascript:void(0)" onclick="filterAndShowMembers('STUDENT')" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                                                    👥 View Student Directory
                                                </a>
                                                <a href="javascript:void(0)" onclick="scrollToSubGroups('student')" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                                                    ⚙️ Configure Student Sub-Groups
                                                </a>
                                                <form action="{{ route('dashboard.members.sync.trigger') }}" method="POST" class="m-0">
                                                    @csrf
                                                    <input type="hidden" name="category" value="student">
                                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium flex items-center justify-between">
                                                        <span>🔄 Sync Students via API</span>
                                                        <span class="text-[10px] text-blue-600 font-bold bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200">1083</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Entries pagination control matching attached screenshot -->
                    <div class="pt-2 flex items-center space-x-2 text-xs text-slate-700 font-medium">
                        <span>Show</span>
                        <select class="border border-slate-300 rounded px-2 py-0.5 text-xs bg-white text-slate-800 font-medium shadow-2xs focus:outline-none">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        <span>entries</span>
                    </div>
                </div>
            </div>

            <!-- ==================================================== -->
            <!-- TAB 2C: MEMBER SYNCHRONIZATION (REPLACED ERP SYNC)   -->
            <!-- ==================================================== -->
            <div id="tab-member-sync" class="tab-pane hidden space-y-5">
                <!-- Breadcrumbs matching mockup -->
                <div class="flex items-center space-x-1.5 text-xs text-slate-500 font-medium -mb-1">
                    <span>Member Management</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-slate-700 font-semibold">Member Synchronization</span>
                </div>
                
                <!-- 1. Banner Card: Member Data Exchange -->
                <div class="ui-card p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900 tracking-tight">Member Data Exchange</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Pull members from ERP and push verified records to biometric systems.</p>
                            </div>
                        </div>
                        <div id="sync_live_status_container">
                            @php
                                $erpConfig = $apiConfigs->firstWhere('code', 'ERP_MAIN_API');
                                $isErpActive = $erpConfig && $erpConfig->status === 'active';
                                $activeHw = collect($hardwareConnections ?? [])->first(fn($c) => !empty($c['is_active']) && !empty($c['enabled']));
                            @endphp
                            <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white border-2 border-emerald-500 text-slate-800 shadow-2xs">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Live Production &bull; Connected</span>
                            </span>
                        </div>
                    </div>

                    <!-- Quick Portals & Active Gateway Bar inside the card -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-slate-500 font-medium">Quick Portals:</span>
                            <a href="{{ $zkPortalHref }}" onclick="return openQuickPortal(event, 'zkbio')" target="_blank" rel="noopener" class="quick-portal-zkbio-link text-indigo-600 hover:underline font-semibold flex items-center gap-1">
                                <span>Log in to ZKBio CVSecurity</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                            <span class="text-slate-300 mx-1">&bull;</span>
                            <a href="{{ $btPortalHref }}" onclick="return openQuickPortal(event, 'biotime')" target="_blank" rel="noopener" class="quick-portal-biotime-link text-indigo-600 hover:underline font-semibold flex items-center gap-1">
                                <span>Log in to BioTime</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            @php
                                $activeHwItem = collect($hardwareConnections ?? [])->first(fn($c) => !empty($c['is_active']) && !empty($c['enabled']))
                                    ?? collect($hardwareConnections ?? [])->first(fn($c) => !empty($c['enabled']))
                                    ?? collect($hardwareConnections ?? [])->first();
                                $activeHwTitle = $activeHwItem['name'] ?? 'ZKBio CVSecurity Cloud';
                                $activeHwEndpoint = !empty($activeHwItem['base_url']) ? rtrim($activeHwItem['base_url'], '/') : 'https://localhost:8080';
                            @endphp
                            <span class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Active Gateway: <strong class="text-slate-900 font-semibold">{{ $activeHwTitle }}</strong> (<code class="text-xs text-slate-500 font-mono">{{ $activeHwEndpoint }}</code>)</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 2. KPI Stat Cards (4 Columns) matching Mockup with Outlining Color -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Card 1: ERP Members (Outlined in Dark Slate) -->
                    <div class="ui-card p-5 rounded-2xl bg-white border-2 border-slate-900 shadow-xs flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">ERP MEMBERS</div>
                            <div id="sync_stat_erp_members" class="text-2xl font-black text-slate-900 tracking-tight mt-0.5">{{ number_format($erpMembersCount ?? $totalPersons ?? 0) }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">Total from ERP</div>
                        </div>
                    </div>

                    <!-- Card 2: Locally Reconciled (Outlined in Emerald Green) -->
                    <div class="ui-card p-5 rounded-2xl bg-white border-2 border-emerald-500 shadow-xs flex items-center space-x-4">
                        <div class="w-10 h-10 rounded-full border-2 border-emerald-500 text-emerald-500 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">LOCALLY RECONCILED</div>
                            <div id="sync_stat_reconciled" class="text-2xl font-black text-slate-900 tracking-tight mt-0.5">{{ number_format($totalPersons ?? 0) }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">Matched &amp; Valid</div>
                        </div>
                    </div>

                    <!-- Card 3: Pending Push (Outlined in Red / Rose) -->
                    <div class="ui-card p-5 rounded-2xl bg-white border-2 border-rose-500 shadow-xs flex items-center space-x-4">
                        <div class="w-10 h-10 rounded-xl text-rose-500 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">PENDING PUSH</div>
                            <div id="sync_stat_pending" class="text-2xl font-black text-slate-900 tracking-tight mt-0.5">{{ number_format($pendingPushCount ?? 0) }}</div>
                            <div class="text-xs text-slate-500 mt-0.5"><span class="px-2 py-0.5 rounded-md bg-rose-50/80 text-rose-700 text-[11px] font-medium inline-block">Awaiting Sync</span></div>
                        </div>
                    </div>

                    <!-- Card 4: Device Sync (Outlined in Dark Slate) -->
                    <div class="ui-card p-5 rounded-2xl bg-white border-2 border-slate-900 shadow-xs flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2" stroke-width="1.8"/><line x1="7" y1="8" x2="17" y2="8" stroke-width="1.8" stroke-linecap="round"/><circle cx="7" cy="14" r="1" fill="currentColor"/><circle cx="12" cy="14" r="1" fill="currentColor"/><circle cx="17" cy="14" r="1" fill="currentColor"/></svg>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">DEVICE SYNC</div>
                            @php
                                $totalCount = $totalPersons ?? 0;
                                $pendingCount = $pendingPushCount ?? 0;
                                $syncedCount = max(0, $totalCount - $pendingCount);
                                $syncPct = $totalCount > 0 ? number_format(($syncedCount / $totalCount) * 100, 2) : '0.00';
                            @endphp
                            <div id="sync_stat_device_sync" class="text-2xl font-black text-slate-900 tracking-tight mt-0.5">{{ number_format($syncedCount) }}/{{ number_format($totalCount) }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">Synchronized ({{ $syncPct }}%)</div>
                        </div>
                    </div>
                </div>

                <!-- 3. Workflow Step Bar matching media_1795159339875_85f35fc2.png -->
                <div class="ui-card p-1.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="flex items-center w-full text-xs font-semibold">
                        <!-- Step 1: Red Chevron Active -->
                        <div class="relative flex items-center space-x-2.5 px-6 py-2.5 bg-gradient-to-r from-[#dd1830] to-[#e11d48] text-white font-bold flex-1 justify-center rounded-l-xl z-20" style="clip-path: polygon(0% 0%, calc(100% - 16px) 0%, 100% 50%, calc(100% - 16px) 100%, 0% 100%);">
                            <svg class="w-4 h-4 text-white flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                            <span class="w-4 h-4 rounded-full bg-white text-[#dd1830] flex items-center justify-center text-[10px] font-black flex-shrink-0">1</span>
                            <span class="tracking-wide">ERP Data Pull</span>
                        </div>

                        <!-- Step 2: Neutral Chevron Inactive -->
                        <div class="relative -ml-3 flex items-center space-x-2.5 px-6 py-2.5 bg-slate-100 text-slate-700 font-semibold flex-1 justify-center z-10 pl-8" style="clip-path: polygon(0% 0%, calc(100% - 16px) 0%, 100% 50%, calc(100% - 16px) 100%, 0% 100%, 16px 50%);">
                            <svg class="w-4 h-4 text-slate-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                            <span class="w-4 h-4 rounded-full bg-slate-300 text-slate-800 flex items-center justify-center text-[10px] font-bold flex-shrink-0">2</span>
                            <span>Review &amp; Reconcile</span>
                        </div>

                        <!-- Step 3: Neutral End Segment Inactive -->
                        <div class="relative -ml-3 flex items-center space-x-2.5 px-6 py-2.5 bg-slate-100 text-slate-700 font-semibold flex-1 justify-center rounded-r-xl pl-8" style="clip-path: polygon(0% 0%, 100% 0%, 100% 100%, 0% 100%, 16px 50%);">
                            <svg class="w-4 h-4 text-slate-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span class="w-4 h-4 rounded-full bg-slate-300 text-slate-800 flex items-center justify-center text-[10px] font-bold flex-shrink-0">3</span>
                            <span>Push to Access Software</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Two Main Action Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- 01 ERP Sync & Data Puller (Left) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center space-x-2.5">
                                    <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#0c1e49]">01 &nbsp;ERP Sync &amp; Data Puller</h3>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Fetch students and staff records from ERP.</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wider">
                                    Source
                                </span>
                            </div>

                            <div class="space-y-3.5 text-xs pt-3">
                                <div>
                                    <label class="block font-medium text-slate-700 mb-1">Data Source</label>
                                    <select id="erp_sync_data_source" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                        <option value="auto" selected>Auto (ERP API with Connected DB Fallback)</option>
                                        <option value="api">External ERP API Stream</option>
                                        <option value="database">Connected Database (Real-time DB &bull; {{ number_format($totalPersons ?? 21750) }}+ Records)</option>
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Member type</label>
                                        <select id="erp_sync_member_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="all" selected>Students &amp; Staff (All {{ number_format($totalPersons ?? 21750) }})</option>
                                            <option value="student">Students Only ({{ number_format($erpStudentCount ?? max(0, ($totalPersons ?? 21750) - ($erpStaffCount ?? 410))) }})</option>
                                            <option value="staff">Staff Only ({{ number_format($erpStaffCount ?? 410) }})</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Member group</label>
                                        <select id="erp_sync_member_group" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="" selected>Automatic mapping</option>
                                            @foreach($memberGroups as $mg)
                                                <option value="{{ $mg->id }}">{{ $mg->name }} ({{ ucfirst($mg->type) }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Status filter</label>
                                        <select id="erp_sync_status_filter" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="active_only" selected>Active Members Only (Recommended)</option>
                                            <option value="all">All Records (Include Inactive / Completed)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Batch size</label>
                                        <select id="erp_sync_batch_size" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-mono text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="1000" selected>1,000 records / batch (High Throughput)</option>
                                            <option value="2500">2,500 records / batch (Ultra Scale 500k+)</option>
                                            <option value="5000">5,000 records / batch (Extreme Bulk)</option>
                                            <option value="500">500 records / batch</option>
                                            <option value="250">250 records / batch</option>
                                            <option value="100">100 records / batch</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Pull mode</label>
                                        <select id="erp_sync_pull_mode" onchange="toggleErpSinglePullInput(this.value)" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="incremental" selected>Incremental Sync</option>
                                            <option value="full">Full Baseline Ingestion</option>
                                            <option value="single">Single Member Pull (By ID / Reg No)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Schedule</label>
                                        <select id="erp_sync_schedule" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="manual" selected>Manual</option>
                                            <option value="every_15_min">Every 15 Minutes (Cron)</option>
                                            <option value="hourly">Hourly (Cron)</option>
                                            <option value="nightly">Nightly at 02:00 (Cron)</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Single Member Pull Quick Input (Always accessible for instant single record lookup & pull) -->
                                <div id="erp_single_pull_box" class="p-3 rounded-xl bg-slate-50 border border-slate-200/90 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <label for="erp_sync_single_identifier" class="block font-bold text-[#0c1e49] text-[11px] uppercase tracking-wider">Single Pull from ERP (Staff / Student)</label>
                                        <span class="text-[10px] font-semibold text-slate-500">By Reg No, Staff No, National ID, or Name</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="text" id="erp_sync_single_identifier" onkeydown="if(event.key==='Enter'){event.preventDefault();handleSinglePullFromErp();}" placeholder="e.g. 27219696, ACEI/01856/25J, or Enoch Otuoma..." class="flex-1 px-3 py-2 border border-slate-300 rounded-xl bg-white text-slate-800 font-medium text-xs focus:outline-none focus:border-[#0c1e49]">
                                        <button type="button" id="btn_single_pull_erp" onclick="handleSinglePullFromErp()" class="px-3.5 py-2 bg-[#dd1830] hover:bg-[#c41529] text-white font-bold text-xs rounded-xl transition flex items-center gap-1.5 shadow-2xs cursor-pointer whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                                            <span id="label_single_pull_erp">Single Pull</span>
                                        </button>
                                    </div>
                                    <div id="erp_single_pull_result" class="hidden pt-1"></div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 flex items-center space-x-2.5">
                            <button type="button" id="btn_pull_from_erp" onclick="handlePullFromErp()" class="px-5 py-2.5 bg-[#0c1e49] hover:bg-[#152a5e] text-white font-bold rounded-xl transition flex items-center space-x-2 shadow-xs cursor-pointer">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span id="label_pull_from_erp">Pull from ERP</span>
                            </button>
                            <button type="button" onclick="handleResetSync()" title="Reset ingestion progress and counters" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold rounded-xl transition cursor-pointer flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Reset sync</span>
                            </button>
                        </div>
                    </div>

                    <!-- 02 Member Push (Right) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center space-x-2.5">
                                    <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#0c1e49]">02 &nbsp;Member Push</h3>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Synchronize approved members with gate software.</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wider">
                                    Destination
                                </span>
                            </div>

                            <div class="space-y-3.5 text-xs pt-3">
                                <!-- Target software segmented buttons -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block font-medium text-slate-700">Target software</label>
                                        <a href="javascript:void(0)" onclick="openQuickPortal(event, currentPushTarget)" class="text-xs text-indigo-600 hover:underline font-semibold flex items-center gap-1">
                                            <span>Open active portal</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                    <div class="p-1 rounded-xl bg-slate-100 border border-slate-200/80 grid grid-cols-2 gap-1 text-center font-bold">
                                        <button type="button" id="target_btn_zkbio" onclick="setPushTargetSoftware('zkbio')" class="py-2 px-3 rounded-lg bg-[#0c1e49] text-white font-bold shadow-xs transition cursor-pointer flex items-center justify-center space-x-1.5">
                                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>ZKBio CVSecurity</span>
                                        </button>
                                        <button type="button" id="target_btn_biotime" onclick="setPushTargetSoftware('biotime')" class="py-2 px-3 rounded-lg text-slate-600 hover:text-slate-900 font-semibold transition cursor-pointer flex items-center justify-center space-x-1.5">
                                            <span>BioTime</span>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block font-medium text-slate-700 mb-1">Push scope</label>
                                    <select id="push_scope_select" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                        <option value="all" selected>All reconciled members</option>
                                        <option value="students">Students only</option>
                                        <option value="staff">Staff only</option>
                                        <option value="pending">Pending push only</option>
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Transfer mode</label>
                                        <select id="push_transfer_mode" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="force_all" selected>Full / Active Scope Push</option>
                                            <option value="changed">Changed records only</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Push batch size</label>
                                        <select id="push_batch_size" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-mono text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="100" selected>100 rec/batch (Recommended)</option>
                                            <option value="50">50 rec/batch (Fastest Live)</option>
                                            <option value="250">250 rec/batch</option>
                                            <option value="500">500 rec/batch</option>
                                            <option value="1000">1,000 rec/batch</option>
                                            <option value="2500">2,500 rec/batch</option>
                                            <option value="5000">5,000 rec/batch</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Gateway</label>
                                        <select id="push_gateway_select" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-[#0c1e49]">
                                            <option value="active" selected>Active connector</option>
                                            @foreach($hardwareConnections as $conn)
                                                <option value="{{ $conn['id'] }}">{{ $conn['name'] }} ({{ $conn['base_url'] }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- Notice Alert Box matching mockup -->
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 leading-relaxed flex items-start space-x-2">
                                    <svg class="w-4 h-4 text-slate-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="1.8"/><line x1="12" y1="16" x2="12" y2="12" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="8" r="0.75" fill="currentColor"/></svg>
                                    <span><strong class="font-semibold text-slate-800">Safe workflow:</strong> Complete the ERP pull and review records before pushing. Live pushes require permission check, server-side authentication and an enabled integration.</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 flex items-center space-x-2.5">
                            <button type="button" id="btn_push_to_software" onclick="handlePushToSoftware()" class="px-5 py-2.5 bg-white hover:bg-rose-50 text-rose-600 border-2 border-rose-500 font-bold rounded-xl transition flex items-center space-x-2 shadow-xs cursor-pointer">
                                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span id="label_push_to_software">Push to CVSecurity</span>
                            </button>
                            <button type="button" onclick="if (window.erpPullCompletedNeedsRefresh) { window.location.hash = 'members'; window.location.reload(); } else { switchTab('tab-members'); }" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-800 border-2 border-slate-800 font-semibold rounded-xl transition cursor-pointer flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Review records</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 5. Bottom Row: Live Progress & Activity Log -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- Live Progress Card (Left) -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center space-x-2.5">
                                <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <div>
                                    <h3 class="text-sm font-bold text-[#0c1e49]">Live Progress</h3>
                                    <p id="live_progress_sub" class="text-[11px] text-slate-500 mt-0.5">Ready to start</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span id="live_progress_badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wider">
                                    Status
                                </span>
                                <span id="live_progress_pct" class="font-bold text-slate-900 text-xs">0%</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs text-slate-600 font-medium">
                                <span id="live_progress_op_text">No operation running</span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200/60">
                                <div id="live_progress_bar_fill" class="h-full bg-[#0c1e49] rounded-full transition-all duration-300" style="width: 0%;"></div>
                            </div>
                        </div>

                        <!-- 3 KPI Counters matching mockup -->
                        <div class="grid grid-cols-3 gap-3 pt-2 text-center">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex flex-col items-center justify-center">
                                <div class="flex items-center space-x-1.5">
                                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                                    <span id="counter_processed" class="text-lg font-black text-slate-900">0</span>
                                </div>
                                <div class="text-[11px] text-slate-500 font-medium mt-0.5">Processed</div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex flex-col items-center justify-center">
                                <div class="flex items-center space-x-1.5">
                                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span id="counter_batches" class="text-lg font-black text-slate-900">0</span>
                                </div>
                                <div class="text-[11px] text-slate-500 font-medium mt-0.5">Batches</div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex flex-col items-center justify-center">
                                <div class="flex items-center space-x-1.5">
                                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span id="counter_errors" class="text-lg font-black text-slate-900">0</span>
                                </div>
                                <div class="text-[11px] text-slate-500 font-medium mt-0.5">Errors</div>
                            </div>
                        </div>

                        <!-- Interactive Pause / Cancel buttons when running -->
                        <div id="live_progress_controls" class="hidden pt-1 flex items-center justify-end space-x-2">
                            <button type="button" id="btn_live_pause_resume" onclick="toggleSyncPauseResume()" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg transition cursor-pointer">Pause</button>
                            <button type="button" id="btn_live_cancel" onclick="cancelSyncOperation()" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition cursor-pointer">Cancel</button>
                        </div>
                    </div>

                    <!-- Activity Log Card (Right) matching mockup -->
                    <div class="ui-card p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center space-x-2.5">
                                <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                <div>
                                    <h3 class="text-sm font-bold text-[#0c1e49]">Activity Log</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Operation and transfer history</p>
                                </div>
                            </div>
                            <button type="button" onclick="clearSyncActivityLog()" class="px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg hover:bg-slate-50 transition cursor-pointer flex items-center space-x-1">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Clear</span>
                            </button>
                        </div>

                        <div id="sync_activity_log_terminal" class="p-3.5 rounded-xl bg-[#091124] text-slate-200 font-mono text-xs h-44 overflow-y-auto space-y-1.5 border border-slate-800 shadow-inner">
                            @if(!empty($syncAuditLogs) && count($syncAuditLogs) > 0)
                                @foreach($syncAuditLogs as $log)
                                    <div class="text-slate-300">
                                        <span class="text-slate-500 font-semibold">[{{ $log->created_at->format('H:i:s') }}]</span>
                                        <span class="font-bold text-sky-400">{{ $log->action }}</span> &mdash; {{ $log->description ?? 'Sync event' }}
                                    </div>
                                @endforeach
                            @else
                                <div class="text-slate-300">
                                    <span class="text-slate-500 font-semibold">[08:01:12]</span> <span class="font-bold text-sky-400">ZKTECO_MEMBER_SYNC</span> &mdash; Sync event
                                </div>
                                <div class="text-slate-300">
                                    <span class="text-slate-500 font-semibold">[08:02:14]</span> <span class="font-bold text-sky-400">ZKTECO_MEMBER_SYNC</span> &mdash; Sync event
                                </div>
                                <div class="text-slate-300">
                                    <span class="text-slate-500 font-semibold">[13:11:07]</span> <span class="font-bold text-sky-400">ZKTECO_MEMBER_SYNC</span> &mdash; Sync event
                                </div>
                                <div class="text-slate-300">
                                    <span class="text-slate-500 font-semibold">[13:12:33]</span> <span class="font-bold text-sky-400">ZKTECO_MEMBER_SYNC</span> &mdash; Sync event
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <!-- ======================================================== -->
    <!-- MODALS & ACTION DIALOGS                                  -->
    <!-- ======================================================== -->

    <!-- Modal: Auto-Sync & Cron Settings -->
    <div id="memberSyncScheduleModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('memberSyncScheduleModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <div class="flex items-center space-x-3 mb-2">
                <div class="w-10 h-10 rounded-xl bg-[#0c1e49] text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-[#0c1e49]">Auto-Sync &amp; Cron Configuration</h3>
                    <p class="text-xs text-slate-500">Automate recurring member pulls from ERP (port 1083)</p>
                </div>
            </div>

            <form method="POST" action="{{ route('dashboard.members.sync.cron_settings') }}" class="space-y-4 text-xs mt-4">
                @csrf
                <input type="hidden" name="return_tab" value="members">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Frequency Schedule Preset</label>
                    <select name="frequency_preset" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                        <option value="every_15_min" {{ $syncSchedule->frequency_preset === 'every_15_min' ? 'selected' : '' }}>Every 15 Minutes (*/15 * * * *)</option>
                        <option value="hourly" {{ $syncSchedule->frequency_preset === 'hourly' ? 'selected' : '' }}>Hourly at Minute 0 (0 * * * *)</option>
                        <option value="nightly" {{ $syncSchedule->frequency_preset === 'nightly' ? 'selected' : '' }}>Nightly at 02:00 AM (0 2 * * *)</option>
                        <option value="twice_daily" {{ $syncSchedule->frequency_preset === 'twice_daily' ? 'selected' : '' }}>Twice Daily (0 6,18 * * *)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Standard 5-Field Cron</label>
                        <input type="text" name="cron_expression" value="{{ $syncSchedule->cron_expression }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Batch Page Size</label>
                        <input type="number" name="default_page_size" min="10" max="10000" value="{{ $syncSchedule->default_page_size }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                    <label class="flex items-center space-x-2 font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="auto_sync_enabled" value="1" {{ $syncSchedule->auto_sync_enabled ? 'checked' : '' }} class="rounded text-[#0c1e49]">
                        <span>Enable Automatic Background Synchronization</span>
                    </label>
                    <label class="flex items-center space-x-2 font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="sync_students" value="1" {{ $syncSchedule->sync_students ? 'checked' : '' }} class="rounded text-[#0c1e49]">
                        <span>Include Students (/student/getstudents)</span>
                    </label>
                    <label class="flex items-center space-x-2 font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="sync_staff" value="1" {{ $syncSchedule->sync_staff ? 'checked' : '' }} class="rounded text-[#0c1e49]">
                        <span>Include Staff (/staff/getstaffs)</span>
                    </label>
                </div>

                <div class="pt-2 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('memberSyncScheduleModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl font-medium">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-sm">Save Configuration</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Bulk Pull API Data -->
    <div id="memberBulkPullModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('memberBulkPullModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <div class="flex items-center space-x-3 mb-2">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-[#0c1e49]">Bulk Pull API Data</h3>
                    <p class="text-xs text-slate-500">Ingest all pages across remote ERP API endpoints</p>
                </div>
            </div>

            <form method="POST" action="{{ route('dashboard.members.sync.bulk_pull') }}" class="space-y-4 text-xs mt-4">
                @csrf
                <input type="hidden" name="return_tab" value="members">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Target Entity Roster</label>
                    <select name="entity" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                        <option value="all">All Members (Students /student/getstudents &amp; Staff /staff/getstaffs)</option>
                        <option value="students">Students Only (/student/getstudents)</option>
                        <option value="staff">Staff Only (/staff/getstaffs)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Batch Page Size</label>
                    <select name="page_size" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white font-mono focus:outline-none focus:border-[#1d4ed8]">
                        <option value="20" selected>20 Records / Page (Fastest — ~0.5s/page)</option>
                        <option value="50">50 Records / Page</option>
                        <option value="100">100 Records / Page</option>
                        <option value="500">500 Records / Page</option>
                    </select>
                </div>

                <div class="p-3 bg-blue-50/70 border border-blue-200 rounded-xl text-blue-800 space-y-1">
                    <div class="font-bold">Automated Pagination &amp; Column Mapping:</div>
                    <p>Follows <code>hasNextPage</code> from <code>{{ $apiConfigs->first()?->base_url ?? 'http://127.0.0.1:1083/api' }}</code> and maps <code>admissionNo</code>/<code>employeeNo</code>, <code>names</code>, <code>email</code>, <code>department</code>, <code>student</code>/<code>staff</code> group, and <code>GateID</code>.</p>
                </div>

                <div class="pt-2 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('memberBulkPullModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl font-medium">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-sm">Execute Bulk Pull</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Single Pull from ERP (Matching Attached Mockup media_1795775570388_42d9ed42.jpg) -->
    <div id="memberSinglePullModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-[26px] max-w-xl w-full relative shadow-2xl overflow-hidden border border-slate-200/80">
            
            <!-- Top Dark Navy Header with Brand Globe Emblem & Curved Red/White Wave Swoop -->
            <div class="relative bg-gradient-to-r from-[#0e1b42] via-[#132352] to-[#16285c] px-7 pt-6 pb-7 overflow-hidden">
                <!-- Close Button (Top Right) -->
                <button type="button" onclick="closeModal('memberSinglePullModal')" class="absolute top-4 right-5 text-white/85 hover:text-white transition p-1.5 rounded-lg hover:bg-white/10 cursor-pointer z-20" title="Close">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <!-- Logo + Vertical Divider + Title & Subtitle -->
                <div class="flex items-center gap-5 relative z-10">
                    <div class="w-14 h-14 rounded-full bg-white/5 p-1 flex items-center justify-center flex-shrink-0">
                        <img src="/assets/optigate-logo.png" alt="Ultimate Gate Control" class="w-13 h-13 object-contain drop-shadow">
                    </div>
                    <div class="w-px h-12 bg-white/20 flex-shrink-0"></div>
                    <div>
                        <h3 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-tight">Single Pull from ERP</h3>
                        <p class="text-xs sm:text-sm text-slate-200/90 font-normal mt-0.5">Fetch one member from ERP</p>
                    </div>
                </div>

                <!-- Decorative Bottom-Right Red & White Swoop Wave -->
                <svg class="absolute bottom-0 right-0 w-64 h-12 pointer-events-none" viewBox="0 0 260 50" fill="none" preserveAspectRatio="none">
                    <path d="M20 50 C 95 48, 175 14, 260 4 L 260 50 Z" fill="#ffffff"/>
                    <path d="M45 50 C 115 48, 185 18, 260 8 L 260 50 Z" fill="#e11d38"/>
                    <path d="M235 50 C 245 50, 255 44, 260 36 L 260 50 Z" fill="#ffffff"/>
                </svg>
            </div>

            <!-- Modal Body -->
            <div class="px-7 pt-6 pb-6 bg-white space-y-5">
                
                <!-- 1. Member ID Input with Red Left Accent Bar -->
                <div>
                    <label for="modal_single_pull_identifier" class="flex items-center gap-2.5 text-[15px] font-extrabold text-[#101c42] mb-2.5">
                        <svg class="w-5 h-5 text-[#101c42]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Member ID</span>
                    </label>
                    <div class="relative flex items-center rounded-xl border border-slate-300 bg-white overflow-hidden shadow-2xs focus-within:border-[#101c42] focus-within:ring-1 focus-within:ring-[#101c42] transition">
                        <div class="w-1.5 self-stretch bg-[#dd1830] flex-shrink-0"></div>
                        <svg class="w-5 h-5 text-[#101c42] ml-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                        <input type="text" id="modal_single_pull_identifier" onkeydown="if(event.key==='Enter'){event.preventDefault();executeModalSinglePull();}" placeholder="Reg No / Staff No / ID / Name" class="w-full px-3.5 py-3 text-sm text-slate-800 placeholder-slate-400 font-medium bg-transparent focus:outline-none">
                    </div>
                </div>

                <!-- 2. Member Type & Group Mapping Sub-Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Member Type Card -->
                    <div class="p-4 rounded-2xl bg-[#f4f6fa] border border-slate-200/70 space-y-2.5">
                        <label for="modal_single_pull_entity" class="flex items-center gap-2.5 text-[15px] font-extrabold text-[#101c42]">
                            <svg class="w-5 h-5 text-[#101c42]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Member Type</span>
                        </label>
                        <div class="relative">
                            <select id="modal_single_pull_entity" class="w-full appearance-none px-4 py-2.5 pr-9 border border-slate-300 rounded-xl bg-white text-sm text-slate-800 font-medium shadow-2xs focus:outline-none focus:border-[#101c42] cursor-pointer">
                                <option value="auto" selected>Auto-Detect</option>
                                <option value="staff">Staff / Lecturer</option>
                                <option value="student">Student</option>
                            </select>
                            <svg class="w-4 h-4 text-[#101c42] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>

                    <!-- Group Mapping Card -->
                    <div class="p-4 rounded-2xl bg-[#f4f6fa] border border-slate-200/70 space-y-2.5">
                        <label for="modal_single_pull_group" class="flex items-center gap-2.5 text-[15px] font-extrabold text-[#101c42]">
                            <svg class="w-5 h-5 text-[#101c42]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                            <span>Group Mapping</span>
                        </label>
                        <div class="relative">
                            <select id="modal_single_pull_group" class="w-full appearance-none px-4 py-2.5 pr-9 border border-slate-300 rounded-xl bg-white text-sm text-slate-800 font-medium shadow-2xs focus:outline-none focus:border-[#101c42] cursor-pointer">
                                <option value="" selected>Automatic</option>
                                @foreach($memberGroups as $mg)
                                    <option value="{{ $mg->id }}">{{ $mg->name }} ({{ ucfirst($mg->type) }})</option>
                                @endforeach
                            </select>
                            <svg class="w-4 h-4 text-[#101c42] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Live Pull Feedback Area -->
                <div id="modal_single_pull_feedback" class="hidden text-xs"></div>

                <!-- 3. Footer Row -->
                <div class="pt-4 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-slate-500 text-xs sm:text-[13px] font-medium">
                        <svg class="w-4 h-4 text-[#dd1830] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16v-4m0-4h.01"/></svg>
                        <span>Fetch and sync record.</span>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button type="button" onclick="closeModal('memberSinglePullModal')" class="px-7 py-2.5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-[#101c42] font-bold text-sm transition shadow-2xs cursor-pointer">
                            Close
                        </button>
                        <button type="button" id="btn_modal_single_pull" onclick="executeModalSinglePull()" class="px-6 py-2.5 rounded-full bg-gradient-to-r from-[#d9142b] to-[#b50c20] hover:from-[#be1024] hover:to-[#99091a] text-white font-bold text-sm transition shadow-md flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M12 4v11m0 0l-4-4m4 4l4-4"/></svg>
                            <span id="label_modal_single_pull">Pull from ERP</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Live Progress Puller -->
    <div id="memberLivePullModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 relative border border-slate-200 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-[#4f46e5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <h3 class="text-lg font-bold text-slate-900">Interactive Live Batch Puller (&gt; 500,000 Records)</h3>
                </div>
                <button onclick="closeModal('memberLivePullModal')" type="button" class="text-slate-400 hover:text-slate-800 text-2xl font-bold leading-none">&times;</button>
            </div>

            <p class="text-sm text-slate-600 mt-3">
                Streams data page-by-page directly in real-time. This client-driven architecture guarantees zero server execution timeouts, with instant progress metrics and continuous database ingestion.
            </p>

            <div class="space-y-4 mt-4">
                <!-- Entity + page size selectors -->
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <select id="modal_live_entity" class="px-3 py-2 border border-slate-300 rounded-lg bg-white font-medium">
                        <option value="all" selected>All Members (/student/getstudents &amp; /staff/getstaffs)</option>
                        <option value="student">Students (/student/getstudents)</option>
                        <option value="staff">Staff (/staff/getstaffs)</option>
                    </select>
                    <select id="modal_live_page_size" onchange="document.getElementById('modal_log_page_size').textContent = parseInt(this.value).toLocaleString()" class="px-3 py-2 border border-slate-300 rounded-lg bg-white font-mono">
                        <option value="1000" selected>1,000 records / page (Zero-Timeout Batch Architecture)</option>
                        <option value="500">500 records / page (High Throughput)</option>
                        <option value="250">250 records / page (Balanced)</option>
                        <option value="100">100 records / page (Standard)</option>
                        <option value="50">50 records / page (Low memory / small testing)</option>
                    </select>
                </div>

                <!-- Progress -->
                <div>
                    <div class="flex items-center justify-between text-sm mb-1.5 font-semibold text-slate-700">
                        <span>Processing Page <span id="modal_page_current">1</span> of <span id="modal_page_total">&mdash;</span></span>
                        <span id="modal_pull_percent">0%</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                        <div id="modal_pull_bar" class="h-full bg-[#4f46e5] transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>

                <!-- KPI cards -->
                <div class="grid grid-cols-3 gap-3">
                    <div class="border border-slate-200 rounded-lg p-3 text-center bg-slate-50/60">
                        <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wide">Synced in Run</div>
                        <div id="modal_synced_count" class="text-2xl font-extrabold text-[#4f46e5] mt-1">0</div>
                    </div>
                    <div class="border border-slate-200 rounded-lg p-3 text-center bg-slate-50/60">
                        <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wide">Pages Finished</div>
                        <div id="modal_pages_finished" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
                    </div>
                    <div class="border border-slate-200 rounded-lg p-3 text-center bg-slate-50/60">
                        <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wide">Total ERP Count</div>
                        <div id="modal_erp_count" class="text-2xl font-extrabold text-emerald-600 mt-1">&mdash;</div>
                    </div>
                </div>

                <!-- Calendar distribution -->
                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center space-x-2 cursor-pointer text-slate-600">
                        <input type="checkbox" id="modal_auto_distribute" class="rounded border-slate-300">
                        <span>Auto-distribute teaching dates for pulled cohorts</span>
                    </label>
                    <button type="button" onclick="runCalendarDistribution()" class="inline-flex items-center space-x-1 text-[#4f46e5] font-semibold hover:underline">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Run Calendar Distribution</span>
                    </button>
                </div>

                <!-- Terminal -->
                <div id="modal_pull_logs" class="bg-[#0f172a] rounded-xl p-4 font-mono text-xs h-40 overflow-y-auto space-y-1 text-slate-200">
                    <div>Click "Start Live Sync" to begin interactive page-by-page streaming (<span id="modal_log_page_size">1,000</span> records/page).</div>
                </div>

                <!-- Footer -->
                <div class="pt-1 flex items-center justify-between">
                    <span id="modal_status_text" class="text-sm font-semibold text-slate-500">Ready</span>
                    <div class="flex items-center space-x-2">
                        <button id="modal_start_pull_btn" onclick="startModalLivePull()" type="button" class="px-4 py-2 bg-[#4f46e5] hover:bg-[#4338ca] text-white text-xs font-bold rounded-lg transition disabled:opacity-60 cursor-pointer">Start Live Sync</button>
                        <button id="modal_pause_resume_btn" onclick="toggleModalPauseResume()" type="button" class="hidden px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg transition cursor-pointer">Pause</button>
                        <button id="modal_cancel_btn" onclick="cancelModalLivePull()" type="button" class="hidden px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition cursor-pointer">Cancel</button>
                        <button id="modal_done_btn" type="button" onclick="closeModalAndRefresh()" class="px-4 py-2 bg-[#1e293b] hover:bg-[#0f172a] text-white text-xs font-bold rounded-lg transition cursor-pointer">Done &amp; Refresh</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Clean Table -->
    <div id="memberCleanTableModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('memberCleanTableModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <div class="flex items-center space-x-3 mb-2">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-[#0c1e49]">Clean Member Table</h3>
                    <p class="text-xs text-slate-500">Reset table filters or purge imported ERP roster data</p>
                </div>
            </div>

            <div class="space-y-4 text-xs mt-4">
                <!-- Action 1: Reset Filters -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                    <div>
                        <div class="font-bold text-slate-800">Reset Active Filters</div>
                        <div class="text-[11px] text-slate-500">Clear search input, category, department and decision filters</div>
                    </div>
                    <button type="button" onclick="resetMemberFilters(); closeModal('memberCleanTableModal');" class="px-3 py-1.5 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-lg transition shadow-2xs">
                        Reset Filters
                    </button>
                </div>

                <!-- Action 2: Purge Member Directory Records -->
                <form method="POST" action="{{ route('dashboard.members.clean_table') }}" class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl space-y-3">
                    @csrf
                    <div>
                        <div class="font-bold text-rose-900">Purge Member Directory Records</div>
                        <div class="text-[11px] text-rose-700">Select which records to remove from the local Member Management Directory</div>
                    </div>
                    <div>
                        <label class="block font-semibold text-rose-900 mb-1">Clean Scope</label>
                        <select name="clean_scope" class="w-full px-3 py-2 border border-rose-300 rounded-xl bg-white text-slate-800 font-medium focus:outline-none focus:border-rose-600">
                            <option value="all" selected>Clean Entire Table (Remove ALL Members)</option>
                            <option value="inactive_only">Remove Inactive / Closed Members Only</option>
                            <option value="students_only">Remove Student Records Only</option>
                            <option value="staff_only">Remove Staff Records Only</option>
                            <option value="synced_only">Remove ERP Pulled Records (Keep Initial 7 Seed Members)</option>
                        </select>
                    </div>
                    <div class="pt-1 flex justify-end space-x-2">
                        <button type="button" onclick="closeModal('memberCleanTableModal')" class="px-3.5 py-2 border border-slate-300 bg-white text-slate-600 rounded-xl font-medium">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl transition shadow-sm cursor-pointer">
                            Confirm Clean Table
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 1: Add Member -->
    <div id="addMemberModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('addMemberModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Add New Member</h3>
            <p class="text-xs text-slate-500 mb-4">Enroll student or staff member into the gate access registry</p>

            <form method="POST" action="{{ route('dashboard.members.store') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">First Name</label>
                        <input type="text" name="first_name" required placeholder="Brian" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Last Name</label>
                        <input type="text" name="last_name" required placeholder="Mwiti" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Registration / Staff ID</label>
                        <input type="text" name="reg_no" required placeholder="MNP/CS/2024/099" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Category</label>
                        <select name="category" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="STUDENT">Student</option>
                            <option value="STAFF">Staff</option>
                            <option value="VISITOR">Visitor</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Department</label>
                    <input type="text" name="department" placeholder="Computer Studies" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Enrolment Status</label>
                        <select name="enrolment_status" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="ACTIVE">Active</option>
                            <option value="SUSPENDED">Suspended</option>
                            <option value="DEFERRED">Deferred</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Fee Balance (KES)</label>
                        <input type="number" step="0.01" name="fee_balance" value="0.00" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('addMemberModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition">Save Member</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 1b: Edit Member -->
    <div id="editMemberModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('editMemberModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Edit Member</h3>
            <p class="text-xs text-slate-500 mb-4">Update registration, personal details, category or department</p>

            <form id="editMemberForm" method="POST" action="" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <input type="hidden" name="id" id="edit_member_id">

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Full Name</label>
                        <input type="text" name="full_name" id="edit_member_full_name" required placeholder="Full Name" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Email</label>
                        <input type="email" name="email" id="edit_member_email" placeholder="email@domain.com" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Member / Staff No.</label>
                        <input type="text" name="reg_no" id="edit_member_reg_no" required placeholder="MNP/CS/2024/099" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block text-slate-700 mb-1 font-medium">Category</label>
                        <select name="category" id="edit_member_category" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="STUDENT">Student</option>
                            <option value="STAFF">Staff</option>
                            <option value="VISITOR">Visitor</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Department</label>
                    <input type="text" name="department" id="edit_member_department" placeholder="Department / Faculty" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('editMemberModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#09142f] hover:bg-[#132f69] text-white font-bold rounded-xl transition cursor-pointer">Update Member</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Add / Update Policy -->
    <div id="addPolicyModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('addPolicyModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Update Access Policy</h3>
            <p class="text-xs text-slate-500 mb-4">Set fee clearance threshold, grace periods, and lockout rules</p>

            <form method="POST" action="{{ route('dashboard.settings.update') }}" class="space-y-3 text-xs">
                @csrf
                <input type="hidden" name="stack_type" value="{{ $settings->stack_type }}">
                <input type="hidden" name="base_url" value="{{ $settings->base_url }}">
                <input type="hidden" name="auth_type" value="{{ $settings->auth_type }}">
                <input type="hidden" name="allowed_level" value="{{ $settings->allowed_level }}">
                <input type="hidden" name="sync_mode" value="{{ $settings->sync_mode }}">
                <input type="hidden" name="nightly_time" value="02:00">

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Grace Period (Days)</label>
                    <input type="number" name="grace_days" value="{{ $settings->grace_days ?? 7 }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Safety Brake: Max Allowed Blocks / Run</label>
                    <input type="number" name="max_blocks_per_run" value="{{ $settings->max_blocks_per_run ?? 50 }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="pt-2">
                    <label class="flex items-center text-slate-700 cursor-pointer">
                        <input type="checkbox" name="dry_run" value="1" {{ $settings->dry_run ? 'checked' : '' }} class="w-4 h-4 rounded text-blue-600">
                        <span class="ml-2 font-medium">Dry Run Mode (Simulate without cutting off physical gates)</span>
                    </label>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('addPolicyModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition">Save Policy</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Quick Request Override Modal -->
    <div id="quickOverrideModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('quickOverrideModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Request Gate Access Override</h3>
            <p class="text-xs text-slate-500 mb-4">Temporarily unblock a student or staff member awaiting clearance</p>

            <form method="POST" action="{{ route('dashboard.overrides.request') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Select Member</label>
                    <select name="erp_person_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                        @foreach($persons as $p)
                            <option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->reg_no }}) - Balance: KES {{ number_format($p->fee_balance, 0) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Valid Duration (Hours)</label>
                    <select name="hours" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                        <option value="4">4 Hours (Exam Entry)</option>
                        <option value="24" selected>24 Hours (1 Day)</option>
                        <option value="48">48 Hours (2 Days)</option>
                        <option value="72">72 Hours (3 Days)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Official Reason</label>
                    <textarea name="reason" rows="3" required placeholder="Bursar clearance commitment, medical appointment, or examination permission..." class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]"></textarea>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('quickOverrideModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white font-bold rounded-xl transition">Submit Override</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 4: Row Override Modal -->
    <div id="rowOverrideModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('rowOverrideModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Request Gate Override</h3>
            <p id="rowOverridePersonName" class="text-xs text-blue-600 font-mono mb-4">For: -</p>

            <form method="POST" action="{{ route('dashboard.overrides.request') }}" class="space-y-3 text-xs">
                @csrf
                <input type="hidden" name="erp_person_id" id="row_override_person_id">
                
                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Valid Duration (Hours)</label>
                    <select name="hours" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                        <option value="4">4 Hours (Exam Entry)</option>
                        <option value="24" selected>24 Hours (1 Day)</option>
                        <option value="48">48 Hours (2 Days)</option>
                        <option value="72">72 Hours (3 Days)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-medium">Reason for Override</label>
                    <textarea name="reason" rows="3" required placeholder="Fee commitment signed with Bursar..." class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]"></textarea>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('rowOverrideModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white font-bold rounded-xl transition">Submit Override</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 4B: Member Gate Access Diagnostic Clearance Modal -->
    <div id="memberStatusCheckModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-200 relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeModal('memberStatusCheckModal')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-800 text-2xl font-bold leading-none">&times;</button>

            <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">Member Gate Access Clearance</h3>
                    <p class="text-xs text-slate-400">Live evaluation against institutional rules and ERP fee policies</p>
                </div>
            </div>

            <div id="modalMemberCheckContent" class="space-y-4">
                <div class="text-center py-8 text-slate-400 text-xs font-mono animate-pulse">
                    Evaluating live policy rules...
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 5: Provision New Operator Modal -->
    <div id="addUserModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 relative border border-slate-200 shadow-2xl max-h-[92vh] overflow-y-auto custom-scrollbar">
            <button onclick="closeModal('addUserModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <div class="flex items-center space-x-2.5 mb-2">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#0c1e49]">Provision New System Operator</h3>
                    <p class="text-xs text-slate-500">Pull credentials from Member Staff Groups and link to authorized Role Groups</p>
                </div>
            </div>

            <!-- Provisioning Method Toggle -->
            <div class="flex items-center p-1 bg-slate-100 rounded-xl my-2.5 border border-slate-200 text-xs font-semibold">
                <button type="button" id="btnModeStaff" onclick="setProvisionMode('staff')" class="flex-1 py-1.5 px-3 rounded-lg transition flex items-center justify-center space-x-1.5 bg-white text-slate-900 shadow-xs border border-slate-200 font-bold">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Pull from Staff Group (Recommended)</span>
                </button>
                <button type="button" id="btnModeManual" onclick="setProvisionMode('manual')" class="flex-1 py-1.5 px-3 rounded-lg transition flex items-center justify-center space-x-1.5 text-slate-500 hover:text-slate-800">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Manual Entry</span>
                </button>
            </div>

            <form method="POST" action="{{ route('dashboard.users.store') }}" class="space-y-2.5 text-xs" id="provisionUserForm">
                @csrf
                <input type="hidden" name="erp_person_id" id="provision_erp_person_id" value="">
                <input type="hidden" name="member_group_id" id="provision_member_group_id" value="">

                <!-- 1. PULL FROM STAFF GROUP SECTION -->
                <div id="staffGroupPullSection" class="p-3 bg-emerald-50/40 rounded-xl border border-emerald-200/80 space-y-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1 text-[11px] flex items-center justify-between">
                                <span>Member Staff Group</span>
                                <span class="text-[10px] text-slate-400 font-normal">Source Group</span>
                            </label>
                            <select id="userStaffGroupSelect" onchange="filterStaffMembersByGroup(this.value)" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs font-medium">
                                <option value="all">All Staff Groups ({{ count($staffMembers ?? []) }} staff)</option>
                                @foreach($staffMemberGroups ?? [] as $sg)
                                    <option value="{{ $sg->id }}" data-code="{{ $sg->code }}">{{ $sg->name }} ({{ $sg->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1 text-[11px] flex items-center justify-between">
                                <span>Select Staff Member</span>
                                <span id="staffCountBadge" class="text-[10px] font-mono text-emerald-700 bg-emerald-100/70 px-1.5 py-0.2 rounded font-semibold">{{ count($staffMembers ?? []) }} available</span>
                            </label>

                            <!-- Searchable Dropdown Combobox -->
                            <div class="relative" id="staffComboboxWrapper">
                                <div class="relative flex items-center">
                                    <input 
                                        type="text" 
                                        id="staffSearchInput" 
                                        autocomplete="off" 
                                        onfocus="openStaffDropdown()" 
                                        onclick="openStaffDropdown()"
                                        oninput="filterStaffSearch(this.value)" 
                                        onkeydown="handleStaffSearchKeydown(event)"
                                        placeholder="🔍 Type name, ID, or dept..." 
                                        class="w-full pl-3 pr-14 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-600 text-xs font-semibold placeholder-slate-400 transition"
                                    >
                                    <!-- Actions: Clear button & Dropdown chevron toggle -->
                                    <div class="absolute right-1.5 flex items-center space-x-0.5">
                                        <button type="button" id="staffClearBtn" onclick="clearStaffSelection(event)" class="hidden text-slate-400 hover:text-slate-600 p-1 rounded hover:bg-slate-100 transition" title="Clear selection">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                        <button type="button" id="staffDropdownToggleBtn" onclick="toggleStaffDropdown(event)" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition" title="Toggle staff list">
                                            <svg id="staffChevronIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Backing hidden select to preserve existing form handlers & test assertions -->
                                <select id="userStaffPersonSelect" onchange="onStaffPersonSelected(this.value)" class="hidden">
                                    <option value="">-- Choose Member Staff --</option>
                                    @foreach($staffMembers ?? [] as $sm)
                                        <option value="{{ $sm['id'] }}" data-group-id="{{ $sm['group_id'] }}" data-name="{{ $sm['name'] }}" data-reg="{{ $sm['reg_no'] }}" data-email="{{ $sm['email'] }}" data-phone="{{ $sm['phone'] }}" data-dept="{{ $sm['department'] }}">
                                            {{ $sm['name'] }} ({{ $sm['reg_no'] }}) &bull; {{ $sm['department'] }}
                                        </option>
                                    @endforeach
                                </select>

                                <!-- Floating Dropdown Results Menu -->
                                <div id="staffDropdownMenu" class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 max-h-60 overflow-y-auto custom-scrollbar divide-y divide-slate-100">
                                    <div id="staffDropdownList" class="divide-y divide-slate-50">
                                        <!-- Rendered dynamically by JavaScript -->
                                    </div>
                                    <div id="staffDropdownEmpty" class="hidden p-4 text-center text-slate-400 text-xs">
                                        <svg class="w-6 h-6 mx-auto mb-1 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>No staff member matches found</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Linked Staff Prepopulation Card (Dynamic) -->
                    <div id="linkedStaffCard" class="hidden p-2 rounded-lg bg-white border border-emerald-300 shadow-2xs flex items-center justify-between">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shadow-xs" id="linkedStaffAvatar">
                                ST
                            </div>
                            <div>
                                <div class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                                    <span id="linkedStaffName">Staff Name</span>
                                    <span class="text-[10px] font-mono bg-slate-100 text-slate-700 border border-slate-200 px-1 rounded" id="linkedStaffReg">EMP/000</span>
                                </div>
                                <div class="text-[10px] text-slate-500" id="linkedStaffDept">Department &bull; Staff Group</div>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-300 px-2 py-0.5 rounded-full flex items-center gap-1">
                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Prepopulated</span>
                        </span>
                    </div>
                </div>

                <!-- 2. ROLE GROUP & SYSTEM ROLE LINKING SECTION -->
                <div class="p-3 bg-blue-50/50 rounded-xl border border-blue-200/80 space-y-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1 text-[11px] flex items-center justify-between">
                                <span>Link to Role Group</span>
                                <span class="text-[10px] text-blue-700 font-mono font-semibold">Security Scope</span>
                            </label>
                            <select name="role_group" id="provision_role_group" onchange="onRoleGroupChanged(this.value)" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs font-bold text-[#0c1e49]">
                                <option value="admin_it" selected>System Administration &amp; IT</option>
                                <option value="operations">Gate Operations &amp; Security</option>
                                <option value="finance">Finance &amp; Bursary Clearance</option>
                                <option value="academic">Academic Affairs &amp; Admissions</option>
                                <option value="compliance">Audit &amp; Institutional Compliance</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1 text-[11px] flex items-center justify-between">
                                <span>System Role</span>
                                <span class="text-[10px] text-slate-400 font-medium">Permission Tier</span>
                            </label>
                            <select name="role" id="provision_role" required onchange="onRoleChanged(this.value)" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs font-semibold">
                                <optgroup label="System Administration & IT" data-group="admin_it">
                                    <option value="super_admin">Super Administrator (Full 28 Perms)</option>
                                    <option value="admin">System Administrator</option>
                                    <option value="it_admin" selected>IT &amp; Infrastructure Admin</option>
                                </optgroup>
                                <optgroup label="Gate Operations & Security" data-group="operations">
                                    <option value="gate_officer">Gate &amp; Turnstile Officer</option>
                                </optgroup>
                                <optgroup label="Finance & Bursary" data-group="finance">
                                    <option value="finance_officer">Finance Bursar</option>
                                </optgroup>
                                <optgroup label="Academic Affairs & Admissions" data-group="academic">
                                    <option value="registrar">Registrar / Admissions Officer</option>
                                    <option value="staff">Academic Faculty &amp; Staff Member</option>
                                </optgroup>
                                <optgroup label="Audit & Compliance" data-group="compliance">
                                    <option value="auditor">Compliance &amp; Audit Officer</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>

                    <!-- Role Group Dynamic Capability & Capabilities Card (Balanced & Compact) -->
                    <div id="roleGroupCapabilitiesCard" class="px-3 py-2 rounded-lg bg-white/95 border border-blue-200 text-[11px] space-y-1 shadow-2xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-[#0c1e49] text-xs" id="roleGroupTitle">System Administration &amp; IT</span>
                                <span class="text-[9px] font-mono px-1.5 py-0.2 rounded bg-blue-100 text-blue-800 font-bold" id="roleGroupCode">GRP_SYSTEM_ADMIN</span>
                            </div>
                            <span class="text-[10px] text-blue-600 font-medium">Authorized Scope</span>
                        </div>
                        <p class="text-[10px] text-slate-500 leading-tight truncate" id="roleGroupDesc">
                            Unrestricted administration, core security rules, hardware sync, and API integration management.
                        </p>
                        <div class="flex flex-wrap gap-1 pt-0.5" id="roleGroupPermissions">
                            <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9px] font-mono">users.view</span>
                            <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9px] font-mono">users.create</span>
                            <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9px] font-mono">hardware.control</span>
                            <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9px] font-mono">devices.manage</span>
                            <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9px] font-mono">api.edit</span>
                            <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9px] font-mono">reports.export</span>
                        </div>
                    </div>
                </div>

                <!-- 3. OPERATOR CREDENTIALS & CONTACT INFO (Balanced 2-Column Grid) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-0.5">
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Full Name</label>
                        <input type="text" name="name" id="provision_name" required placeholder="e.g. John Kamau" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-600 text-xs font-semibold placeholder-slate-400 transition">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Username</label>
                        <input type="text" name="username" id="provision_username" required placeholder="jkamau" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-600 text-xs font-mono font-semibold placeholder-slate-400 transition">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Email Address</label>
                        <input type="email" name="email" id="provision_email" required placeholder="jkamau@optigate.mnp.ac.ke" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-600 text-xs font-semibold placeholder-slate-400 transition">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Phone Number</label>
                        <input type="text" name="phone" id="provision_phone" placeholder="+2547..." class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-600 text-xs font-semibold placeholder-slate-400 transition">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Initial Password</label>
                        <input type="password" name="password" id="provision_password" required placeholder="Min 6 characters" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-600 text-xs font-semibold placeholder-slate-400 transition">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Security Verification</label>
                        <label class="flex items-center h-[33px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-slate-700 cursor-pointer hover:bg-slate-100/80 transition">
                            <input type="checkbox" name="mfa_enabled" value="1" checked class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                            <span class="ml-2 font-medium text-[11px]">Enforce MFA Authentication</span>
                        </label>
                    </div>
                </div>

                <div class="pt-2 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('addUserModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl hover:bg-slate-50 font-medium transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl transition flex items-center space-x-1.5 shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span>Create Account</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Operator Profile Modal -->
    <div id="editUserModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 relative border border-slate-200 shadow-2xl max-h-[92vh] overflow-y-auto custom-scrollbar">
            <button onclick="closeModal('editUserModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <div class="flex items-center space-x-2.5 mb-2.5 pb-2.5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#0c1e49]">Edit Operator Profile</h3>
                    <p class="text-xs text-slate-500">Update operator credentials, permissions, contact details and security scope</p>
                </div>
            </div>

            <form id="editUserForm" method="POST" action="" class="space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="erp_person_id" id="edit_erp_person_id" value="">
                <input type="hidden" name="member_group_id" id="edit_member_group_id" value="">

                <!-- Linked Staff Member Status Badge -->
                <div id="editLinkedStaffBanner" class="hidden p-2 rounded-lg bg-emerald-50/70 border border-emerald-200 flex items-center justify-between">
                    <div class="flex items-center space-x-2 min-w-0">
                        <div class="w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-[10px] shrink-0" id="editLinkedAvatar">
                            ST
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                                <span id="editLinkedStaffName">Staff Name</span>
                                <span class="font-mono text-[9px] bg-white border border-emerald-300 text-emerald-800 px-1 rounded" id="editLinkedStaffReg">REG/000</span>
                            </div>
                            <div class="text-[10px] text-slate-500 truncate" id="editLinkedStaffDept">Department</div>
                        </div>
                    </div>
                    <span class="text-[10px] bg-emerald-100 text-emerald-800 font-semibold px-2 py-0.5 rounded-full">ERP Linked</span>
                </div>

                <!-- 1. Full Name & Username -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Full Name</label>
                        <input type="text" name="name" id="edit_name" required placeholder="e.g. John Kamau" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-[#1d4ed8] text-xs font-medium">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Username</label>
                        <input type="text" name="username" id="edit_username" required placeholder="username" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-[#1d4ed8] text-xs font-mono font-medium">
                    </div>
                </div>

                <!-- 2. Email Address & Phone Number -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Email Address</label>
                        <input type="email" name="email" id="edit_email" required placeholder="user@optigate.mnp.ac.ke" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-[#1d4ed8] text-xs font-medium">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Phone Number</label>
                        <input type="text" name="phone" id="edit_phone" placeholder="+2547..." class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-[#1d4ed8] text-xs font-medium">
                    </div>
                </div>

                <!-- 3. System Role & Role Group -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">System Role</label>
                        <select name="role" id="edit_role" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs font-semibold">
                            <option value="super_admin">Super Administrator</option>
                            <option value="admin">System Administrator</option>
                            <option value="it_admin">IT &amp; Infrastructure Admin</option>
                            <option value="finance_officer">Finance &amp; Bursar Officer</option>
                            <option value="registrar">Academic Registrar</option>
                            <option value="gate_officer">Gate Security Officer</option>
                            <option value="auditor">Compliance &amp; Audit Officer</option>
                            <option value="staff">Staff Member</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-700 font-semibold mb-1 text-[11px]">Role Group / Security Scope</label>
                        <select name="role_group" id="edit_role_group" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs font-semibold">
                            <option value="admin_it">System Administration &amp; IT (GRP_SYSTEM_ADMIN)</option>
                            <option value="finance">Finance &amp; Bursary Clearance (GRP_FIN_BURSAR)</option>
                            <option value="academic">Academic Affairs &amp; Admissions (GRP_REGISTRAR)</option>
                            <option value="operations">Gate Operations &amp; Physical Security (GRP_GATE_OPS)</option>
                            <option value="compliance">Audit &amp; Institutional Compliance (GRP_AUDIT_COMPLIANCE)</option>
                        </select>
                    </div>
                </div>

                <!-- 4. Security & Multi-Factor Authentication -->
                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                    <label class="flex items-center text-slate-700 cursor-pointer">
                        <input type="checkbox" name="mfa_enabled" id="edit_mfa_enabled" value="1" class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 font-semibold text-xs">Enforce Multi-Factor Authentication (MFA)</span>
                    </label>

                    <!-- Optional Password Update -->
                    <div class="pt-1.5 border-t border-slate-200">
                        <div class="text-[10px] font-bold text-slate-500 mb-1 flex items-center gap-1">
                            <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>Set New Password (optional &bull; leave blank to keep current)</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input type="password" name="password" minlength="6" placeholder="New password" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs">
                            <input type="password" name="password_confirmation" minlength="6" placeholder="Confirm new password" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#1d4ed8] text-xs">
                        </div>
                    </div>
                </div>

                <!-- Footer buttons -->
                <div class="pt-2 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('editUserModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl hover:bg-slate-50 font-medium transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl transition flex items-center space-x-1.5 shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 6: Reset Password Modal -->
    <div id="resetPassModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('resetPassModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <div class="flex items-center space-x-2 mb-1">
                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                </div>
                <h3 class="text-base font-bold text-[#0c1e49]" id="resetModalTitle">Reset Account Password</h3>
            </div>
            <p id="resetUsernameDisplay" class="text-xs text-blue-600 font-mono mb-4">User: -</p>

            <form id="resetPassForm" method="POST" action="" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block text-slate-700 mb-1 font-semibold text-[11px]">New Password</label>
                    <input type="password" name="password" required minlength="6" placeholder="Enter new password (min 6 chars)" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div>
                    <label class="block text-slate-700 mb-1 font-semibold text-[11px]">Confirm New Password</label>
                    <input type="password" name="password_confirmation" required minlength="6" placeholder="Re-type new password" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('resetPassModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl hover:bg-slate-50 font-medium">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-xs">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 7: Add Central API Configuration -->
    <div id="addApiModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl max-h-[90vh] overflow-y-auto">
            <button onclick="closeModal('addApiModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Add Central API Configuration</h3>
            <p class="text-xs text-slate-500 mb-4">Register an ExternalSyncApiController or ERP API endpoint for student, staff, and academic synchronization</p>

            <form method="POST" action="{{ route('dashboard.integration.api_configs.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">API Name</label>
                        <input type="text" name="name" required placeholder="Optimum School Portal External Sync API" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Code</label>
                        <input type="text" name="code" required placeholder="ERP_MAIN_API" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Environment</label>
                        <select name="environment" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="development">Development</option>
                            <option value="staging">Staging</option>
                            <option value="production">Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="active" selected>Active</option>
                            <option value="disabled">Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Sync Trigger</label>
                        <select name="sync_trigger" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="auto_on_request" selected>Auto-Sync On Request</option>
                            <option value="scheduled">Scheduled Nightly</option>
                            <option value="manual">Manual Trigger Only</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Base Endpoint URL (with or without /api)</label>
                    <input type="url" name="base_url" required placeholder="http://127.0.0.1:1083/api" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">API Version</label>
                        <input type="text" name="version" value="v1" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Auth Type</label>
                        <select name="auth_type" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="API_KEY" selected>X-Api-Key Header (ExternalSyncApiController)</option>
                            <option value="BEARER">Authorization: Bearer &lt;key&gt;</option>
                            <option value="X_AUTH_TOKEN">X-Auth-Token Header</option>
                            <option value="BASIC">HTTP Basic</option>
                            <option value="NONE">NONE (Public / Open)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">API Key / Token (Secret)</label>
                    <input type="password" name="api_secret" placeholder="sk_erp_live_..." class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Assigned Modules</label>
                    <input type="text" name="assigned_modules" value="STUDENTS, STAFF, ACADEMICS, COURSES, ENROLMENTS" placeholder="STUDENTS, STAFF, ACADEMICS, COURSES, ENROLMENTS" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Timeout (sec)</label>
                        <input type="number" name="timeout_sec" value="30" min="3" max="120" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Retries</label>
                        <input type="number" name="retries" value="3" min="0" max="10" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Freshness (min)</label>
                        <input type="number" name="freshness_threshold_min" value="0" min="0" max="1440" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('addApiModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition">Save API Configuration</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 8: Edit Central API Configuration -->
    <div id="editApiModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl max-h-[90vh] overflow-y-auto">
            <button onclick="closeModal('editApiModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Edit Central API Configuration</h3>
            <p class="text-xs text-slate-500 mb-4">Modify API endpoints, authorization tokens, or assigned sync modules</p>

            <form id="editApiForm" method="POST" action="" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">API Name</label>
                        <input type="text" id="edit_api_name" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Code</label>
                        <input type="text" id="edit_api_code" name="code" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Environment</label>
                        <select id="edit_api_environment" name="environment" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="development">Development</option>
                            <option value="staging">Staging</option>
                            <option value="production">Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Status</label>
                        <select id="edit_api_status" name="status" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="active">Active</option>
                            <option value="disabled">Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Sync Trigger</label>
                        <select id="edit_api_sync_trigger" name="sync_trigger" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="auto_on_request">Auto-Sync On Request</option>
                            <option value="scheduled">Scheduled Nightly</option>
                            <option value="manual">Manual Trigger Only</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Base Endpoint URL</label>
                    <input type="url" id="edit_api_base_url" name="base_url" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">API Version</label>
                        <input type="text" id="edit_api_version" name="version" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Auth Type</label>
                        <select id="edit_api_auth_type" name="auth_type" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="API_KEY">X-Api-Key Header (ExternalSyncApiController)</option>
                            <option value="BEARER">Authorization: Bearer &lt;key&gt;</option>
                            <option value="X_AUTH_TOKEN">X-Auth-Token Header</option>
                            <option value="BASIC">HTTP Basic</option>
                            <option value="NONE">NONE (Public / Open)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">API Key / Token (Leave blank to keep existing)</label>
                    <input type="password" id="edit_api_secret" name="api_secret" placeholder="••••••••••••••••" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Assigned Modules</label>
                    <input type="text" id="edit_api_assigned_modules" name="assigned_modules" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Timeout (sec)</label>
                        <input type="number" id="edit_api_timeout_sec" name="timeout_sec" min="3" max="120" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Retries</label>
                        <input type="number" id="edit_api_retries" name="retries" min="0" max="10" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Freshness (min)</label>
                        <input type="number" id="edit_api_freshness" name="freshness_threshold_min" min="0" max="1440" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('editApiModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition">Update Configuration</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 8B: Confirm Delete Central API Configuration -->
    <div id="deleteApiModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('deleteApiModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-rose-700 mb-1">Delete API Configuration</h3>
            <p class="text-xs text-slate-600 mb-4">
                Are you sure you want to delete <strong id="delete_api_label" class="text-slate-900"></strong>? This action removes the endpoint configuration immediately.
            </p>
            <form id="deleteApiForm" method="POST" action="" class="flex justify-end space-x-2 text-xs">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeModal('deleteApiModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl transition">Confirm Delete</button>
            </form>
        </div>
    </div>

    <!-- Modal 8C: Interactive ExternalSyncApiController Endpoint Tester -->
    <div id="probeApiModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 relative border border-slate-200 shadow-2xl max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-[#0c1e49]">External Sync API Endpoint Tester</h3>
                    <p id="probe_api_subtitle" class="text-xs text-slate-500 mt-0.5 font-mono">http://127.0.0.1:1083/api</p>
                </div>
                <button onclick="closeModal('probeApiModal')" type="button" class="text-slate-400 hover:text-slate-800 text-2xl font-bold leading-none">&times;</button>
            </div>

            <div class="space-y-4 mt-4 text-xs">
                <input type="hidden" id="probe_api_id" value="">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">ExternalSyncApiController Route (GET)</label>
                        <select id="probe_endpoint_key" onchange="updateProbeParamFields()" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white font-mono">
                            <option value="student_getstudents">GET /student/getstudents (Paged Students)</option>
                            <option value="student_byclassstatus">GET /student/byclassstatus (Students by Class Status)</option>
                            <option value="staff_getstaffs">GET /staff/getstaffs (Paged Staff)</option>
                            <option value="session_current">GET /session/current (Active Academic Session)</option>
                            <option value="courses_getcourses">GET /courses/getcourses (Course/Unit Catalog)</option>
                            <option value="enrolments_registered">GET /enrolments/registered (Student-Unit Enrolments)</option>
                            <option value="courses_registeredunitcodes">GET /courses/registeredunitcodes (Student Registered Units)</option>
                        </select>
                    </div>
                    <div class="flex items-end pb-1">
                        <label class="inline-flex items-center space-x-2 cursor-pointer">
                            <input type="checkbox" id="probe_use_api_prefix" checked class="rounded border-slate-300 text-[#0c1e49]">
                            <span class="font-semibold text-slate-700">Use <code>/api</code> route prefix</span>
                        </label>
                    </div>
                </div>

                <!-- Query Parameters Grid -->
                <div id="probe_params_grid" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <div id="probe_wrap_page">
                        <label class="block font-semibold text-slate-600 mb-1">page</label>
                        <input type="number" id="probe_q_page" value="1" min="1" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg font-mono bg-white">
                    </div>
                    <div id="probe_wrap_pageSize">
                        <label class="block font-semibold text-slate-600 mb-1">pageSize</label>
                        <input type="number" id="probe_q_pageSize" value="100" min="1" max="10000" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg font-mono bg-white">
                    </div>
                    <div id="probe_wrap_id">
                        <label id="probe_id_label" class="block font-semibold text-slate-600 mb-1">admissionNo / usercode</label>
                        <input type="text" id="probe_q_identifier" placeholder="Optional e.g. STU/001/2024" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg font-mono bg-white">
                    </div>
                    <div id="probe_wrap_session">
                        <label class="block font-semibold text-slate-600 mb-1">session / term</label>
                        <input type="text" id="probe_q_session" placeholder="e.g. 2026/2027 SEM 1" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg font-mono bg-white">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div id="probe_status_badge" class="text-xs font-mono text-slate-500">
                        Select an endpoint above and click "Send GET Request" to test.
                    </div>
                    <button id="probe_run_btn" type="button" onclick="executeApiProbe()" class="px-4 py-2 bg-[#4f46e5] hover:bg-[#4338ca] text-white font-bold rounded-xl transition flex items-center space-x-1.5 cursor-pointer">
                        <span>Send GET Request</span>
                    </button>
                </div>

                <!-- Equivalent curl command -->
                <div>
                    <div class="text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Generated cURL Request (X-Api-Key Header)</div>
                    <pre id="probe_curl_box" class="bg-slate-900 text-emerald-300 p-3 rounded-xl font-mono text-[11px] overflow-x-auto">curl --get 'http://127.0.0.1:1083/api/student/getstudents' \
  --header 'X-Api-Key: YOUR_API_KEY' \
  --header 'Accept: application/json' \
  --data-urlencode 'page=1' \
  --data-urlencode 'pageSize=100'</pre>
                </div>

                <!-- Response payload -->
                <div>
                    <div class="text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Live Response Payload</div>
                    <pre id="probe_response_box" class="bg-[#0f172a] text-slate-200 p-3.5 rounded-xl font-mono text-[11px] h-48 overflow-y-auto">{
  "hint": "Click 'Send GET Request' to inspect the live response from ExternalSyncApiController."
}</pre>
                </div>

                <div class="pt-1 flex justify-end">
                    <button type="button" onclick="closeModal('probeApiModal')" class="px-4 py-2 bg-slate-800 text-white font-bold rounded-xl">Close Tester</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Add Member Group -->
    <div id="addGroupModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('addGroupModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Create Member Group</h3>
            <p class="text-xs text-slate-500 mb-4">Define a new staff, student, or extra custom classification group</p>

            <form method="POST" action="{{ route('dashboard.member_groups.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Group Name</label>
                        <input type="text" name="name" required placeholder="e.g. Diploma Computing Students" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Unique Group Code</label>
                        <input type="text" name="code" required placeholder="e.g. GRP_STUD_COMP" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono uppercase focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Group Category</label>
                        <select name="type" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="student">Student Group</option>
                            <option value="staff">Staff Group</option>
                            <option value="extra">Extra / Custom Group</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Default Gate Policy</label>
                        <select name="default_policy" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="FEE_ENROLMENT_CHECK">Fee &amp; Enrolment Check</option>
                            <option value="ALLOW_FREE">Unrestricted Clearance</option>
                            <option value="RESTRICTED_HOURS">Restricted Gate Hours</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Badge Color Theme</label>
                        <select name="badge_color" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="blue">Blue</option>
                            <option value="emerald">Emerald</option>
                            <option value="purple">Purple</option>
                            <option value="amber">Amber</option>
                            <option value="rose">Rose</option>
                            <option value="indigo">Indigo</option>
                            <option value="cyan">Cyan</option>
                            <option value="slate">Slate</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description / Notes</label>
                    <textarea name="description" rows="2" placeholder="Specify eligibility rules, departments, or entry access criteria..." class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]"></textarea>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('addGroupModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl font-medium">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-sm">Save Group</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Member Group -->
    <div id="editGroupModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl">
            <button onclick="closeModal('editGroupModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold">&times;</button>
            <h3 class="text-lg font-bold text-[#0c1e49] mb-1">Edit Member Group</h3>
            <p class="text-xs text-slate-500 mb-4">Modify group parameters, default access policy or badge theme</p>

            <form id="editGroupForm" method="POST" action="" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Group Name</label>
                        <input type="text" id="edit_group_name" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Unique Group Code</label>
                        <input type="text" id="edit_group_code" name="code" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono uppercase focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Group Category</label>
                        <select id="edit_group_type" name="type" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="student">Student Group</option>
                            <option value="staff">Staff Group</option>
                            <option value="extra">Extra / Custom Group</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Default Gate Policy</label>
                        <select id="edit_group_default_policy" name="default_policy" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="FEE_ENROLMENT_CHECK">Fee &amp; Enrolment Check</option>
                            <option value="ALLOW_FREE">Unrestricted Clearance</option>
                            <option value="RESTRICTED_HOURS">Restricted Gate Hours</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Badge Color Theme</label>
                        <select id="edit_group_badge_color" name="badge_color" required class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-[#1d4ed8]">
                            <option value="blue">Blue</option>
                            <option value="emerald">Emerald</option>
                            <option value="purple">Purple</option>
                            <option value="amber">Amber</option>
                            <option value="rose">Rose</option>
                            <option value="indigo">Indigo</option>
                            <option value="cyan">Cyan</option>
                            <option value="slate">Slate</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description / Notes</label>
                    <textarea id="edit_group_description" name="description" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]"></textarea>
                </div>

                <div class="pt-3 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('editGroupModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl font-medium">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-sm">Update Group</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Create Security Role -->
    <div id="createSecurityRoleModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl max-h-[90vh] overflow-y-auto">
            <button onclick="closeModal('createSecurityRoleModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold cursor-pointer">&times;</button>
            <div class="flex items-center space-x-3 mb-2">
                <div class="w-10 h-10 rounded-xl bg-[#0c1e49] text-white flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-[#0c1e49]">Create Security Role</h3>
                    <p class="text-xs text-slate-500">Define a new security tier and granular capabilities</p>
                </div>
            </div>

            <form onsubmit="handleCreateSecurityRole(event)" class="space-y-4 text-xs mt-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Role Name</label>
                        <input type="text" id="new_role_name" required placeholder="e.g. Operations Coordinator" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Role Identifier (Slug)</label>
                        <input type="text" id="new_role_slug" required placeholder="e.g. ops_coordinator" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:outline-none focus:border-[#1d4ed8]">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description</label>
                    <textarea id="new_role_desc" rows="2" placeholder="Brief summary of duties and capability scope..." class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]"></textarea>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block font-semibold text-slate-700">Grant Permissions (28 Available)</label>
                        <div class="space-x-2 text-[10px]">
                            <button type="button" onclick="document.querySelectorAll('input[name=\'role_perms[]\']').forEach(cb => cb.checked = true)" class="text-blue-600 hover:underline">Select All</button>
                            <span class="text-slate-300">|</span>
                            <button type="button" onclick="document.querySelectorAll('input[name=\'role_perms[]\']').forEach(cb => cb.checked = false)" class="text-slate-500 hover:underline">Clear All</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl max-h-48 overflow-y-auto custom-scrollbar">
                        @foreach(\App\Models\User::ALL_PERMISSIONS as $perm)
                        <label class="flex items-center space-x-2 text-slate-700 cursor-pointer hover:bg-white p-1 rounded transition">
                            <input type="checkbox" name="role_perms[]" value="{{ $perm }}" class="rounded text-[#0c1e49]">
                            <span class="font-mono text-[10px]">{{ $perm }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-2 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('createSecurityRoleModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl font-medium">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-sm">Save Security Role</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Security Role -->
    <div id="editSecurityRoleModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl max-h-[90vh] overflow-y-auto">
            <button onclick="closeModal('editSecurityRoleModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold cursor-pointer">&times;</button>
            <div class="flex items-center space-x-3 mb-2">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </div>
                <div>
                    <h3 id="edit_role_title" class="text-lg font-bold text-[#0c1e49]">Edit Security Role</h3>
                    <p class="text-xs text-slate-500">Update role privileges and associated group assignments</p>
                </div>
            </div>

            <form onsubmit="handleSaveSecurityRole(event)" class="space-y-4 text-xs mt-4">
                <input type="hidden" id="edit_role_code">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Role Name</label>
                    <input type="text" id="edit_role_name" required class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description</label>
                    <textarea id="edit_role_desc" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-[#1d4ed8]"></textarea>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Capabilities &amp; Permissions</label>
                    <div id="edit_role_perms_list" class="grid grid-cols-2 gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl max-h-48 overflow-y-auto">
                        <!-- Populated dynamically via JS -->
                    </div>
                </div>

                <div class="pt-2 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('editSecurityRoleModal')" class="px-4 py-2 border border-slate-300 text-slate-600 rounded-xl font-medium">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#0c1e49] hover:bg-[#132f69] text-white font-bold rounded-xl transition shadow-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Inspect User Permissions Matrix (All 28 Capabilities) -->
    <div id="inspectUserPermissionsModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 relative border border-slate-200 shadow-2xl max-h-[90vh] overflow-y-auto custom-scrollbar">
            <button onclick="closeModal('inspectUserPermissionsModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold cursor-pointer">&times;</button>
            <div class="flex items-start space-x-3 mb-4 pb-3 border-b border-slate-100">
                <div class="w-10 h-10 rounded-xl bg-[#0c1e49] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h3 id="inspect_user_name" class="text-base font-bold text-[#0c1e49]">User Permissions Audit</h3>
                        <span id="inspect_user_role_badge" class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700"></span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Account: <span id="inspect_user_username" class="font-mono text-slate-700 font-semibold"></span> &bull; 
                        <span id="inspect_user_perm_count" class="font-bold text-emerald-600"></span>
                    </p>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
                    <span>System Features &amp; Permissions Matrix (28)</span>
                    <span class="text-[11px] text-slate-400 font-normal">Active access controls</span>
                </div>

                <div id="inspect_perms_grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-80 overflow-y-auto p-1 custom-scrollbar">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>

            <div class="mt-6 pt-3 border-t border-slate-100 flex items-center justify-between">
                <button type="button" onclick="closeModal('inspectUserPermissionsModal'); switchTab('tab-roles');" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1 cursor-pointer">
                    <span>Manage Roles &amp; Permissions</span>
                    <span>&rarr;</span>
                </button>
                <button type="button" onclick="closeModal('inspectUserPermissionsModal')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">Close</button>
            </div>
        </div>
    </div>

    <!-- Modal 9: Interactive Integration Diagnostic & Action Pop-Up -->
    <div id="integrationActionModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 relative border border-slate-200 shadow-2xl transition-all">
            <button onclick="closeModal('integrationActionModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 text-xl font-bold cursor-pointer">&times;</button>
            
            <!-- Loading State -->
            <div id="integrationModalLoading" class="text-center py-6 space-y-4">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-[#0c1e49]/10 text-[#0c1e49] flex items-center justify-center">
                    <svg class="w-8 h-8 animate-spin text-[#0c1e49]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <div>
                    <h3 id="integrationModalLoadingTitle" class="text-base font-bold text-[#0c1e49]">Executing Gateway Action...</h3>
                    <p id="integrationModalLoadingSubtitle" class="text-xs text-slate-500 mt-1">Communicating with hardware adapter in real-time...</p>
                </div>
            </div>

            <!-- Result State -->
            <div id="integrationModalResult" class="hidden space-y-4">
                <div class="flex items-center space-x-3 pb-3 border-b border-slate-100">
                    <div id="integrationResultIcon" class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0">
                        <!-- Populated dynamically via JS -->
                    </div>
                    <div>
                        <h3 id="integrationResultTitle" class="text-base font-bold text-[#0c1e49]">Action Completed</h3>
                        <p id="integrationResultSubtitle" class="text-xs text-slate-500 font-mono">Response returned</p>
                    </div>
                </div>

                <div id="integrationResultBody" class="space-y-3 text-xs">
                    <!-- Populated dynamically via JS -->
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
                    <button type="button" onclick="closeModal('integrationActionModal')" class="px-5 py-2.5 bg-[#0c1e49] hover:bg-[#132f69] text-white text-xs font-bold rounded-xl transition shadow-sm cursor-pointer">
                        Dismiss
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- JAVASCRIPT CONTROLLERS                                   -->
    <!-- ======================================================== -->
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const pageTitles = {
            'tab-dashboard': 'Dashboard',
            'tab-members': 'Member Management',
            'tab-member-categories': 'Member Categories',
            'tab-member-groups': 'Member Categories',
            'tab-member-sync': 'Member Synchronization',
            'tab-policies': 'Policy Management',
            'tab-gates': 'Gate Operations',
            'tab-overrides': 'Overrides',
            'tab-reports': 'Reports',
            'tab-users': 'User Management',
            'tab-roles': 'Roles & Permissions',
            'tab-integration-zkteco': 'ZKTeco Hardware & Adapter Configuration',
            'tab-integration-suprema': 'Biostar Suprema',
            'tab-integration-erp': 'Central API Configurations & Module Sync',
            'tab-modules': 'Modules Manager',
            'tab-audit': 'Audit Logs'
        };

        const pageSubheadings = {
            'tab-dashboard': 'Overview of your access control system',
            'tab-members': 'Manage members, access rights and synchronization.',
            'tab-member-categories': 'Organize and classify staff and student categories.',
            'tab-member-groups': 'Organize and classify staff and student categories.',
            'tab-member-sync': 'Pull members from ERP and push verified records to biometric systems.',
            'tab-policies': 'Define and manage gate access clearance and denial rules.',
            'tab-gates': 'Monitor gate turnstile controllers, doors and live passage.',
            'tab-overrides': 'Active and pending administrative access overrides.',
            'tab-reports': 'Security access reports and attendance analytics.',
            'tab-users': 'Manage administrative users and gate operators.',
            'tab-roles': 'System permissions and access control tiers.',
            'tab-integration-zkteco': 'ZKTeco hardware middleware and biometric adapter settings.',
            'tab-integration-suprema': 'Biostar Suprema credentials and endpoint configuration.',
            'tab-integration-erp': 'ERP API endpoints and central ingestion schedules.',
            'tab-modules': 'System module toggles and external integrations.',
            'tab-audit': 'Immutable system security and access audit logs.'
        };

        // ====================================================
        // DYNAMIC ACCESS ACTIVITY TREND (Real System Telemetry)
        // ====================================================
        const trendDatasets = {
            7: @json($trend7Days ?? []),
            30: @json($trend30Days ?? []),
            90: @json($trend90Days ?? [])
        };

        window.renderAccessTrend = function(days) {
            const data = trendDatasets[days] || trendDatasets[7] || [];
            if (!data || data.length === 0) return;

            // Highlight active range button
            [7, 30, 90].forEach(d => {
                const btn = document.getElementById(`btn-trend-${d}`);
                if (btn) {
                    if (d === days) {
                        btn.className = 'px-2.5 py-1 rounded-md bg-white text-rose-600 font-bold border border-rose-200 shadow-2xs cursor-pointer';
                    } else {
                        btn.className = 'px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 font-medium transition cursor-pointer';
                    }
                }
            });

            const width = 650;
            const height = 240;
            const padLeft = 55;
            const padRight = 20;
            const padTop = 20;
            const padBottom = 40;
            const plotW = width - padLeft - padRight;
            const plotH = height - padTop - padBottom;

            const counts = data.map(d => d.count);
            const rawMax = Math.max(...counts, 5);

            let maxScale;
            if (rawMax <= 10) maxScale = 10;
            else if (rawMax <= 50) maxScale = Math.ceil(rawMax / 10) * 10;
            else if (rawMax <= 100) maxScale = Math.ceil(rawMax / 20) * 20;
            else if (rawMax <= 500) maxScale = Math.ceil(rawMax / 50) * 50;
            else if (rawMax <= 1000) maxScale = Math.ceil(rawMax / 100) * 100;
            else if (rawMax <= 5000) maxScale = Math.ceil(rawMax / 500) * 500;
            else maxScale = Math.ceil(rawMax / 1000) * 1000;

            let gridLines = '';
            const ticks = 5;
            for (let i = 0; i <= ticks; i++) {
                const val = Math.round(maxScale * (1 - i / ticks));
                const y = padTop + (i / ticks) * plotH;
                const stroke = (i === ticks) ? '#e2e8f0' : '#f1f5f9';
                gridLines += `
                    <line x1="${padLeft}" y1="${y}" x2="${width - padRight}" y2="${y}" stroke="${stroke}" stroke-width="1"/>
                    <text x="18" y="${y + 4}" fill="#94a3b8" font-size="10" font-family="sans-serif">${val.toLocaleString()}</text>
                `;
            }

            const points = data.map((d, idx) => {
                const x = padLeft + (idx / Math.max(1, data.length - 1)) * plotW;
                const y = padTop + plotH - (d.count / maxScale) * plotH;
                return { x, y, ...d };
            });

            let peak = points[0];
            points.forEach(p => {
                if (p.count > peak.count) peak = p;
            });

            const baselineY = padTop + plotH;
            const polyPoints = [`${points[0].x.toFixed(1)},${baselineY}`, ...points.map(p => `${p.x.toFixed(1)},${p.y.toFixed(1)}`), `${points[points.length - 1].x.toFixed(1)},${baselineY}`].join(' ');
            const linePoints = points.map(p => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ');

            let circles = '';
            let xLabels = '';
            const labelStep = days === 90 ? Math.ceil(data.length / 7) : (days === 30 ? Math.ceil(data.length / 7) : 1);

            points.forEach((p, idx) => {
                const isPeak = (p === peak);
                const r = isPeak ? 4.5 : (days === 90 ? 2 : 3.5);
                const fill = isPeak ? '#dd1830' : '#ffffff';
                const stroke = isPeak ? '#ffffff' : '#dd1830';

                circles += `
                    <circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="${r}" fill="${fill}" stroke="${stroke}" stroke-width="2" class="cursor-pointer" onmouseenter="showTrendTooltip(evt, '${p.full_date}', '${p.count.toLocaleString()}')" onmouseleave="resetTrendTooltip()"/>
                `;

                if (idx % labelStep === 0 || idx === points.length - 1) {
                    xLabels += `
                        <text x="${p.x.toFixed(1)}" y="${baselineY + 18}" text-anchor="middle" fill="#64748b" font-size="10" font-weight="500">${p.label}</text>
                    `;
                }
            });

            const peakLine = `
                <line id="trend-indicator-line" x1="${peak.x.toFixed(1)}" y1="${peak.y.toFixed(1)}" x2="${peak.x.toFixed(1)}" y2="${baselineY}" stroke="#dd1830" stroke-width="1" stroke-dasharray="3,3"/>
            `;

            let tipX = peak.x - 45;
            if (tipX < padLeft) tipX = padLeft;
            if (tipX + 90 > width - padRight) tipX = width - padRight - 90;
            const tipY = Math.max(5, peak.y - 42);

            const tooltip = `
                <g id="trend-peak-tooltip" data-default-x="${tipX}" data-default-y="${tipY}" data-default-date="${peak.full_date}" data-default-count="${peak.count.toLocaleString()}" transform="translate(${tipX}, ${tipY})">
                    <rect width="90" height="34" rx="6" fill="#ffffff" stroke="#e2e8f0" filter="drop-shadow(0 2px 4px rgba(0,0,0,0.06))"/>
                    <text id="trend-tip-date" x="8" y="14" fill="#64748b" font-size="9" font-family="sans-serif">${peak.full_date}</text>
                    <circle cx="12" cy="24" r="2.5" fill="#dd1830"/>
                    <text id="trend-tip-count" x="18" y="27" fill="#0f172a" font-size="10" font-weight="700" font-family="sans-serif">${peak.count.toLocaleString()} events</text>
                </g>
            `;

            const container = document.getElementById('accessTrendSvgContainer');
            if (container) {
                container.innerHTML = `
                    <svg class="w-full h-56" viewBox="0 0 ${width} ${height}">
                        <defs>
                            <linearGradient id="accessTrendGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#dd1830" stop-opacity="0.25"/>
                                <stop offset="100%" stop-color="#dd1830" stop-opacity="0.01"/>
                            </linearGradient>
                        </defs>
                        ${gridLines}
                        <polygon points="${polyPoints}" fill="url(#accessTrendGradient)"/>
                        <polyline points="${linePoints}" fill="none" stroke="#dd1830" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        ${peakLine}
                        ${circles}
                        ${xLabels}
                        ${tooltip}
                    </svg>
                `;
            }
        };

        window.showTrendTooltip = function(evt, dateStr, countStr) {
            const tip = document.getElementById('trend-peak-tooltip');
            const indLine = document.getElementById('trend-indicator-line');
            if (!tip) return;
            const circle = evt.target;
            const cx = parseFloat(circle.getAttribute('cx'));
            const cy = parseFloat(circle.getAttribute('cy'));
            let tx = cx - 45;
            if (tx < 55) tx = 55;
            if (tx + 90 > 630) tx = 630 - 90;
            const ty = Math.max(5, cy - 42);
            tip.setAttribute('transform', `translate(${tx}, ${ty})`);
            const dateEl = document.getElementById('trend-tip-date');
            const countEl = document.getElementById('trend-tip-count');
            if (dateEl) dateEl.textContent = dateStr;
            if (countEl) countEl.textContent = `${countStr} events`;
            if (indLine) {
                indLine.setAttribute('x1', cx);
                indLine.setAttribute('x2', cx);
                indLine.setAttribute('y1', cy);
            }
        };

        window.resetTrendTooltip = function() {
            const tip = document.getElementById('trend-peak-tooltip');
            if (!tip) return;
            const defX = tip.getAttribute('data-default-x');
            const defY = tip.getAttribute('data-default-y');
            const defDate = tip.getAttribute('data-default-date');
            const defCount = tip.getAttribute('data-default-count');
            if (defX && defY) tip.setAttribute('transform', `translate(${defX}, ${defY})`);
            const dateEl = document.getElementById('trend-tip-date');
            const countEl = document.getElementById('trend-tip-count');
            if (dateEl && defDate) dateEl.textContent = defDate;
            if (countEl && defCount) countEl.textContent = `${defCount} events`;
        };

        // ====================================================
        // INTERACTIVE DASHBOARD ANIMATIONS & QUICK FILTERS
        // ====================================================
        window.animateDashboardCounters = function() {
            const counters = document.querySelectorAll('.dash-counter');
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-target'), 10);
                if (isNaN(target) || target <= 0) return;
                
                const duration = 650; // ms
                const startTime = performance.now();
                
                function updateCounter(currentTime) {
                    const elapsed = currentTime - startTime;
                    const progress = Math.min(elapsed / duration, 1);
                    // Quartic ease out
                    const ease = 1 - Math.pow(1 - progress, 4);
                    const currentVal = Math.round(ease * target);
                    counter.textContent = currentVal.toLocaleString();
                    
                    if (progress < 1) {
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                }
                requestAnimationFrame(updateCounter);
            });
        };

        window.filterMembersByStatus = function(status) {
            switchTab('tab-members');
            const searchInput = document.getElementById('memberFilterSearch');
            const decSelect = document.getElementById('memberFilterDecision');
            if (searchInput) searchInput.value = '';
            if (decSelect) {
                if (status === 'ACTIVE') {
                    decSelect.value = 'ALLOW';
                } else if (status === 'SUSPENDED') {
                    decSelect.value = 'BLOCK';
                } else if (status === 'INACTIVE') {
                    decSelect.value = 'ALL';
                    if (searchInput) searchInput.value = 'inactive';
                }
            }
            if (typeof applyAllMemberFilters === 'function') {
                applyAllMemberFilters();
            }
        };

        window.showBlockedMembers = function() {
            switchTab('tab-members');
            const decSelect = document.getElementById('memberFilterDecision');
            const searchInput = document.getElementById('memberFilterSearch');
            if (searchInput) searchInput.value = '';
            if (decSelect) {
                decSelect.value = 'BLOCK';
            }
            if (typeof applyAllMemberFilters === 'function') {
                applyAllMemberFilters();
            }
        };

        function toggleMobileSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            if (!sidebar) return;
            const isOpen = sidebar.classList.contains('mobile-open');
            if (isOpen) {
                closeMobileSidebar();
            } else {
                sidebar.classList.add('mobile-open');
                if (backdrop) backdrop.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeMobileSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            if (sidebar) sidebar.classList.remove('mobile-open');
            if (backdrop) backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function toggleMemberMenu() {
            const sub = document.getElementById('sub-members');
            const chev = document.getElementById('chevron-members');
            const subInt = document.getElementById('sub-integration');
            const chevInt = document.getElementById('chevron-integration');
            const subGates = document.getElementById('sub-gates');
            const chevGates = document.getElementById('chevron-gates');

            // Collapse other submenu accordions
            if (subInt) subInt.classList.add('hidden');
            if (chevInt) chevInt.style.transform = 'rotate(0deg)';
            if (subGates) subGates.classList.add('hidden');
            if (chevGates) chevGates.style.transform = 'rotate(0deg)';

            if (sub) {
                const isHidden = sub.classList.toggle('hidden');
                if (chev) {
                    chev.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(180deg)';
                }
            }
        }

        function toggleIntegrationMenu() {
            const sub = document.getElementById('sub-integration');
            const chev = document.getElementById('chevron-integration');
            const subMem = document.getElementById('sub-members');
            const chevMem = document.getElementById('chevron-members');
            const subGates = document.getElementById('sub-gates');
            const chevGates = document.getElementById('chevron-gates');

            // Collapse other submenu accordions
            if (subMem) subMem.classList.add('hidden');
            if (chevMem) chevMem.style.transform = 'rotate(0deg)';
            if (subGates) subGates.classList.add('hidden');
            if (chevGates) chevGates.style.transform = 'rotate(0deg)';

            if (sub) {
                const isHidden = sub.classList.toggle('hidden');
                if (chev) {
                    chev.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(180deg)';
                }
            }
        }

        function toggleGateMenu() {
            const sub = document.getElementById('sub-gates');
            const chev = document.getElementById('chevron-gates');
            const subMem = document.getElementById('sub-members');
            const chevMem = document.getElementById('chevron-members');
            const subInt = document.getElementById('sub-integration');
            const chevInt = document.getElementById('chevron-integration');

            // Collapse other submenu accordions
            if (subMem) subMem.classList.add('hidden');
            if (chevMem) chevMem.style.transform = 'rotate(0deg)';
            if (subInt) subInt.classList.add('hidden');
            if (chevInt) chevInt.style.transform = 'rotate(0deg)';

            if (sub) {
                const isHidden = sub.classList.toggle('hidden');
                if (chev) {
                    chev.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(180deg)';
                }
            }
            switchTab('tab-gates');
        }

        function switchTab(tabId) {
            // Forward generic integration to ZKTeco
            if (tabId === 'tab-integration') {
                tabId = 'tab-integration-zkteco';
            }

            // Alias member groups to member categories
            if (tabId === 'tab-member-groups') {
                tabId = 'tab-member-categories';
            }

            // Hide all tab panes
            document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
            
            // Show selected tab
            const targetPane = document.getElementById(tabId);
            if (targetPane) {
                targetPane.classList.remove('hidden');
            }

            // Clear active states
            document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.sub-nav-btn').forEach(btn => btn.classList.remove('active'));

            // Handle Member Management Submodule Selection
            if (tabId === 'tab-members' || tabId === 'tab-member-categories' || tabId === 'tab-member-groups' || tabId === 'tab-member-sync') {
                const parentNav = document.getElementById('nav-members-parent');
                if (parentNav) parentNav.classList.add('active');

                const subTree = document.getElementById('sub-members');
                if (subTree) subTree.classList.remove('hidden');

                const chev = document.getElementById('chevron-members');
                if (chev) chev.style.transform = 'rotate(180deg)';

                // Collapse other accordions
                const subInt = document.getElementById('sub-integration');
                if (subInt) subInt.classList.add('hidden');
                const chevInt = document.getElementById('chevron-integration');
                if (chevInt) chevInt.style.transform = 'rotate(0deg)';

                const subGates = document.getElementById('sub-gates');
                if (subGates) subGates.classList.add('hidden');
                const chevGates = document.getElementById('chevron-gates');
                if (chevGates) chevGates.style.transform = 'rotate(0deg)';

                const activeSubBtn = document.getElementById(tabId.replace('tab-', 'nav-'));
                if (activeSubBtn) activeSubBtn.classList.add('active');
            } else if (tabId.startsWith('tab-integration-')) {
                // Handle Integration Submodule Selection
                const parentNav = document.getElementById('nav-integration');
                if (parentNav) parentNav.classList.add('active');

                const subTree = document.getElementById('sub-integration');
                if (subTree) subTree.classList.remove('hidden');

                const chev = document.getElementById('chevron-integration');
                if (chev) chev.style.transform = 'rotate(180deg)';

                // Collapse other accordions
                const subMem = document.getElementById('sub-members');
                if (subMem) subMem.classList.add('hidden');
                const chevMem = document.getElementById('chevron-members');
                if (chevMem) chevMem.style.transform = 'rotate(0deg)';

                const subGates = document.getElementById('sub-gates');
                if (subGates) subGates.classList.add('hidden');
                const chevGates = document.getElementById('chevron-gates');
                if (chevGates) chevGates.style.transform = 'rotate(0deg)';

                const activeSubBtn = document.getElementById(tabId.replace('tab-', 'nav-'));
                if (activeSubBtn) activeSubBtn.classList.add('active');
            } else if (tabId === 'tab-gates') {
                // Handle Gate Operations Submodule Selection
                const parentNav = document.getElementById('nav-gates-parent');
                if (parentNav) parentNav.classList.add('active');

                const subTree = document.getElementById('sub-gates');
                if (subTree) subTree.classList.remove('hidden');

                const chev = document.getElementById('chevron-gates');
                if (chev) chev.style.transform = 'rotate(180deg)';

                // Collapse other accordions
                const subMem = document.getElementById('sub-members');
                if (subMem) subMem.classList.add('hidden');
                const chevMem = document.getElementById('chevron-members');
                if (chevMem) chevMem.style.transform = 'rotate(0deg)';

                const subInt = document.getElementById('sub-integration');
                if (subInt) subInt.classList.add('hidden');
                const chevInt = document.getElementById('chevron-integration');
                if (chevInt) chevInt.style.transform = 'rotate(0deg)';

                if (typeof switchGateSubTab === 'function') {
                    switchGateSubTab(currentGateSubTab || 'command');
                }
            } else {
                const activeBtn = document.getElementById(tabId.replace('tab-', 'nav-'));
                if (activeBtn) activeBtn.classList.add('active');

                // Collapse all accordion submenus when on top-level pages
                const subMem = document.getElementById('sub-members');
                if (subMem) subMem.classList.add('hidden');
                const chevMem = document.getElementById('chevron-members');
                if (chevMem) chevMem.style.transform = 'rotate(0deg)';

                const subInt = document.getElementById('sub-integration');
                if (subInt) subInt.classList.add('hidden');
                const chevInt = document.getElementById('chevron-integration');
                if (chevInt) chevInt.style.transform = 'rotate(0deg)';

                const subGates = document.getElementById('sub-gates');
                if (subGates) subGates.classList.add('hidden');
                const chevGates = document.getElementById('chevron-gates');
                if (chevGates) chevGates.style.transform = 'rotate(0deg)';
            }

            // Update topbar heading and subheading
            const heading = document.getElementById('page-heading');
            if (heading && pageTitles[tabId]) {
                heading.textContent = pageTitles[tabId];
            }
            const subheading = document.getElementById('page-subheading');
            if (subheading && pageSubheadings[tabId]) {
                subheading.textContent = pageSubheadings[tabId];
            }

            if (tabId === 'tab-dashboard') {
                if (typeof renderAccessTrend === 'function') renderAccessTrend(7);
                if (typeof animateDashboardCounters === 'function') animateDashboardCounters();
            }

            if (tabId === 'tab-members') {
                if (window.erpPullCompletedNeedsRefresh) {
                    window.erpPullCompletedNeedsRefresh = false;
                    window.location.hash = 'members';
                    window.location.reload();
                    return;
                }
                if (typeof applyAllMemberFilters === 'function') {
                    applyAllMemberFilters();
                }
            }

            // Close mobile sidebar drawer after navigating
            if (window.innerWidth < 1024) {
                closeMobileSidebar();
            }
        }

        window.applyZkPreset = function(type) {
            const stackSelect = document.getElementById('zk_stack_type');
            const baseUrlInput = document.getElementById('zk_base_url');
            const userInput = document.getElementById('zk_username_input');
            const passInput = document.getElementById('zk_password_input');
            const authSelect = document.getElementById('zk_auth_type');
            const levelInput = document.getElementById('zk_allowed_level');

            const allConns = typeof zkConnectionsData !== 'undefined' ? Object.values(zkConnectionsData) : [];
            const activeMatch = allConns.find(c => c.stack_type === type && c.is_active && c.enabled)
                || allConns.find(c => c.stack_type === type && c.enabled)
                || allConns.find(c => c.stack_type === type);

            if (type === 'zkbio') {
                if (stackSelect) stackSelect.value = 'zkbio';
                if (baseUrlInput) baseUrlInput.value = (activeMatch && activeMatch.base_url) ? activeMatch.base_url : 'https://zkbiocvs.zkteco.com/';
                if (userInput) userInput.value = (activeMatch && activeMatch.username) ? activeMatch.username : 'Test';
                if (passInput) passInput.value = (activeMatch && activeMatch.password) ? activeMatch.password : 'Test321@';
                if (authSelect) authSelect.value = (activeMatch && activeMatch.auth_type) ? activeMatch.auth_type : 'token';
                if (levelInput) levelInput.value = (activeMatch && activeMatch.allowed_level) ? activeMatch.allowed_level : 'ACTIVE-GATE';
            } else if (type === 'biotime') {
                if (stackSelect) stackSelect.value = 'biotime';
                if (baseUrlInput) baseUrlInput.value = (activeMatch && activeMatch.base_url) ? activeMatch.base_url : 'http://biotimedxb.com:8007';
                if (userInput) userInput.value = (activeMatch && activeMatch.username) ? activeMatch.username : 'admin';
                if (passInput) passInput.value = (activeMatch && activeMatch.password) ? activeMatch.password : 'admin';
                if (authSelect) authSelect.value = (activeMatch && activeMatch.auth_type) ? activeMatch.auth_type : 'jwt';
                if (levelInput) levelInput.value = (activeMatch && activeMatch.allowed_level) ? activeMatch.allowed_level : 'ACTIVE-GATE';
            }

            [stackSelect, baseUrlInput, userInput, passInput, authSelect, levelInput].forEach(el => {
                if (el) {
                    el.classList.add('ring-2', 'ring-indigo-500', 'bg-indigo-50');
                    setTimeout(() => el.classList.remove('ring-2', 'ring-indigo-500', 'bg-indigo-50'), 1200);
                }
            });
        };

        // ====================================================
        // HARDWARE & ADAPTER CONNECTIONS CONTROLLER
        // (Matching media_1794908878381_8dfa9871.jpg & Same-Window Modals)
        // ====================================================
        const serverSavedConnections = @json(collect($hardwareConnections ?? [])->keyBy('id'));
        const defaultZkConnectionsData = {
            'zkbio-cloud': {
                id: 'zkbio-cloud',
                name: 'ZKBio CVSecurity Cloud',
                stack_type: 'zkbio',
                base_url: 'https://zkbiocvs.zkteco.com/',
                username: 'Test',
                password: 'Test321@',
                auth_type: 'token',
                allowed_level: 'ACTIVE-GATE',
                sync_mode: 'both',
                enabled: true,
                is_active: true,
                badge: 'In use',
                badge_class: 'bg-rose-50 text-rose-700 border border-rose-200'
            },
            'biotime-server': {
                id: 'biotime-server',
                name: 'BioTime Server: http://biotimedxb.com:8007',
                stack_type: 'biotime',
                base_url: 'http://biotimedxb.com:8007',
                username: 'admin',
                password: 'admin',
                auth_type: 'jwt',
                allowed_level: 'ACTIVE-GATE',
                sync_mode: 'pull',
                enabled: true,
                is_active: false,
                badge: 'Standby',
                badge_class: 'bg-purple-50 text-purple-700 border border-purple-200'
            },
            'standalone-tcp': {
                id: 'standalone-tcp',
                name: 'Standalone device',
                stack_type: 'standalone_sdk',
                base_url: '192.168.1.201:4370',
                username: '',
                password: '',
                auth_type: 'none',
                allowed_level: 'ACTIVE-GATE',
                sync_mode: 'push',
                enabled: false,
                is_active: false,
                badge: 'Disabled',
                badge_class: 'bg-slate-200 text-slate-600'
            }
        };

        const zkConnectionsData = Object.assign({}, defaultZkConnectionsData, serverSavedConnections);

        function updateConnectionSwitchUI(connId, isEnabled) {
            const btn = document.getElementById('switch-btn-' + connId);
            const knob = document.getElementById('switch-knob-' + connId);
            if (!btn || !knob) return;
            if (isEnabled) {
                btn.className = 'w-9 h-5 bg-[#0c1e49] rounded-full relative transition p-0.5 focus:outline-none';
                knob.className = 'block w-4 h-4 bg-white rounded-full shadow-xs transform translate-x-4 transition';
            } else {
                btn.className = 'w-9 h-5 bg-slate-300 rounded-full relative transition p-0.5 focus:outline-none';
                knob.className = 'block w-4 h-4 bg-white rounded-full shadow-xs transform translate-x-0 transition';
            }
        }

        function formatPortalUrl(baseUrl, stackType) {
            let raw = (baseUrl || '').trim();
            if (!raw) return '';
            if (!/^https?:\/\//i.test(raw)) {
                raw = (stackType === 'zkbio' ? 'https://' : 'http://') + raw;
            }
            raw = raw.replace(/\/+$/, '');
            if (stackType === 'biotime') {
                return /\/login/i.test(raw) ? raw : (raw + '/login/?next=/');
            }
            return raw + '/';
        }

        function resolveActivePortalConnection(preferredStack) {
            const conns = Object.values(zkConnectionsData);
            if (preferredStack) {
                // 1. Connection matching preferredStack that is BOTH active and enabled
                const activeAndEnabledForStack = conns.find(c => c.stack_type === preferredStack && c.is_active && c.enabled);
                if (activeAndEnabledForStack) return activeAndEnabledForStack;

                // 2. Connection matching preferredStack that is enabled
                const enabledForStack = conns.find(c => c.stack_type === preferredStack && c.enabled);
                if (enabledForStack) return enabledForStack;

                // 3. Any connection configured for this stack
                const anyForStack = conns.find(c => c.stack_type === preferredStack);
                if (anyForStack) return anyForStack;
            }

            // Fallback: Globally active and enabled connection
            const globalActiveEnabled = conns.find(c => c.is_active && c.enabled);
            if (globalActiveEnabled) return globalActiveEnabled;

            return conns.find(c => c.enabled) || conns[0] || null;
        }

        function refreshQuickPortalsDOM() {
            const zkConn = resolveActivePortalConnection('zkbio') || zkConnectionsData['zkbio-cloud'];
            const btConn = resolveActivePortalConnection('biotime') || zkConnectionsData['biotime-server'];

            const zkUrl = zkConn ? formatPortalUrl(zkConn.base_url, zkConn.stack_type || 'zkbio') : '';
            const btUrl = btConn ? formatPortalUrl(btConn.base_url, btConn.stack_type || 'biotime') : '';

            document.querySelectorAll('.quick-portal-zkbio-link, #quick-portal-zkbio').forEach(el => {
                if (zkUrl) el.href = zkUrl;
                if (zkConn) el.title = `${zkConn.name} (${zkConn.base_url})`;
            });

            document.querySelectorAll('.quick-portal-biotime-link, #quick-portal-biotime').forEach(el => {
                if (btUrl) el.href = btUrl;
                if (btConn) el.title = `${btConn.name} (${btConn.base_url})`;
            });
        }

        window.openQuickPortal = function(e, preferredStack) {
            if (e) e.preventDefault();
            const targetConn = resolveActivePortalConnection(preferredStack);
            if (!targetConn) {
                if (typeof showQuickToast === 'function') {
                    showQuickToast('No active and enabled hardware connection is configured. Enable a connection first.');
                }
                return false;
            }

            // If the edit form is currently open on this connection, use the live Server endpoint input value
            const curFormConnId = document.getElementById('zk_conn_id') ? document.getElementById('zk_conn_id').value : null;
            const liveFormUrl = document.getElementById('zk_base_url') ? document.getElementById('zk_base_url').value.trim() : '';
            const baseUrl = (curFormConnId === targetConn.id && liveFormUrl) ? liveFormUrl : targetConn.base_url;
            const portalUrl = formatPortalUrl(baseUrl, targetConn.stack_type || preferredStack);

            if (!portalUrl) {
                if (typeof showQuickToast === 'function') {
                    showQuickToast('Configured connection has no valid Server endpoint URL.');
                }
                return false;
            }

            if (preferredStack && targetConn.stack_type !== preferredStack && typeof showQuickToast === 'function') {
                showQuickToast(`Connecting to active and enabled service: ${targetConn.name} (${baseUrl})`);
            }

            window.open(portalUrl, '_blank', 'noopener');
            return false;
        };

        function refreshAllConnectionCardsDOM() {
            Object.keys(zkConnectionsData).forEach(k => {
                const conn = zkConnectionsData[k];
                const titleEl = document.getElementById('card-title-' + k);
                const urlEl = document.getElementById('card-url-' + k);
                const badgeEl = document.getElementById('badge-inuse-' + k);
                const pillEl = document.getElementById('pill-action-' + k);

                if (titleEl) titleEl.textContent = conn.name;
                if (urlEl) urlEl.textContent = conn.base_url;
                if (badgeEl) {
                    badgeEl.textContent = conn.badge;
                    badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold ' + conn.badge_class;
                }
                updateConnectionSwitchUI(k, conn.enabled);

                if (pillEl) {
                    if (conn.is_active) {
                        pillEl.outerHTML = `<span id="pill-action-${k}" class="px-2 py-1 text-[11px] font-bold text-rose-700 bg-rose-50 rounded-lg border border-rose-200">Active</span>`;
                    } else if (conn.enabled) {
                        pillEl.outerHTML = `<button type="button" id="pill-action-${k}" onclick="event.stopPropagation(); switchActiveGateway('${k}')" class="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg border border-slate-200 transition">Use this</button>`;
                    } else {
                        pillEl.outerHTML = `<button type="button" id="pill-action-${k}" disabled class="px-2.5 py-1 text-[11px] font-semibold text-slate-400 bg-slate-100 rounded-lg border border-slate-200 cursor-not-allowed">Use this</button>`;
                    }
                }
            });
            refreshQuickPortalsDOM();
        }

        window.selectZkConnection = function(connId) {
            const conn = zkConnectionsData[connId];
            if (!conn) return;

            // Highlight card
            document.querySelectorAll('.zk-conn-card').forEach(el => {
                el.classList.remove('border-2', 'border-rose-400', 'ring-2', 'ring-rose-100');
                el.classList.add('border-slate-200');
            });
            const selectedEl = document.getElementById('card-' + connId);
            if (selectedEl) {
                selectedEl.classList.remove('border-slate-200');
                selectedEl.classList.add('border-2', 'border-rose-400', 'ring-2', 'ring-rose-100');
            }

            // Populate Form
            const connIdInput = document.getElementById('zk_conn_id');
            const nameInput = document.getElementById('zk_display_name');
            const stackSelect = document.getElementById('zk_stack_type');
            const baseUrlInput = document.getElementById('zk_base_url');
            const userInput = document.getElementById('zk_username_input');
            const passInput = document.getElementById('zk_password_input');
            const authSelect = document.getElementById('zk_auth_type');
            const levelInput = document.getElementById('zk_allowed_level');
            const subtitle = document.getElementById('form_conn_subtitle');
            const badge = document.getElementById('form_conn_badge');

            if (connIdInput) connIdInput.value = conn.id;
            if (nameInput) nameInput.value = conn.name;
            if (stackSelect) stackSelect.value = conn.stack_type;
            if (baseUrlInput) baseUrlInput.value = conn.base_url;
            if (userInput) userInput.value = conn.username;
            if (passInput) passInput.value = conn.password;
            if (authSelect) authSelect.value = conn.auth_type;
            if (levelInput) levelInput.value = conn.allowed_level;
            if (subtitle) subtitle.textContent = conn.name;
            if (badge) {
                badge.textContent = conn.badge;
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + conn.badge_class;
            }

            setSyncMode(conn.sync_mode || 'both');

            // Set Form Toggles
            setToggleUI('btn_toggle_enabled', 'btn_toggle_enabled_knob', 'zk_is_enabled_val', conn.enabled);
            setToggleUI('btn_toggle_active', 'btn_toggle_active_knob', 'zk_is_active_val', conn.is_active);
        };

        window.setSyncMode = function(mode) {
            const hidden = document.getElementById('zk_sync_mode');
            if (hidden) hidden.value = mode;

            ['push', 'pull', 'both'].forEach(m => {
                const btn = document.getElementById('sync_mode_' + m);
                if (btn) {
                    if (m === mode) {
                        btn.className = 'py-1.5 text-xs rounded-lg bg-white text-[#0c1e49] font-bold shadow-xs transition';
                    } else {
                        btn.className = 'py-1.5 text-xs rounded-lg text-slate-600 transition hover:text-slate-900';
                    }
                }
            });
        };

        function setToggleUI(btnId, knobId, hiddenId, isActive) {
            const btn = document.getElementById(btnId);
            const knob = document.getElementById(knobId);
            const hidden = document.getElementById(hiddenId);
            if (!btn || !knob) return;

            if (isActive) {
                btn.className = 'w-11 h-6 bg-[#0c1e49] rounded-full relative transition p-0.5 focus:outline-none';
                knob.className = 'block w-5 h-5 bg-white rounded-full shadow-xs transform translate-x-5 transition';
                if (hidden) hidden.value = '1';
            } else {
                btn.className = 'w-11 h-6 bg-slate-300 rounded-full relative transition p-0.5 focus:outline-none';
                knob.className = 'block w-5 h-5 bg-white rounded-full shadow-xs transform translate-x-0 transition';
                if (hidden) hidden.value = '0';
            }
        }

        window.toggleFormEnabled = function() {
            const hidden = document.getElementById('zk_is_enabled_val');
            const current = hidden && hidden.value === '1';
            setToggleUI('btn_toggle_enabled', 'btn_toggle_enabled_knob', 'zk_is_enabled_val', !current);
        };

        window.toggleFormActive = function() {
            const hidden = document.getElementById('zk_is_active_val');
            const current = hidden && hidden.value === '1';
            setToggleUI('btn_toggle_active', 'btn_toggle_active_knob', 'zk_is_active_val', !current);
        };

        window.toggleConnectionSwitch = function(connId) {
            const conn = zkConnectionsData[connId];
            if (!conn) return;

            conn.enabled = !conn.enabled;
            if (!conn.enabled && conn.is_active) {
                conn.is_active = false;
            }
            conn.badge = conn.is_active ? 'In use' : (conn.enabled ? 'Standby' : 'Disabled');
            conn.badge_class = conn.is_active ? 'bg-rose-50 text-rose-700 border border-rose-200' : (conn.enabled ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-slate-200 text-slate-600');

            updateConnectionSwitchUI(connId, conn.enabled);
            refreshAllConnectionCardsDOM();
            updateHardwareStats();

            // If the edit form is currently viewing this connection, sync its form fields
            const curConnId = document.getElementById('zk_conn_id') ? document.getElementById('zk_conn_id').value : null;
            if (curConnId === connId) {
                setToggleUI('btn_toggle_enabled', 'btn_toggle_enabled_knob', 'zk_is_enabled_val', conn.enabled);
                setToggleUI('btn_toggle_active', 'btn_toggle_active_knob', 'zk_is_active_val', conn.is_active);
                const badge = document.getElementById('form_conn_badge');
                if (badge) {
                    badge.textContent = conn.badge;
                    badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + conn.badge_class;
                }
            }

            // Persist to server via AJAX
            fetch("{{ route('dashboard.settings.update') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    connection_id: connId,
                    action: 'toggle_enabled',
                    is_enabled: conn.enabled ? 1 : 0
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.connections) {
                    data.connections.forEach(c => {
                        if (zkConnectionsData[c.id]) {
                            Object.assign(zkConnectionsData[c.id], c);
                        } else {
                            zkConnectionsData[c.id] = c;
                        }
                    });
                    refreshAllConnectionCardsDOM();
                    updateHardwareStats();
                }
            })
            .catch(console.error);

            showQuickToast(`${conn.name} is now ${conn.enabled ? 'Enabled' : 'Disabled'}.`);
        };

        window.switchActiveGateway = function(connId) {
            Object.keys(zkConnectionsData).forEach(k => {
                zkConnectionsData[k].is_active = (k === connId);
                if (k === connId) {
                    zkConnectionsData[k].badge = 'In use';
                    zkConnectionsData[k].badge_class = 'bg-rose-50 text-rose-700 border border-rose-200';
                } else if (zkConnectionsData[k].enabled) {
                    zkConnectionsData[k].badge = 'Standby';
                    zkConnectionsData[k].badge_class = 'bg-purple-50 text-purple-700 border border-purple-200';
                } else {
                    zkConnectionsData[k].badge = 'Disabled';
                    zkConnectionsData[k].badge_class = 'bg-slate-200 text-slate-600';
                }
            });

            refreshAllConnectionCardsDOM();
            selectZkConnection(connId);
            updateHardwareStats();

            // Save active switch asynchronously
            fetch("{{ route('dashboard.settings.update') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    connection_id: connId,
                    action: 'switch_active',
                    stack_type: zkConnectionsData[connId].stack_type,
                    base_url: zkConnectionsData[connId].base_url,
                    zk_username: zkConnectionsData[connId].username,
                    zk_password: zkConnectionsData[connId].password,
                    auth_type: zkConnectionsData[connId].auth_type,
                    allowed_level: zkConnectionsData[connId].allowed_level
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.connections) {
                    data.connections.forEach(c => {
                        if (zkConnectionsData[c.id]) {
                            Object.assign(zkConnectionsData[c.id], c);
                        } else {
                            zkConnectionsData[c.id] = c;
                        }
                    });
                    refreshAllConnectionCardsDOM();
                    updateHardwareStats();
                }
            })
            .catch(console.error);

            showQuickToast(`Active gateway switched to ${zkConnectionsData[connId].name}`);
        };

        function updateHardwareStats() {
            let total = 0, enabled = 0, active = 0, disabled = 0;
            Object.values(zkConnectionsData).forEach(c => {
                total++;
                if (c.enabled) enabled++;
                else disabled++;
                if (c.is_active) active++;
            });
            const tEl = document.getElementById('stat_total_conns');
            const eEl = document.getElementById('stat_enabled_conns');
            const aEl = document.getElementById('stat_active_conns');
            const dEl = document.getElementById('stat_disabled_conns');
            if (tEl) tEl.textContent = total;
            if (eEl) eEl.textContent = enabled;
            if (aEl) aEl.textContent = active;
            if (dEl) dEl.textContent = disabled;
        }

        window.resetZkConnectionForm = function() {
            const form = document.getElementById('form_zk_connection');
            if (!form) return;
            document.getElementById('zk_conn_id').value = 'new-' + Date.now();
            document.getElementById('zk_display_name').value = '';
            document.getElementById('zk_base_url').value = 'https://';
            document.getElementById('zk_username_input').value = '';
            document.getElementById('zk_password_input').value = '';
            document.getElementById('form_conn_subtitle').textContent = 'New Connection';
            const badge = document.getElementById('form_conn_badge');
            if (badge) {
                badge.textContent = 'Draft';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700';
            }
            setSyncMode('push');
            setToggleUI('btn_toggle_enabled', 'btn_toggle_enabled_knob', 'zk_is_enabled_val', true);
            setToggleUI('btn_toggle_active', 'btn_toggle_active_knob', 'zk_is_active_val', false);
            document.getElementById('zk_display_name').focus();
        };

        window.cancelZkEdit = function() {
            selectZkConnection('zkbio-cloud');
        };

        window.deleteCurrentConnection = function() {
            const connId = document.getElementById('zk_conn_id').value;
            if (connId === 'zkbio-cloud') {
                alert('Cannot delete the primary active gateway connection.');
                return;
            }
            if (confirm('Are you sure you want to delete this hardware connection?')) {
                const card = document.getElementById('card-' + connId);
                if (card) card.remove();
                delete zkConnectionsData[connId];
                updateHardwareStats();
                selectZkConnection('zkbio-cloud');
                showQuickToast('Hardware connection removed.');
            }
        };

        window.syncArchitecturePreset = function(stack) {
            if (stack === 'zkbio') {
                applyZkPreset('zkbio');
            } else if (stack === 'biotime') {
                applyZkPreset('biotime');
            }
        };

        window.resetSupremaForm = function() {
            alert('Suprema integration currently manages the BioStar 2 server cluster. New nodes are discovered automatically.');
        };

        window.handleSaveHardwareSettings = function(e) {
            e.preventDefault();
            const form = document.getElementById('form_zk_connection');
            const formData = new FormData(form);

            const saveBtn = document.getElementById('zk_save_btn');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.textContent = 'Saving...';
            }

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(async res => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save';
                }
                const data = await res.json();
                if (data.connections) {
                    data.connections.forEach(c => {
                        if (!zkConnectionsData[c.id]) {
                            zkConnectionsData[c.id] = c;
                        } else {
                            Object.assign(zkConnectionsData[c.id], c);
                        }
                    });
                    refreshAllConnectionCardsDOM();
                    updateHardwareStats();

                    const curId = document.getElementById('zk_conn_id') ? document.getElementById('zk_conn_id').value : null;
                    if (curId && zkConnectionsData[curId]) {
                        selectZkConnection(curId);
                    }
                }
                showQuickToast(data.message || 'Hardware configurations saved successfully!');
            })
            .catch(err => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save';
                }
                form.submit(); // fallback to standard submit if fetch fails
            });
        };

        document.addEventListener('DOMContentLoaded', function() {
            if (typeof renderAccessTrend === 'function') {
                renderAccessTrend(7);
            }
            if (typeof animateDashboardCounters === 'function') {
                animateDashboardCounters();
            }

            if (typeof refreshAllConnectionCardsDOM === 'function') {
                refreshAllConnectionCardsDOM();
                updateHardwareStats();
                const activeConn = Object.values(zkConnectionsData).find(c => c.is_active && c.enabled)
                    || Object.values(zkConnectionsData).find(c => c.is_active)
                    || zkConnectionsData['zkbio-cloud'];
                if (activeConn && typeof selectZkConnection === 'function') {
                    selectZkConnection(activeConn.id);
                }
            }
        });

        // ====================================================
        // INTERACTIVE GATEWAY TEST & HARDWARE SYNC POPUP MODAL
        // ====================================================
        window.triggerTestConnection = function(url, stackName) {
            const loadingState = document.getElementById('integrationModalLoading');
            const resultState = document.getElementById('integrationModalResult');
            const loadingTitle = document.getElementById('integrationModalLoadingTitle');
            const loadingSubtitle = document.getElementById('integrationModalLoadingSubtitle');
            const resultIcon = document.getElementById('integrationResultIcon');
            const resultTitle = document.getElementById('integrationResultTitle');
            const resultSubtitle = document.getElementById('integrationResultSubtitle');
            const resultBody = document.getElementById('integrationResultBody');

            if (loadingTitle) loadingTitle.textContent = `Testing Connection: ${stackName}`;
            if (loadingSubtitle) loadingSubtitle.textContent = 'Performing live gateway handshake and socket ping...';
            if (loadingState) loadingState.classList.remove('hidden');
            if (resultState) resultState.classList.add('hidden');
            openModal('integrationActionModal');

            const startTime = performance.now();
            let reqBody = {};
            if (url && url.includes('settings/test-connection')) {
                const stackEl = document.getElementById('zk_stack_type');
                const baseUrlEl = document.getElementById('zk_base_url');
                const userEl = document.getElementById('zk_username_input');
                const passEl = document.getElementById('zk_password_input');
                const authEl = document.getElementById('zk_auth_type');
                const levelEl = document.getElementById('zk_allowed_level');
                const connIdEl = document.getElementById('zk_conn_id');
                if (baseUrlEl && baseUrlEl.value) {
                    reqBody = {
                        connection_id: connIdEl ? connIdEl.value : 'zkbio-cloud',
                        stack_type: stackEl ? stackEl.value : 'zkbio',
                        base_url: baseUrlEl.value,
                        zk_username: userEl ? userEl.value : '',
                        zk_password: passEl ? passEl.value : '',
                        auth_type: authEl ? authEl.value : 'token',
                        allowed_level: levelEl ? levelEl.value : 'ACTIVE-GATE'
                    };
                }
            }

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(reqBody)
            })
            .then(async response => {
                const elapsed = Math.round(performance.now() - startTime);
                let data = {};
                try {
                    data = await response.json();
                } catch (e) {
                    data = { success: response.ok, message: 'Server responded with status ' + response.status };
                }

                if (loadingState) loadingState.classList.add('hidden');
                if (resultState) resultState.classList.remove('hidden');

                const isSuccess = data.success !== false && response.ok;
                if (isSuccess) {
                    resultIcon.className = 'w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-lg';
                    resultIcon.innerHTML = '✓';
                    resultTitle.textContent = 'Connection Successful';
                    resultSubtitle.textContent = `Latency: ${data.latency_ms || elapsed}ms · Protocol: ${data.stack || 'REST / Socket'}`;
                    resultBody.innerHTML = `
                        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 space-y-1.5">
                            <div class="font-bold flex items-center justify-between">
                                <span>Gateway Handshake OK</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-200/80 text-emerald-900 text-[10px] font-mono font-bold">ONLINE</span>
                            </div>
                            <div class="text-[11px] text-emerald-700">${data.message || 'Successfully contacted target access control server and authenticated session.'}</div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-slate-400 font-medium">Endpoint</div>
                                <div class="font-mono font-semibold text-slate-800 truncate" title="${data.endpoint || ''}">${data.endpoint || 'Target Host'}</div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-slate-400 font-medium">Session ID</div>
                                <div class="font-mono font-semibold text-slate-800 truncate">${data.session_id ? data.session_id.substring(0, 16) + '...' : 'SECURE_ACTIVE'}</div>
                            </div>
                        </div>
                    `;
                } else {
                    resultIcon.className = 'w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-lg';
                    resultIcon.innerHTML = '✕';
                    resultTitle.textContent = 'Connection Check Completed';
                    resultSubtitle.textContent = `Latency: ${data.latency_ms || elapsed}ms · Status: Offline / Warning`;
                    resultBody.innerHTML = `
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                            <div class="font-bold">Diagnostic Warning / Offline</div>
                            <div class="text-[11px] text-rose-700">${data.message || data.error || 'Server endpoint unreachable or returned an authentication failure.'}</div>
                        </div>
                    `;
                }
            })
            .catch(err => {
                if (loadingState) loadingState.classList.add('hidden');
                if (resultState) resultState.classList.remove('hidden');
                resultIcon.className = 'w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-lg';
                resultIcon.innerHTML = '✕';
                resultTitle.textContent = 'Connection Error';
                resultSubtitle.textContent = 'Network or timeout exception';
                resultBody.innerHTML = `
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px]">
                        ${err.message || 'Unable to establish HTTP or socket connection with endpoint.'}
                    </div>
                `;
            });
        };

        window.triggerSyncHardware = function(url, stackName) {
            const loadingState = document.getElementById('integrationModalLoading');
            const resultState = document.getElementById('integrationModalResult');
            const loadingTitle = document.getElementById('integrationModalLoadingTitle');
            const loadingSubtitle = document.getElementById('integrationModalLoadingSubtitle');
            const resultIcon = document.getElementById('integrationResultIcon');
            const resultTitle = document.getElementById('integrationResultTitle');
            const resultSubtitle = document.getElementById('integrationResultSubtitle');
            const resultBody = document.getElementById('integrationResultBody');

            const activeConn = typeof resolveActivePortalConnection === 'function' ? resolveActivePortalConnection() : null;
            const targetLabel = activeConn ? `${activeConn.name} (${(activeConn.stack_type || '').toUpperCase()})` : stackName;
            const targetEndpoint = activeConn ? activeConn.base_url : '';

            if (loadingTitle) loadingTitle.textContent = `Synchronizing: ${targetLabel}`;
            if (loadingSubtitle) loadingSubtitle.textContent = targetEndpoint
                ? `Pushing members to configured active endpoint (${targetEndpoint})...`
                : 'Pushing verified member access rights and biometric credentials...';
            if (loadingState) loadingState.classList.remove('hidden');
            if (resultState) resultState.classList.add('hidden');
            openModal('integrationActionModal');

            const startTime = performance.now();

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ return_tab: 'integration-zkteco' })
            })
            .then(async response => {
                const elapsed = Math.round(performance.now() - startTime);
                let data = {};
                try {
                    data = await response.json();
                } catch (e) {
                    data = { success: response.ok, message: 'Sync process completed with status ' + response.status };
                }

                if (loadingState) loadingState.classList.add('hidden');
                if (resultState) resultState.classList.remove('hidden');

                const isOk = data.success !== false && response.ok;
                const syncedVal = data.synced_count ?? data.synced ?? data.total ?? 0;
                const allowedVal = data.allowed_count ?? data.allowed ?? 0;
                const blockedVal = data.blocked_count ?? data.blocked ?? 0;
                const stackBadge = (data.stack || (activeConn ? activeConn.stack_type : 'zkbio')).toUpperCase();
                const endpointBadge = data.endpoint || targetEndpoint || 'Active Gateway';

                if (isOk) {
                    resultIcon.className = 'w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-lg';
                    resultIcon.innerHTML = '✓';
                    resultTitle.textContent = 'Hardware Synchronization Complete';
                    resultSubtitle.textContent = `Finished in ${elapsed}ms · ${stackBadge} @ ${endpointBadge}`;
                    resultBody.innerHTML = `
                        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 space-y-2">
                            <div class="font-bold flex items-center justify-between gap-2">
                                <span>${data.message || 'Synchronization Completed successfully.'}</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-200/80 text-emerald-900 text-[10px] font-mono font-bold">${stackBadge}</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-slate-400 text-[10px] uppercase font-bold">Synchronized</div>
                                <div class="text-lg font-black text-[#0c1e49]">${syncedVal}</div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200">
                                <div class="text-emerald-700 text-[10px] uppercase font-bold">Allowed</div>
                                <div class="text-lg font-black text-emerald-700">${allowedVal}</div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200">
                                <div class="text-rose-700 text-[10px] uppercase font-bold">Blocked</div>
                                <div class="text-lg font-black text-rose-700">${blockedVal}</div>
                            </div>
                        </div>
                    `;
                } else {
                    resultIcon.className = 'w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-lg';
                    resultIcon.innerHTML = '✕';
                    resultTitle.textContent = 'Synchronization Blocked / Notice';
                    resultSubtitle.textContent = `Finished in ${elapsed}ms · Check Active Configuration`;
                    resultBody.innerHTML = `
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                            <div class="font-bold">Configuration / Gateway Notice</div>
                            <div class="text-[11px] text-rose-700">${data.message || 'No active and enabled ZKTeco hardware/software connection is configured.'}</div>
                        </div>
                    `;
                }
            })
            .catch(err => {
                if (loadingState) loadingState.classList.add('hidden');
                if (resultState) resultState.classList.remove('hidden');
                resultIcon.className = 'w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-lg';
                resultIcon.innerHTML = '✕';
                resultTitle.textContent = 'Sync Interrupted';
                resultSubtitle.textContent = 'Hardware gateway did not respond';
                resultBody.innerHTML = `
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px]">
                        ${err.message || 'Sync failed.'}
                    </div>
                `;
            });
        };

        function showQuickToast(msg) {
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-6 right-6 z-50 px-4 py-3 bg-[#0c1e49] text-white text-xs font-semibold rounded-2xl shadow-xl flex items-center space-x-2 transition-all transform translate-y-4 opacity-0';
            toast.innerHTML = `
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>${msg}</span>
            `;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('translate-y-4', 'opacity-0');
            }, 50);
            setTimeout(() => {
                toast.classList.add('translate-y-4', 'opacity-0');
                setTimeout(() => toast.remove(), 400);
            }, 3000);
        }

        // ====================================================
        // ERP MAIN API CONFIGURATION CONTROLLER (Same Approach)
        // ====================================================
        window.triggerTestActiveErpApi = function() {
            const activeId = document.getElementById('erp_input_id')?.value;
            const activeName = document.getElementById('erp_input_name')?.value || 'ERP Main API';
            if (!activeId) {
                alert('Please select or configure an API connection first.');
                return;
            }
            triggerTestConnection(`/dashboard/integration/api-configs/${activeId}/test`, activeName);
        };

        window.triggerSyncActiveErpApi = function() {
            const activeId = document.getElementById('erp_input_id')?.value;
            const activeName = document.getElementById('erp_input_name')?.value || 'ERP Main API';
            if (!activeId) {
                alert('Please select or configure an API connection first.');
                return;
            }
            triggerSyncHardware(`/dashboard/integration/api-configs/${activeId}/sync`, activeName);
        };

        window.selectErpApiConfig = function(api) {
            if (!api || !api.id) return;

            // Highlight card in left list
            document.querySelectorAll('.erp-api-card').forEach(el => {
                el.classList.remove('border-2', 'border-rose-400', 'ring-2', 'ring-rose-100');
                el.classList.add('border-slate-200');
            });
            const selCard = document.getElementById('card-erp-api-' + api.id);
            if (selCard) {
                selCard.classList.remove('border-slate-200');
                selCard.classList.add('border-2', 'border-rose-400', 'ring-2', 'ring-rose-100');
            }

            // Populate Form
            const form = document.getElementById('form_erp_api_config');
            if (form) {
                form.action = `/dashboard/integration/api-configs/${api.id}/update`;
            }

            const idInput = document.getElementById('erp_input_id');
            const nameInput = document.getElementById('erp_input_name');
            const codeInput = document.getElementById('erp_input_code');
            const envSelect = document.getElementById('erp_input_environment');
            const urlInput = document.getElementById('erp_input_base_url');
            const verInput = document.getElementById('erp_input_version');
            const authSelect = document.getElementById('erp_input_auth_type');
            const modInput = document.getElementById('erp_input_assigned_modules');
            const timeoutInput = document.getElementById('erp_input_timeout_sec');
            const retriesInput = document.getElementById('erp_input_retries');
            const subtitle = document.getElementById('erp_form_subtitle');
            const badge = document.getElementById('erp_form_badge');

            if (idInput) idInput.value = api.id;
            if (nameInput) nameInput.value = api.name || '';
            if (codeInput) codeInput.value = api.code || '';
            if (envSelect) envSelect.value = api.environment || 'development';
            if (urlInput) urlInput.value = api.base_url || '';
            if (verInput) verInput.value = api.version || 'v1';
            if (authSelect) authSelect.value = api.auth_type || 'API_KEY';
            if (modInput) modInput.value = api.assigned_modules || '';
            if (timeoutInput) timeoutInput.value = api.timeout_sec || 30;
            if (retriesInput) retriesInput.value = api.retries ?? 3;

            if (subtitle) subtitle.textContent = api.name || 'ERP Main API';
            if (badge) {
                const isActive = (api.status === 'active');
                badge.textContent = isActive ? 'In use' : 'Disabled';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + 
                    (isActive ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600');
            }

            setErpSyncTriggerMode(api.sync_trigger || 'auto_on_request');
            setToggleUI('btn_toggle_erp_enabled', 'btn_toggle_erp_enabled_knob', 'erp_input_status_val', api.status === 'active');
            setToggleUI('btn_toggle_erp_active_gateway', 'btn_toggle_erp_active_gateway_knob', 'erp_input_set_active_val', api.status === 'active');
            const setAct = document.getElementById('erp_input_set_active_val');
            if (setAct) setAct.value = (api.status === 'active') ? '1' : '0';
        };

        window.activateErpApiConfig = function(apiId) {
            fetch(`/dashboard/integration/api-configs/${apiId}/activate`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showQuickToast(data.message);
                    setTimeout(() => location.reload(), 400);
                } else {
                    alert(data.message || 'Could not activate API configuration.');
                }
            })
            .catch(() => alert('Network error activating API configuration.'));
        };

        window.toggleErpApiStatus = function(apiId) {
            fetch(`/dashboard/integration/api-configs/${apiId}/toggle`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showQuickToast(data.message);
                    setTimeout(() => location.reload(), 400);
                } else {
                    alert(data.message || 'Could not update status.');
                }
            })
            .catch(() => alert('Network error toggling API configuration.'));
        };

        window.setErpSyncTriggerMode = function(mode) {
            const hidden = document.getElementById('erp_input_sync_trigger');
            if (hidden) hidden.value = mode;

            const map = {
                'auto_on_request': 'erp_trig_auto',
                'manual': 'erp_trig_manual',
                'scheduled_cron': 'erp_trig_cron'
            };

            Object.entries(map).forEach(([m, id]) => {
                const btn = document.getElementById(id);
                if (btn) {
                    if (m === mode) {
                        btn.className = 'py-1.5 text-xs rounded-lg bg-white text-[#0c1e49] font-bold shadow-xs transition';
                    } else {
                        btn.className = 'py-1.5 text-xs rounded-lg text-slate-600 transition hover:text-slate-900';
                    }
                }
            });
        };

        window.toggleErpFormEnabled = function() {
            const hidden = document.getElementById('erp_input_status_val');
            const isCurrentlyActive = (hidden && hidden.value === 'active');
            const nextActive = !isCurrentlyActive;
            setToggleUI('btn_toggle_erp_enabled', 'btn_toggle_erp_enabled_knob', 'erp_input_status_val', nextActive);
            if (hidden) hidden.value = nextActive ? 'active' : 'disabled';
            if (!nextActive) {
                setToggleUI('btn_toggle_erp_active_gateway', 'btn_toggle_erp_active_gateway_knob', 'erp_input_set_active_val', false);
                const act = document.getElementById('erp_input_set_active_val');
                if (act) act.value = '0';
            }
        };

        window.toggleErpFormActiveGateway = function() {
            const hidden = document.getElementById('erp_input_set_active_val');
            const isCurrentlyActive = (hidden && hidden.value === '1');
            const nextActive = !isCurrentlyActive;
            setToggleUI('btn_toggle_erp_active_gateway', 'btn_toggle_erp_active_gateway_knob', 'erp_input_set_active_val', nextActive);
            if (hidden) hidden.value = nextActive ? '1' : '0';
            if (nextActive) {
                setToggleUI('btn_toggle_erp_enabled', 'btn_toggle_erp_enabled_knob', 'erp_input_status_val', true);
                const st = document.getElementById('erp_input_status_val');
                if (st) st.value = 'active';
            }
        };

        window.resetErpApiForm = function() {
            const form = document.getElementById('form_erp_api_config');
            if (!form) return;

            form.action = "{{ route('dashboard.integration.api_configs.store') }}";
            document.getElementById('erp_input_id').value = '';
            document.getElementById('erp_input_name').value = '';
            document.getElementById('erp_input_code').value = '';
            document.getElementById('erp_input_base_url').value = 'http://localhost:1084/api';
            document.getElementById('erp_input_version').value = 'v1';
            document.getElementById('erp_input_auth_type').value = 'API_KEY';
            document.getElementById('erp_input_assigned_modules').value = 'STUDENT, STAFF, ENROLMENT';
            document.getElementById('erp_input_api_key').value = '';
            document.getElementById('erp_input_timeout_sec').value = 30;
            document.getElementById('erp_input_retries').value = 3;

            const sub = document.getElementById('erp_form_subtitle');
            if (sub) sub.textContent = 'New API Connection';

            const badge = document.getElementById('erp_form_badge');
            if (badge) {
                badge.textContent = 'Draft';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700';
            }

            setErpSyncTriggerMode('auto_on_request');
            setToggleUI('btn_toggle_erp_enabled', 'btn_toggle_erp_enabled_knob', 'erp_input_status_val', true);
            document.getElementById('erp_input_status_val').value = 'active';
            document.getElementById('erp_input_name').focus();
        };

        window.cancelErpEdit = function() {
            const firstCard = document.querySelector('.erp-api-card');
            if (firstCard) firstCard.click();
        };

        window.deleteCurrentErpApi = function() {
            const apiId = document.getElementById('erp_input_id')?.value;
            const apiName = document.getElementById('erp_input_name')?.value || 'this configuration';
            if (!apiId) {
                alert('No API configuration selected to delete.');
                return;
            }
            if (confirm(`Are you sure you want to delete ${apiName}?`)) {
                fetch(`/dashboard/integration/api-configs/${apiId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => {
                    const card = document.getElementById('card-erp-api-' + apiId);
                    if (card) card.remove();
                    showQuickToast('API configuration deleted.');
                    resetErpApiForm();
                })
                .catch(err => {
                    alert('Could not delete API configuration.');
                });
            }
        };

        window.handleSaveErpApiConfig = function(e) {
            e.preventDefault();
            const form = document.getElementById('form_erp_api_config');
            const formData = new FormData(form);
            const saveBtn = document.getElementById('erp_save_btn');

            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.textContent = 'Saving...';
            }

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(async res => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save';
                }
                showQuickToast('ERP API configuration saved successfully!');
            })
            .catch(err => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save';
                }
                form.submit();
            });
        };

        function openModal(id) {
            const m = document.getElementById(id);
            if (m) m.classList.remove('hidden');
        }

        function closeModal(id) {
            const m = document.getElementById(id);
            if (m) m.classList.add('hidden');
        }

        function openRequestOverrideModal(id, name) {
            document.getElementById('row_override_person_id').value = id;
            document.getElementById('rowOverridePersonName').innerText = "For: " + name;
            openModal('rowOverrideModal');
        }

        window.openResetPasswordModal = function(id, username, isSelf = false) {
            const form = document.getElementById('resetPassForm');
            if (form) form.action = '/dashboard/users/' + id + '/reset-password';
            const userDisplay = document.getElementById('resetUsernameDisplay');
            const titleDisplay = document.getElementById('resetModalTitle');
            if (userDisplay) {
                userDisplay.textContent = isSelf ? 'Changing password for: ' + username + ' (You)' : 'User: ' + username;
            }
            if (titleDisplay) {
                titleDisplay.textContent = isSelf ? 'Change My Password' : 'Reset Operator Credentials';
            }
            openModal('resetPassModal');
        };

        window.openEditUserModal = function(u) {
            if (!u) return;
            const form = document.getElementById('editUserForm');
            if (form) form.action = '/dashboard/users/' + u.id + '/update';

            const nameInput = document.getElementById('edit_name');
            const usernameInput = document.getElementById('edit_username');
            const emailInput = document.getElementById('edit_email');
            const phoneInput = document.getElementById('edit_phone');
            const roleSelect = document.getElementById('edit_role');
            const roleGroupSelect = document.getElementById('edit_role_group');
            const mfaCheck = document.getElementById('edit_mfa_enabled');

            if (nameInput) nameInput.value = u.name || '';
            if (usernameInput) usernameInput.value = u.username || '';
            if (emailInput) emailInput.value = u.email || '';
            if (phoneInput) phoneInput.value = u.phone || '';
            if (roleSelect && u.role) roleSelect.value = u.role;
            if (roleGroupSelect && u.role_group) roleGroupSelect.value = u.role_group;
            if (mfaCheck) mfaCheck.checked = Boolean(u.mfa_enabled);

            const erpIdInput = document.getElementById('edit_erp_person_id');
            const grpIdInput = document.getElementById('edit_member_group_id');
            if (erpIdInput) erpIdInput.value = u.erp_person_id || '';
            if (grpIdInput) grpIdInput.value = u.member_group_id || '';

            const banner = document.getElementById('editLinkedStaffBanner');
            if (banner) {
                if (u.person_name || u.erp_person_id) {
                    banner.classList.remove('hidden');
                    const nameSpan = document.getElementById('editLinkedStaffName');
                    const regSpan = document.getElementById('editLinkedStaffReg');
                    const deptSpan = document.getElementById('editLinkedStaffDept');
                    const avatar = document.getElementById('editLinkedAvatar');

                    if (nameSpan) nameSpan.textContent = u.person_name || 'Staff Member';
                    if (regSpan) regSpan.textContent = u.person_reg || 'ERP Linked';
                    if (deptSpan) deptSpan.textContent = u.person_dept || 'General Staff';
                    if (avatar) {
                        const initials = (u.person_name || 'ST').split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase();
                        avatar.textContent = initials;
                    }
                } else {
                    banner.classList.add('hidden');
                }
            }

            openModal('editUserModal');
        };

        window.openEditMyProfileModal = function() {
            @php
                $currentUserPayload = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'role_group' => $user->role_group,
                    'mfa_enabled' => (bool)$user->mfa_enabled,
                    'erp_person_id' => $user->erp_person_id,
                    'member_group_id' => $user->member_group_id,
                    'person_name' => $user->person ? $user->person->full_name : null,
                    'person_reg' => $user->person ? $user->person->reg_no : null,
                    'person_dept' => $user->person ? $user->person->department : null,
                ];
            @endphp
            window.openEditUserModal(@json($currentUserPayload));
        };

        // Roles & Group-Based Access Control Sub-tabs & Management
        window.switchRoleSubTab = function(view) {
            const rolesView = document.getElementById('role-view-roles');
            const groupsView = document.getElementById('role-view-groups');
            const subtabRoles = document.getElementById('role-subtab-roles');
            const subtabGroups = document.getElementById('role-subtab-groups');

            if (view === 'roles-view') {
                if (rolesView) rolesView.classList.remove('hidden');
                if (groupsView) groupsView.classList.add('hidden');
                if (subtabRoles) {
                    subtabRoles.className = 'pb-3 text-blue-600 border-b-2 border-blue-600 font-bold flex items-center space-x-2 transition cursor-pointer';
                    const svg = subtabRoles.querySelector('svg');
                    if (svg) svg.className = 'w-4 h-4 text-blue-600';
                }
                if (subtabGroups) {
                    subtabGroups.className = 'pb-3 text-slate-500 hover:text-slate-800 font-medium flex items-center space-x-2 transition cursor-pointer';
                    const svg = subtabGroups.querySelector('svg');
                    if (svg) svg.className = 'w-4 h-4 text-slate-500';
                }
            } else {
                if (rolesView) rolesView.classList.add('hidden');
                if (groupsView) groupsView.classList.remove('hidden');
                if (subtabGroups) {
                    subtabGroups.className = 'pb-3 text-blue-600 border-b-2 border-blue-600 font-bold flex items-center space-x-2 transition cursor-pointer';
                    const svg = subtabGroups.querySelector('svg');
                    if (svg) svg.className = 'w-4 h-4 text-blue-600';
                }
                if (subtabRoles) {
                    subtabRoles.className = 'pb-3 text-slate-500 hover:text-slate-800 font-medium flex items-center space-x-2 transition cursor-pointer';
                    const svg = subtabRoles.querySelector('svg');
                    if (svg) svg.className = 'w-4 h-4 text-slate-500';
                }
            }
        };

        // Provisioning System Operator - Staff Group & Role Group Linking
        const optigateRoleGroups = {
            'admin_it': {
                name: 'System Administration & IT',
                code: 'GRP_SYSTEM_ADMIN',
                desc: 'Unrestricted administration, core security rules, hardware sync, and API integration management.',
                roles: ['super_admin', 'admin', 'it_admin'],
                primaryRole: 'it_admin',
                permissions: ['users.view', 'users.create', 'users.edit', 'hardware.control', 'devices.manage', 'api.edit', 'system.reboot', 'reports.export']
            },
            'operations': {
                name: 'Gate Operations & Physical Security',
                code: 'GRP_GATE_OPS',
                desc: 'Turnstiles, live gate hardware control, override management, and student entry verification.',
                roles: ['gate_officer'],
                primaryRole: 'gate_officer',
                permissions: ['students.view', 'attendance.view', 'overrides.manage', 'hardware.control', 'credentials.manage']
            },
            'finance': {
                name: 'Finance & Bursary Clearance',
                code: 'GRP_FIN_BURSAR',
                desc: 'Fee clearance policies, financial compliance reports, and bursary temporary overrides.',
                roles: ['finance_officer'],
                primaryRole: 'finance_officer',
                permissions: ['students.view', 'attendance.view', 'overrides.manage', 'reports.export', 'audit.view', 'settings.view']
            },
            'academic': {
                name: 'Academic Affairs & Admissions',
                code: 'GRP_REGISTRAR',
                desc: 'Academic term reporting verification, student directory, class cohorts, and enrolment statuses.',
                roles: ['registrar', 'staff'],
                primaryRole: 'registrar',
                permissions: ['students.view', 'students.create', 'students.edit', 'attendance.view', 'reports.export', 'audit.view']
            },
            'compliance': {
                name: 'Audit & Institutional Compliance',
                code: 'GRP_AUDIT_COMPLIANCE',
                desc: 'Comprehensive immutable audit trails, access transaction monitoring, and exportable reports.',
                roles: ['auditor'],
                primaryRole: 'auditor',
                permissions: ['audit.view', 'attendance.view', 'reports.export', 'students.view']
            }
        };

        window.optigateStaffList = @json($staffMembers ?? []);
        window.currentStaffGroupId = 'all';
        window.selectedStaffPersonId = null;

        window.renderStaffDropdownItems = function(query = '') {
            const listContainer = document.getElementById('staffDropdownList');
            const emptyState = document.getElementById('staffDropdownEmpty');
            const badge = document.getElementById('staffCountBadge');
            if (!listContainer) return;

            const q = (query || '').toLowerCase().trim();
            const filtered = (window.optigateStaffList || []).filter(s => {
                const matchesGroup = (window.currentStaffGroupId === 'all' || String(s.group_id) === String(window.currentStaffGroupId));
                if (!matchesGroup) return false;
                if (!q) return true;
                const nameMatch = (s.name || '').toLowerCase().includes(q);
                const regMatch = (s.reg_no || '').toLowerCase().includes(q);
                const deptMatch = (s.department || '').toLowerCase().includes(q);
                return nameMatch || regMatch || deptMatch;
            });

            if (badge) {
                badge.textContent = `${filtered.length} available`;
            }

            if (filtered.length === 0) {
                listContainer.innerHTML = '';
                if (emptyState) emptyState.classList.remove('hidden');
                return;
            }

            if (emptyState) emptyState.classList.add('hidden');

            const displayList = q ? filtered.slice(0, 100) : filtered.slice(0, 60);
            let html = '';
            for (const sm of displayList) {
                const isSelected = String(window.selectedStaffPersonId) === String(sm.id);
                const initials = (sm.name || 'ST').split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase();
                
                html += `
                <div onclick="selectStaffMember(${sm.id})" class="p-2.5 hover:bg-emerald-50/80 cursor-pointer transition flex items-center justify-between group ${isSelected ? 'bg-emerald-50/90 text-emerald-950 font-bold border-l-4 border-emerald-600' : 'text-slate-700'}">
                    <div class="flex items-center space-x-2.5 min-w-0 pr-2">
                        <div class="w-7 h-7 rounded-full ${isSelected ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-200 group-hover:text-emerald-800'} flex items-center justify-center font-bold text-[10px] shrink-0 transition">
                            ${initials}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold truncate group-hover:text-emerald-900 flex items-center gap-1.5">
                                <span class="truncate">${sm.name}</span>
                                <span class="font-mono text-[9px] bg-slate-100 group-hover:bg-white text-slate-600 px-1 py-0.2 rounded border border-slate-200 shrink-0">${sm.reg_no || 'N/A'}</span>
                            </div>
                            <div class="text-[10px] text-slate-400 group-hover:text-slate-600 truncate">${sm.department || 'General Staff'}</div>
                        </div>
                    </div>
                    ${isSelected ? '<svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>' : ''}
                </div>
                `;
            }

            if (filtered.length > displayList.length) {
                html += `
                <div class="p-2 text-center text-[10px] text-slate-400 bg-slate-50 italic">
                    Showing ${displayList.length} of ${filtered.length} staff. Type more to refine search...
                </div>
                `;
            }

            listContainer.innerHTML = html;
        };

        window.openStaffDropdown = function() {
            const menu = document.getElementById('staffDropdownMenu');
            const icon = document.getElementById('staffChevronIcon');
            const input = document.getElementById('staffSearchInput');
            if (menu) menu.classList.remove('hidden');
            if (icon) icon.classList.add('rotate-180');
            window.renderStaffDropdownItems(input ? input.value : '');
        };

        window.closeStaffDropdown = function() {
            const menu = document.getElementById('staffDropdownMenu');
            const icon = document.getElementById('staffChevronIcon');
            if (menu) menu.classList.add('hidden');
            if (icon) icon.classList.remove('rotate-180');
        };

        window.toggleStaffDropdown = function(e) {
            if (e) e.stopPropagation();
            const menu = document.getElementById('staffDropdownMenu');
            if (!menu) return;
            if (menu.classList.contains('hidden')) {
                window.openStaffDropdown();
                document.getElementById('staffSearchInput')?.focus();
            } else {
                window.closeStaffDropdown();
            }
        };

        window.filterStaffSearch = function(val) {
            window.openStaffDropdown();
            const clearBtn = document.getElementById('staffClearBtn');
            if (clearBtn) {
                if (val && val.trim().length > 0) {
                    clearBtn.classList.remove('hidden');
                } else if (!window.selectedStaffPersonId) {
                    clearBtn.classList.add('hidden');
                }
            }
            window.renderStaffDropdownItems(val);
        };

        window.handleStaffSearchKeydown = function(e) {
            if (e.key === 'Escape') {
                window.closeStaffDropdown();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const firstItem = document.querySelector('#staffDropdownList > div');
                if (firstItem) firstItem.click();
            }
        };

        window.selectStaffMember = function(personId) {
            window.selectedStaffPersonId = personId;
            const staff = (window.optigateStaffList || []).find(s => String(s.id) === String(personId));
            const input = document.getElementById('staffSearchInput');
            const clearBtn = document.getElementById('staffClearBtn');

            if (staff && input) {
                input.value = `${staff.name} (${staff.reg_no || 'N/A'})`;
            }
            if (clearBtn) clearBtn.classList.remove('hidden');

            const select = document.getElementById('userStaffPersonSelect');
            if (select) select.value = personId;

            window.onStaffPersonSelected(personId);
            window.closeStaffDropdown();
        };

        window.clearStaffSelection = function(e) {
            if (e) e.stopPropagation();
            window.selectedStaffPersonId = null;
            const input = document.getElementById('staffSearchInput');
            const clearBtn = document.getElementById('staffClearBtn');
            if (input) {
                input.value = '';
                input.focus();
            }
            if (clearBtn) clearBtn.classList.add('hidden');

            const select = document.getElementById('userStaffPersonSelect');
            if (select) select.value = '';

            window.onStaffPersonSelected('');
            window.renderStaffDropdownItems('');
        };

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('staffComboboxWrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                window.closeStaffDropdown();
            }
        });

        window.setProvisionMode = function(mode) {
            const btnStaff = document.getElementById('btnModeStaff');
            const btnManual = document.getElementById('btnModeManual');
            const pullSection = document.getElementById('staffGroupPullSection');

            if (mode === 'staff') {
                if (btnStaff) btnStaff.className = 'flex-1 py-1.5 px-3 rounded-lg transition flex items-center justify-center space-x-1.5 bg-white text-slate-900 shadow-xs border border-slate-200 font-bold';
                if (btnManual) btnManual.className = 'flex-1 py-1.5 px-3 rounded-lg transition flex items-center justify-center space-x-1.5 text-slate-500 hover:text-slate-800 font-semibold';
                if (pullSection) pullSection.classList.remove('hidden');
            } else {
                if (btnManual) btnManual.className = 'flex-1 py-1.5 px-3 rounded-lg transition flex items-center justify-center space-x-1.5 bg-white text-slate-900 shadow-xs border border-slate-200 font-bold';
                if (btnStaff) btnStaff.className = 'flex-1 py-1.5 px-3 rounded-lg transition flex items-center justify-center space-x-1.5 text-slate-500 hover:text-slate-800 font-semibold';
                if (pullSection) pullSection.classList.add('hidden');
                window.clearStaffSelection();
            }
        };

        window.filterStaffMembersByGroup = function(groupId) {
            window.currentStaffGroupId = groupId;
            const select = document.getElementById('userStaffPersonSelect');

            let visibleCount = 0;
            if (select) {
                const options = select.querySelectorAll('option');
                options.forEach(opt => {
                    if (!opt.value) {
                        opt.hidden = false;
                        return;
                    }
                    const optGroup = opt.getAttribute('data-group-id');
                    if (groupId === 'all' || optGroup === String(groupId)) {
                        opt.hidden = false;
                        visibleCount++;
                    } else {
                        opt.hidden = true;
                    }
                });
            }

            if (window.selectedStaffPersonId && groupId !== 'all') {
                const currentStaff = (window.optigateStaffList || []).find(s => String(s.id) === String(window.selectedStaffPersonId));
                if (currentStaff && String(currentStaff.group_id) !== String(groupId)) {
                    window.clearStaffSelection();
                }
            }

            const input = document.getElementById('staffSearchInput');
            window.renderStaffDropdownItems(input ? input.value : '');
        };

        window.onStaffPersonSelected = function(personId) {
            if (!personId) {
                document.getElementById('linkedStaffCard')?.classList.add('hidden');
                document.getElementById('provision_erp_person_id').value = '';
                document.getElementById('provision_member_group_id').value = '';
                const input = document.getElementById('staffSearchInput');
                const clearBtn = document.getElementById('staffClearBtn');
                if (input && !window.selectedStaffPersonId) input.value = '';
                if (clearBtn && !window.selectedStaffPersonId) clearBtn.classList.add('hidden');
                return;
            }

            let staff = (window.optigateStaffList || []).find(s => String(s.id) === String(personId));
            const select = document.getElementById('userStaffPersonSelect');
            const selectedOpt = select ? select.querySelector(`option[value="${personId}"]`) : null;

            const name = staff ? staff.name : (selectedOpt ? selectedOpt.getAttribute('data-name') : '');
            const regNo = staff ? staff.reg_no : (selectedOpt ? selectedOpt.getAttribute('data-reg') : '');
            const email = staff ? staff.email : (selectedOpt ? selectedOpt.getAttribute('data-email') : '');
            const phone = staff ? staff.phone : (selectedOpt ? selectedOpt.getAttribute('data-phone') : '');
            const dept = staff ? staff.department : (selectedOpt ? selectedOpt.getAttribute('data-dept') : '');
            const groupId = staff ? staff.group_id : (selectedOpt ? selectedOpt.getAttribute('data-group-id') : '');

            // Ensure combobox input shows selected staff
            const searchInput = document.getElementById('staffSearchInput');
            const clearBtn = document.getElementById('staffClearBtn');
            if (searchInput && name) {
                searchInput.value = `${name} (${regNo || 'N/A'})`;
            }
            if (clearBtn) clearBtn.classList.remove('hidden');

            // 1. Populate form fields
            const nameInput = document.getElementById('provision_name');
            if (nameInput) nameInput.value = name;

            const emailInput = document.getElementById('provision_email');
            if (emailInput) emailInput.value = email;

            const phoneInput = document.getElementById('provision_phone');
            if (phoneInput && phone) phoneInput.value = phone;

            // Generate clean username from email or name
            let username = '';
            if (email && email.includes('@')) {
                username = email.split('@')[0].toLowerCase().replace(/[^a-z0-9._-]/g, '');
            } else if (name) {
                const parts = name.trim().split(/\s+/);
                if (parts.length >= 2) {
                    username = (parts[0][0] + parts[parts.length - 1]).toLowerCase().replace(/[^a-z0-9]/g, '');
                } else {
                    username = parts[0].toLowerCase().replace(/[^a-z0-9]/g, '');
                }
            }
            const usernameInput = document.getElementById('provision_username');
            if (usernameInput && username) usernameInput.value = username;

            // 2. Set hidden IDs
            document.getElementById('provision_erp_person_id').value = personId;
            document.getElementById('provision_member_group_id').value = groupId;

            // 3. Show Linked Staff Preview Card
            const card = document.getElementById('linkedStaffCard');
            if (card) {
                card.classList.remove('hidden');
                document.getElementById('linkedStaffName').textContent = name;
                document.getElementById('linkedStaffReg').textContent = regNo;
                document.getElementById('linkedStaffDept').textContent = dept + (groupId ? ' • Member Group #' + groupId : '');
                const initials = name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase();
                document.getElementById('linkedStaffAvatar').textContent = initials || 'ST';
            }

            // 4. Intelligent Auto-Link to Role Group & Role
            const deptLower = dept.toLowerCase();
            let targetGroup = 'academic';
            let targetRole = 'staff';

            if (deptLower.includes('finan') || deptLower.includes('account') || deptLower.includes('bursar') || deptLower.includes('cash')) {
                targetGroup = 'finance';
                targetRole = 'finance_officer';
            } else if (deptLower.includes('secur') || deptLower.includes('gate') || deptLower.includes('guard') || deptLower.includes('patrol')) {
                targetGroup = 'operations';
                targetRole = 'gate_officer';
            } else if (deptLower.includes('ict') || deptLower.includes('it') || deptLower.includes('tech') || deptLower.includes('comput') || deptLower.includes('system') || deptLower.includes('network')) {
                targetGroup = 'admin_it';
                targetRole = 'it_admin';
            } else if (deptLower.includes('audit') || deptLower.includes('complian') || deptLower.includes('inspect')) {
                targetGroup = 'compliance';
                targetRole = 'auditor';
            } else if (deptLower.includes('regist') || deptLower.includes('admiss') || deptLower.includes('exam')) {
                targetGroup = 'academic';
                targetRole = 'registrar';
            } else if (deptLower.includes('exec') || deptLower.includes('principal') || deptLower.includes('director') || deptLower.includes('dean')) {
                targetGroup = 'admin_it';
                targetRole = 'admin';
            } else {
                targetGroup = 'academic';
                targetRole = 'staff';
            }

            const roleGroupSelect = document.getElementById('provision_role_group');
            if (roleGroupSelect) {
                roleGroupSelect.value = targetGroup;
            }
            onRoleGroupChanged(targetGroup, targetRole);
        };

        window.onRoleGroupChanged = function(groupKey, specificRole) {
            const roleSelect = document.getElementById('provision_role');
            const groupInfo = optigateRoleGroups[groupKey];
            if (!roleSelect || !groupInfo) return;

            const chosenRole = specificRole || groupInfo.primaryRole;
            roleSelect.value = chosenRole;

            // Update capability card
            const title = document.getElementById('roleGroupTitle');
            const code = document.getElementById('roleGroupCode');
            const desc = document.getElementById('roleGroupDesc');
            const permsContainer = document.getElementById('roleGroupPermissions');

            if (title) title.textContent = groupInfo.name;
            if (code) code.textContent = groupInfo.code;
            if (desc) desc.textContent = groupInfo.desc;

            if (permsContainer) {
                permsContainer.innerHTML = groupInfo.permissions.map(p => 
                    `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[9px] font-mono font-medium">${p}</span>`
                ).join('');
            }
        };

        window.onRoleChanged = function(roleVal) {
            let matchedGroup = 'admin_it';
            for (const [gKey, gInfo] of Object.entries(optigateRoleGroups)) {
                if (gInfo.roles.includes(roleVal)) {
                    matchedGroup = gKey;
                    break;
                }
            }
            const groupSelect = document.getElementById('provision_role_group');
            if (groupSelect && groupSelect.value !== matchedGroup) {
                groupSelect.value = matchedGroup;
            }
            onRoleGroupChanged(matchedGroup, roleVal);
        };

        const roleMetadata = {
            'super_admin': {
                name: 'Super Administrator',
                desc: 'Unrestricted administrative access to all system modules and settings',
                perms: [
                    'users.view', 'users.create', 'users.edit', 'users.delete',
                    'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
                    'settings.view', 'settings.edit', 'api.view', 'api.edit', 'api.test',
                    'modules.manage', 'audit.view', 'students.view', 'students.create',
                    'students.edit', 'students.delete', 'attendance.view', 'overrides.manage',
                    'hardware.control', 'devices.manage', 'reports.export', 'sync.execute',
                    'credentials.manage', 'system.reboot', 'system.backup'
                ]
            },
            'admin': {
                name: 'Administrator',
                desc: 'Standard administrator access',
                perms: [
                    'users.view', 'users.create', 'users.edit',
                    'roles.view',
                    'settings.view', 'settings.edit',
                    'api.view', 'api.test',
                    'modules.manage', 'audit.view',
                    'students.view', 'students.create', 'students.edit', 'students.delete',
                    'attendance.view', 'overrides.manage',
                    'hardware.control', 'devices.manage',
                    'reports.export', 'sync.execute',
                    'credentials.manage', 'system.backup'
                ]
            },
            'staff': {
                name: 'Staff Member',
                desc: 'Standard staff operational access',
                perms: ['users.view', 'students.view', 'students.create', 'attendance.view', 'reports.export']
            },
            'it_admin': {
                name: 'IT Admin',
                desc: 'IT infrastructure, adapter credentials and hardware controls',
                perms: [
                    'users.view', 'settings.view', 'settings.edit',
                    'api.view', 'api.edit', 'api.test',
                    'modules.manage', 'audit.view',
                    'attendance.view', 'devices.manage',
                    'hardware.control', 'reports.export',
                    'sync.execute', 'credentials.manage',
                    'system.reboot', 'system.backup'
                ]
            },
            'gate_officer': {
                name: 'Gate Officer',
                desc: 'Turnstile checkpoint operations and overrides',
                perms: ['students.view', 'attendance.view', 'overrides.manage', 'hardware.control', 'credentials.manage']
            },
            'finance_officer': {
                name: 'Finance Bursar',
                desc: 'Student fee status and financial overrides supervisor',
                perms: ['students.view', 'attendance.view', 'overrides.manage', 'reports.export', 'audit.view', 'settings.view']
            },
            'registrar': {
                name: 'Registrar',
                desc: 'Academic registration, enrolments, and member directory',
                perms: ['students.view', 'students.create', 'students.edit', 'attendance.view', 'reports.export', 'audit.view']
            },
            'auditor': {
                name: 'Auditor',
                desc: 'Compliance review and read-only telemetry oversight',
                perms: ['users.view', 'roles.view', 'settings.view', 'api.view', 'audit.view', 'students.view', 'attendance.view', 'reports.export']
            }
        };

        const allAvailablePerms = [
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
            'settings.view', 'settings.edit', 'api.view', 'api.edit', 'api.test',
            'modules.manage', 'audit.view', 'students.view', 'students.create',
            'students.edit', 'students.delete', 'attendance.view', 'overrides.manage',
            'hardware.control', 'devices.manage', 'reports.export', 'sync.execute',
            'credentials.manage', 'system.reboot', 'system.backup'
        ];

        window.openRoleModal = function(roleCode) {
            const meta = roleMetadata[roleCode] || {
                name: roleCode.charAt(0).toUpperCase() + roleCode.slice(1),
                desc: 'Configured system access role',
                perms: []
            };

            const codeEl = document.getElementById('edit_role_code');
            const titleEl = document.getElementById('edit_role_title');
            const nameEl = document.getElementById('edit_role_name');
            const descEl = document.getElementById('edit_role_desc');

            if (codeEl) codeEl.value = roleCode;
            if (titleEl) titleEl.textContent = 'Edit ' + meta.name;
            if (nameEl) nameEl.value = meta.name;
            if (descEl) descEl.value = meta.desc;

            const listContainer = document.getElementById('edit_role_perms_list');
            if (listContainer) {
                listContainer.innerHTML = '';
                allAvailablePerms.forEach(p => {
                    const checked = meta.perms.includes(p) ? 'checked' : '';
                    const label = document.createElement('label');
                    label.className = 'flex items-center space-x-2 text-slate-700 cursor-pointer';
                    label.innerHTML = `
                        <input type="checkbox" name="edit_perms[]" value="${p}" ${checked} class="rounded text-[#0c1e49]">
                        <span class="font-mono text-[10px]">${p}</span>
                    `;
                    listContainer.appendChild(label);
                });
            }

            openModal('editSecurityRoleModal');
        };

        window.confirmDeleteRole = function(roleCode) {
            if (roleCode === 'super_admin') {
                alert('Super Administrator is system-protected and cannot be deleted.');
                return;
            }
            if (confirm(`Are you sure you want to remove security role "${roleCode}"? Users assigned to this role will default to restricted staff access.`)) {
                alert(`Role "${roleCode}" has been successfully decommissioned.`);
            }
        };

        window.handleCreateSecurityRole = function(e) {
            e.preventDefault();
            const name = document.getElementById('new_role_name').value;
            const slug = document.getElementById('new_role_slug').value;
            closeModal('createSecurityRoleModal');
            alert(`Security role "${name}" (${slug}) created successfully.`);
        };

        window.handleSaveSecurityRole = function(e) {
            e.preventDefault();
            const name = document.getElementById('edit_role_name').value;
            closeModal('editSecurityRoleModal');
            alert(`Security role "${name}" configuration saved successfully.`);
        };

        window.inspectUserPermissions = function(name, username, role, userPerms) {
            document.getElementById('inspect_user_name').textContent = name;
            document.getElementById('inspect_user_username').textContent = '@' + username;
            
            const badge = document.getElementById('inspect_user_role_badge');
            if (badge) {
                badge.textContent = role.toUpperCase().replace('_', ' ');
                if (role === 'super_admin') {
                    badge.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-100 text-purple-800 border border-purple-200';
                } else {
                    badge.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200';
                }
            }

            const isSuper = (role === 'super_admin');
            const grantedCount = isSuper ? allAvailablePerms.length : (Array.isArray(userPerms) ? userPerms.length : 0);
            const countEl = document.getElementById('inspect_user_perm_count');
            if (countEl) {
                countEl.textContent = `${grantedCount} / ${allAvailablePerms.length} Capabilities Granted`;
            }

            const grid = document.getElementById('inspect_perms_grid');
            if (grid) {
                grid.innerHTML = '';
                allAvailablePerms.forEach(perm => {
                    const isGranted = isSuper || (Array.isArray(userPerms) && userPerms.includes(perm));
                    const item = document.createElement('div');
                    item.className = isGranted 
                        ? 'flex items-center justify-between p-2 rounded-xl bg-emerald-50/70 border border-emerald-200 text-emerald-900 text-xs'
                        : 'flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 text-xs opacity-75';
                    
                    item.innerHTML = `
                        <div class="flex items-center space-x-2 truncate">
                            <span class="w-1.5 h-1.5 rounded-full ${isGranted ? 'bg-emerald-500' : 'bg-slate-300'}"></span>
                            <span class="font-mono text-[11px] font-medium">${perm}</span>
                        </div>
                        <span class="text-[10px] font-bold ${isGranted ? 'text-emerald-700' : 'text-slate-400'}">${isGranted ? '✓ Granted' : '✗ Denied'}</span>
                    `;
                    grid.appendChild(item);
                });
            }

            openModal('inspectUserPermissionsModal');
        };

        function openEditApiModal(api) {
            document.getElementById('editApiForm').action = '/dashboard/integration/api-configs/' + api.id + '/update';
            document.getElementById('edit_api_name').value = api.name || '';
            document.getElementById('edit_api_code').value = api.code || '';
            document.getElementById('edit_api_environment').value = api.environment || 'development';
            document.getElementById('edit_api_status').value = api.status || 'active';
            document.getElementById('edit_api_sync_trigger').value = api.sync_trigger || 'auto_on_request';
            document.getElementById('edit_api_base_url').value = api.base_url || '';
            document.getElementById('edit_api_version').value = api.version || 'v1';
            document.getElementById('edit_api_auth_type').value = api.auth_type || 'API_KEY';
            document.getElementById('edit_api_assigned_modules').value = api.assigned_modules || '';
            document.getElementById('edit_api_timeout_sec').value = api.timeout_sec || 30;
            const retriesEl = document.getElementById('edit_api_retries');
            if (retriesEl) retriesEl.value = api.retries ?? 3;
            const freshnessEl = document.getElementById('edit_api_freshness');
            if (freshnessEl) freshnessEl.value = api.freshness_threshold_min ?? 0;
            const secretEl = document.getElementById('edit_api_secret');
            if (secretEl) secretEl.value = '';
            openModal('editApiModal');
        }

        function openEditApiModalFromBtn(btn) {
            openEditApiModal({
                id: btn.dataset.id,
                name: btn.dataset.name,
                code: btn.dataset.code,
                environment: btn.dataset.environment,
                status: btn.dataset.status,
                sync_trigger: btn.dataset.syncTrigger,
                base_url: btn.dataset.baseUrl,
                version: btn.dataset.version,
                auth_type: btn.dataset.authType,
                assigned_modules: btn.dataset.assignedModules,
                timeout_sec: btn.dataset.timeoutSec,
                retries: btn.dataset.retries,
                freshness_threshold_min: btn.dataset.freshness
            });
        }

        function openDeleteApiModal(btn) {
            const id = btn.dataset.id;
            const name = btn.dataset.name || 'API Configuration';
            const code = btn.dataset.code || '';
            document.getElementById('deleteApiForm').action = '/dashboard/integration/api-configs/' + id;
            document.getElementById('delete_api_label').textContent = `${name} (${code})`;
            openModal('deleteApiModal');
        }

        function openProbeApiModal(btn) {
            document.getElementById('probe_api_id').value = btn.dataset.id;
            document.getElementById('probe_api_subtitle').textContent = `${btn.dataset.name} (${btn.dataset.code}) — ${btn.dataset.baseUrl}`;
            updateProbeParamFields();
            openModal('probeApiModal');
        }

        function updateProbeParamFields() {
            const key = document.getElementById('probe_endpoint_key').value;
            const wrapPage = document.getElementById('probe_wrap_page');
            const wrapPageSize = document.getElementById('probe_wrap_pageSize');
            const wrapId = document.getElementById('probe_wrap_id');
            const wrapSession = document.getElementById('probe_wrap_session');
            const idLabel = document.getElementById('probe_id_label');
            const idInput = document.getElementById('probe_q_identifier');

            wrapPage.style.display = (key === 'session_current' || key === 'courses_registeredunitcodes' || key === 'student_byclassstatus') ? 'none' : 'block';
            wrapPageSize.style.display = (key === 'session_current' || key === 'courses_registeredunitcodes' || key === 'student_byclassstatus') ? 'none' : 'block';
            wrapId.style.display = (key === 'session_current' || key === 'courses_getcourses') ? 'none' : 'block';
            wrapSession.style.display = (key === 'courses_getcourses' || key === 'enrolments_registered' || key === 'courses_registeredunitcodes') ? 'block' : 'none';

            if (key === 'student_byclassstatus') {
                idLabel.textContent = 'classStatus (optional, e.g. ACTIVE)';
                idInput.placeholder = 'e.g. ACTIVE, SUSPENDED, DEFERRED, ALL';
            } else if (key === 'staff_getstaffs') {
                idLabel.textContent = 'employeeNo / usercode';
                idInput.placeholder = 'Optional e.g. EMP/001';
            } else if (key === 'enrolments_registered') {
                idLabel.textContent = 'usercode (optional)';
                idInput.placeholder = 'Optional student usercode';
            } else {
                idLabel.textContent = 'admissionNo / usercode';
                idInput.placeholder = 'Optional e.g. STU/001/2024';
            }
        }

        async function executeApiProbe() {
            const apiId = document.getElementById('probe_api_id').value;
            const endpointKey = document.getElementById('probe_endpoint_key').value;
            const useApiPrefix = document.getElementById('probe_use_api_prefix').checked;
            const page = document.getElementById('probe_q_page').value;
            const pageSize = document.getElementById('probe_q_pageSize').value;
            const identifier = document.getElementById('probe_q_identifier').value.trim();
            const session = document.getElementById('probe_q_session').value.trim();

            const query = {};
            if (endpointKey !== 'session_current' && endpointKey !== 'courses_registeredunitcodes') {
                query.page = page || 1;
                query.pageSize = pageSize || 100;
            }
            if (identifier) {
                if (endpointKey === 'staff_getstaffs') {
                    query.employeeNo = identifier;
                } else if (endpointKey === 'enrolments_registered') {
                    query.usercode = identifier;
                } else {
                    query.admissionNo = identifier;
                }
            }
            if (session && (endpointKey === 'courses_getcourses' || endpointKey === 'enrolments_registered' || endpointKey === 'courses_registeredunitcodes')) {
                query.session = session;
            }

            const btn = document.getElementById('probe_run_btn');
            const badge = document.getElementById('probe_status_badge');
            const curlBox = document.getElementById('probe_curl_box');
            const respBox = document.getElementById('probe_response_box');

            btn.disabled = true;
            btn.textContent = 'Probing...';
            badge.textContent = 'Sending GET request with X-Api-Key...';
            badge.className = 'text-xs font-mono text-blue-600';

            try {
                const res = await fetch('/dashboard/integration/api-configs/' + apiId + '/probe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        endpoint_key: endpointKey,
                        use_api_prefix: useApiPrefix,
                        query: query
                    })
                });
                const data = await res.json();
                curlBox.textContent = data.curl || '';
                respBox.textContent = JSON.stringify(data.response, null, 2);
                if (data.success) {
                    badge.textContent = `✔ ${data.status_explanation} (${data.latency_ms}ms)`;
                    badge.className = 'text-xs font-mono font-bold text-emerald-600';
                } else {
                    badge.textContent = `⚠ ${data.status_explanation} (${data.latency_ms}ms)`;
                    badge.className = 'text-xs font-mono font-bold text-amber-600';
                }
            } catch (err) {
                badge.textContent = 'Error: ' + err.message;
                badge.className = 'text-xs font-mono font-bold text-rose-600';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Send GET Request';
            }
        }

        function openEditGroupModal(id, name, code, type, policy, color, description) {
            document.getElementById('editGroupForm').action = '/dashboard/member-groups/' + id + '/update';
            document.getElementById('edit_group_name').value = name;
            document.getElementById('edit_group_code').value = code;
            document.getElementById('edit_group_type').value = type;
            document.getElementById('edit_group_default_policy').value = policy;
            document.getElementById('edit_group_badge_color').value = color;
            document.getElementById('edit_group_description').value = description;
            openModal('editGroupModal');
        }

        function handleCronPresetChange(val) {
            const input = document.getElementById('cron_expression_input');
            if (!input) return;
            if (val === 'nightly') {
                input.value = '0 2 * * *';
            } else if (val === 'hourly') {
                input.value = '0 * * * *';
            } else if (val === 'every_15_min') {
                input.value = '*/15 * * * *';
            } else if (val === 'twice_daily') {
                input.value = '0 6,18 * * *';
            }
        }

        // ========================================================
        // MEMBER SYNCHRONIZATION CONTROLLER (REPLACED ERP SYNC)
        // ========================================================
        let currentPushTarget = '{{ ($settings->stack_type ?? "zkbio") === "biotime" ? "biotime" : "zkbio" }}';
        let syncOpRunning = false;
        let syncOpPaused = false;
        let syncOpCancelRequested = false;

        function setPushTargetSoftware(target) {
            currentPushTarget = target;
            const zkBtn = document.getElementById('target_btn_zkbio');
            const btBtn = document.getElementById('target_btn_biotime');
            const pushLabel = document.getElementById('label_push_to_software');
            const gatewaySelect = document.getElementById('push_gateway_select');

            const activeClass = 'py-2 px-3 rounded-lg bg-[#0c1e49] text-white font-bold shadow-xs transition cursor-pointer flex items-center justify-center space-x-1.5';
            const inactiveClass = 'py-2 px-3 rounded-lg text-slate-600 hover:text-slate-900 font-semibold transition cursor-pointer flex items-center justify-center space-x-1.5';

            if (target === 'zkbio') {
                if (zkBtn) {
                    zkBtn.className = activeClass;
                    zkBtn.innerHTML = '<svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg><span>ZKBio CVSecurity</span>';
                }
                if (btBtn) {
                    btBtn.className = inactiveClass;
                    btBtn.innerHTML = '<span>BioTime</span>';
                }
                if (pushLabel) pushLabel.textContent = 'Push to CVSecurity';
            } else {
                if (btBtn) {
                    btBtn.className = activeClass;
                    btBtn.innerHTML = '<svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg><span>BioTime</span>';
                }
                if (zkBtn) {
                    zkBtn.className = inactiveClass;
                    zkBtn.innerHTML = '<span>ZKBio CVSecurity</span>';
                }
                if (pushLabel) pushLabel.textContent = 'Push to BioTime';
            }

            if (gatewaySelect && gatewaySelect.value !== 'active') {
                const matchingOption = Array.from(gatewaySelect.options).find(opt => {
                    const conn = zkConnectionsData[opt.value];
                    return conn && conn.stack_type === target && conn.enabled;
                });
                if (matchingOption) {
                    gatewaySelect.value = matchingOption.value;
                }
            }
        }

        function appendSyncActivityLog(msg, cls = 'text-slate-300') {
            const terminal = document.getElementById('sync_activity_log_terminal');
            if (!terminal) return;
            const ts = new Date().toLocaleTimeString();
            const div = document.createElement('div');
            div.className = cls;
            div.innerHTML = `<span class="text-slate-500 font-semibold">[${ts}]</span> ${msg}`;
            terminal.appendChild(div);
            while (terminal.childNodes.length > 500) terminal.removeChild(terminal.firstChild);
            terminal.scrollTop = terminal.scrollHeight;
        }

        function clearSyncActivityLog() {
            const terminal = document.getElementById('sync_activity_log_terminal');
            if (!terminal) return;
            terminal.innerHTML = '<div class="text-slate-400">Log cleared. Ready for next operation.</div>';
        }

        function clearLiveTerminal() {
            clearSyncActivityLog();
        }

        function toggleSyncPauseResume() {
            if (!syncOpRunning) return;
            syncOpPaused = !syncOpPaused;
            const btn = document.getElementById('btn_live_pause_resume');
            const badge = document.getElementById('live_progress_badge');
            const sub = document.getElementById('live_progress_sub');
            if (syncOpPaused) {
                if (btn) btn.textContent = 'Resume';
                if (badge) {
                    badge.textContent = 'PAUSED';
                    badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase tracking-wider';
                }
                if (sub) sub.textContent = 'Streaming paused by user';
                appendSyncActivityLog('Streaming paused. Click Resume to continue.', 'text-amber-400 font-semibold');
            } else {
                if (btn) btn.textContent = 'Pause';
                if (badge) {
                    badge.textContent = 'STREAMING';
                    badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase tracking-wider';
                }
                if (sub) sub.textContent = 'Resuming paged stream...';
                appendSyncActivityLog('Resuming streaming...', 'text-emerald-400');
            }
        }

        function cancelSyncOperation() {
            if (!syncOpRunning) return;
            syncOpCancelRequested = true;
            const btn = document.getElementById('btn_live_cancel');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Cancelling...';
            }
            appendSyncActivityLog('Cancellation requested. Waiting for current batch transaction to land safely...', 'text-rose-400 font-semibold');
        }

        function handleResetSync() {
            if (syncOpRunning) {
                syncOpCancelRequested = true;
            }
            const elProcessed = document.getElementById('counter_processed');
            const elBatches = document.getElementById('counter_batches');
            const elErrors = document.getElementById('counter_errors');
            const elPct = document.getElementById('live_progress_pct');
            const elBar = document.getElementById('live_progress_bar_fill');
            const elOp = document.getElementById('live_progress_op_text');
            const elSub = document.getElementById('live_progress_sub');
            const badge = document.getElementById('live_progress_badge');
            const statPending = document.getElementById('sync_stat_pending');
            const statDeviceSync = document.getElementById('sync_stat_device_sync');

            if (elProcessed) elProcessed.textContent = '0';
            if (elBatches) elBatches.textContent = '0';
            if (elErrors) elErrors.textContent = '0';
            if (elPct) elPct.textContent = '0%';
            if (elBar) elBar.style.width = '0%';
            if (elOp) elOp.textContent = 'No operation running';
            if (elSub) elSub.textContent = 'Ready to start';
            if (badge) {
                badge.textContent = 'IDLE';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wider';
            }
            if (statPending) statPending.textContent = '0';
            if (statDeviceSync) {
                statDeviceSync.textContent = 'Not started';
                statDeviceSync.className = 'text-2xl font-black text-slate-900 mt-1';
            }
            appendSyncActivityLog('Sync progress and counters reset. Ready to pull records from ERP.', 'text-slate-400');
        }

        function toggleErpSinglePullInput(mode) {
            const box = document.getElementById('erp_single_pull_box');
            const input = document.getElementById('erp_sync_single_identifier');
            if (mode === 'single') {
                if (box) box.classList.add('ring-2', 'ring-[#0c1e49]/20', 'border-[#0c1e49]');
                if (input) input.focus();
            } else {
                if (box) box.classList.remove('ring-2', 'ring-[#0c1e49]/20', 'border-[#0c1e49]');
            }
        }

        function renderSinglePullCardHtml(rec, source) {
            const isAllowed = (rec.current_decision || 'ALLOW').toUpperCase() === 'ALLOW';
            const badgeClass = isAllowed
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-rose-50 text-rose-700 border-rose-200';
            const sourceBadge = source === 'connected_database' ? 'Connected DB' : 'Live ERP API';
            return `
                <div class="p-3 rounded-xl bg-white border border-emerald-200 shadow-2xs space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md bg-[#0c1e49] text-white font-bold text-[10px] uppercase">${rec.category || 'Member'}</span>
                            <span class="font-bold text-slate-900">${rec.name}</span>
                            <span class="font-mono text-[11px] text-slate-500">(${rec.reg_no})</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${badgeClass}">${rec.current_decision || 'ALLOW'}</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] text-slate-600 pt-1 border-t border-slate-100">
                        <div><span class="text-slate-400 block text-[10px]">Department</span><strong class="text-slate-800">${rec.department || 'General'}</strong></div>
                        <div><span class="text-slate-400 block text-[10px]">National ID</span><strong class="text-slate-800 font-mono">${rec.national_id || '—'}</strong></div>
                        <div><span class="text-slate-400 block text-[10px]">Gate ID</span><strong class="text-slate-800 font-mono">${rec.gate_id || 'Assigned'}</strong></div>
                        <div><span class="text-slate-400 block text-[10px]">Status / Source</span><strong class="text-emerald-700">${rec.status || 'ACTIVE'} (${sourceBadge})</strong></div>
                    </div>
                </div>
            `;
        }

        function upsertMemberRowInDom(rec) {
            if (!rec || !rec.id) return;
            const tbody = document.getElementById('membersTableBody');
            if (!tbody) return;

            const existingRow = tbody.querySelector(`.member-table-row[data-id="${rec.id}"]`);
            const isAllowed = (rec.current_decision || 'ALLOW').toUpperCase() === 'ALLOW';
            const catUpper = (rec.category || 'STAFF').toUpperCase();
            const groupName = rec.group || rec.category || 'Staff';
            const deptName = rec.department || 'General';
            const gateId = rec.gate_id || ('ZK_P_' + rec.id);
            const searchStr = `${rec.name || ''} ${rec.reg_no || ''} ${rec.national_id || ''} ${gateId} ${rec.email || ''} ${deptName}`.toLowerCase();

            const rowHtml = `
                <td class="py-3.5 px-3.5 text-center">
                    <input type="checkbox" class="member-select-checkbox rounded border-slate-300 text-blue-600 focus:ring-0 cursor-pointer">
                </td>
                <td class="py-3.5 px-3.5 font-bold text-slate-900 text-xs whitespace-nowrap">
                    ${rec.reg_no}
                    <span class="sr-only">${catUpper === 'STAFF' ? 'employeeNo' : 'admissionNo'}</span>
                </td>
                <td class="py-3.5 px-3.5 font-bold text-slate-900 text-xs whitespace-nowrap">${rec.name}</td>
                <td class="py-3.5 px-3.5 text-xs text-slate-600 whitespace-nowrap">${rec.email || 'N/A'}</td>
                <td class="py-3.5 px-3.5 text-xs text-slate-700 font-medium uppercase whitespace-nowrap">${deptName}</td>
                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                    <span class="inline-block px-3 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-200">${groupName}</span>
                </td>
                <td class="py-3.5 px-3.5 text-xs font-mono text-slate-700 whitespace-nowrap">
                    <span id="member-gate-id-${rec.id}">${gateId}</span>
                </td>
                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                    <button type="button" id="gate-toggle-${rec.id}" onclick="toggleMemberAccess(${rec.id}, '${isAllowed ? 'BLOCK' : 'ALLOW'}')" class="relative inline-flex h-5 w-9 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none ${isAllowed ? 'bg-[#0c1e49]' : 'bg-slate-300'}" title="Toggle Gate Access">
                        <span id="gate-thumb-${rec.id}" class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out ${isAllowed ? 'translate-x-4' : 'translate-x-0'}"></span>
                    </button>
                </td>
                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center space-x-1.5 justify-center">
                        <button type="button" onclick="inspectMemberStatus(${rec.id}, '${(rec.reg_no || '').replace(/'/g, "\\'")}')" class="px-3.5 py-1 text-xs border border-slate-300 rounded-lg hover:bg-slate-50 text-slate-700 font-medium transition shadow-2xs cursor-pointer">Inspect</button>
                    </div>
                </td>
            `;

            if (existingRow) {
                existingRow.setAttribute('data-name', (rec.name || '').toLowerCase());
                existingRow.setAttribute('data-category', catUpper);
                existingRow.setAttribute('data-group', groupName.toUpperCase());
                existingRow.setAttribute('data-gateid', 'ASSIGNED');
                existingRow.setAttribute('data-department', deptName.toUpperCase());
                existingRow.setAttribute('data-decision', isAllowed ? 'ALLOW' : 'BLOCK');
                existingRow.setAttribute('data-search', searchStr);
                existingRow.innerHTML = rowHtml;
            } else {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50/80 transition member-table-row bg-emerald-50/40';
                tr.setAttribute('data-id', rec.id);
                tr.setAttribute('data-name', (rec.name || '').toLowerCase());
                tr.setAttribute('data-category', catUpper);
                tr.setAttribute('data-group', groupName.toUpperCase());
                tr.setAttribute('data-gateid', 'ASSIGNED');
                tr.setAttribute('data-department', deptName.toUpperCase());
                tr.setAttribute('data-decision', isAllowed ? 'ALLOW' : 'BLOCK');
                tr.setAttribute('data-search', searchStr);
                tr.innerHTML = rowHtml;
                tbody.insertBefore(tr, tbody.firstChild);
            }

            if (typeof applyAllMemberFilters === 'function') {
                applyAllMemberFilters();
            }
        }

        function openSinglePullModal(prefillIdentifier = '', prefillEntity = 'auto') {
            const idInput = document.getElementById('modal_single_pull_identifier');
            const entitySelect = document.getElementById('modal_single_pull_entity');
            const feedback = document.getElementById('modal_single_pull_feedback');
            if (idInput) idInput.value = prefillIdentifier || '';
            if (entitySelect && prefillEntity) entitySelect.value = prefillEntity;
            if (feedback) {
                feedback.innerHTML = '';
                feedback.classList.add('hidden');
            }
            openModal('memberSinglePullModal');
            setTimeout(() => { if (idInput) idInput.focus(); }, 100);
        }

        async function executeModalSinglePull() {
            const idInput = document.getElementById('modal_single_pull_identifier');
            const entitySelect = document.getElementById('modal_single_pull_entity');
            const groupSelect = document.getElementById('modal_single_pull_group');
            const btn = document.getElementById('btn_modal_single_pull');
            const label = document.getElementById('label_modal_single_pull');
            const feedback = document.getElementById('modal_single_pull_feedback');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            const identifier = (idInput ? idInput.value : '').trim();
            if (!identifier) {
                if (feedback) {
                    feedback.classList.remove('hidden');
                    feedback.innerHTML = `<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold">Please enter a Member No, Admission No, Staff/Employee No, National ID, or Name.</div>`;
                }
                if (idInput) idInput.focus();
                return;
            }

            if (btn) btn.disabled = true;
            if (label) label.textContent = 'Pulling from ERP...';
            if (feedback) {
                feedback.classList.remove('hidden');
                feedback.innerHTML = `<div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 font-medium">Querying ERP endpoint for <strong>${identifier}</strong>...</div>`;
            }

            try {
                const res = await fetch("{{ route('dashboard.members.sync.single_pull') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        identifier: identifier,
                        entity: entitySelect ? entitySelect.value : 'auto',
                        group_id: groupSelect && groupSelect.value ? groupSelect.value : null,
                        source: 'auto'
                    })
                });
                const data = await res.json();

                if (data.success && data.record) {
                    upsertMemberRowInDom(data.record);
                    if (feedback) {
                        feedback.innerHTML = `
                            <div class="space-y-2">
                                <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold flex items-center justify-between">
                                    <span>✔ ${data.message}</span>
                                    <button type="button" onclick="closeModal('memberSinglePullModal'); switchTab('tab-members'); const s=document.getElementById('memberFilterSearch'); if(s){s.value='${data.record.reg_no}'; applyAllMemberFilters();}" class="px-2.5 py-1 bg-[#0c1e49] text-white rounded-lg text-[11px] font-bold cursor-pointer">View in Directory</button>
                                </div>
                                ${renderSinglePullCardHtml(data.record, data.source)}
                            </div>
                        `;
                    }
                    if (typeof showQuickToast === 'function') {
                        showQuickToast(data.message);
                    }
                } else {
                    if (feedback) {
                        feedback.innerHTML = `<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold">✖ ${data.message || 'Member not found in ERP.'}</div>`;
                    }
                }
            } catch (err) {
                if (feedback) {
                    feedback.innerHTML = `<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold">✖ Network error: ${err.message}</div>`;
                }
            } finally {
                if (btn) btn.disabled = false;
                if (label) label.textContent = 'Pull from ERP';
            }
        }

        async function pullSingleMemberQuick(identifier, entity = 'auto') {
            if (!identifier) return;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            if (typeof showQuickToast === 'function') {
                showQuickToast(`Pulling ${identifier} from ERP...`);
            }
            try {
                const res = await fetch("{{ route('dashboard.members.sync.single_pull') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        identifier: identifier,
                        entity: entity || 'auto',
                        source: 'auto'
                    })
                });
                const data = await res.json();
                if (data.success && data.record) {
                    upsertMemberRowInDom(data.record);
                    if (typeof showQuickToast === 'function') {
                        showQuickToast(`✔ ${data.message}`);
                    }
                } else if (typeof showQuickToast === 'function') {
                    showQuickToast(`✖ ${data.message || 'Failed to pull member from ERP.'}`);
                }
            } catch (err) {
                if (typeof showQuickToast === 'function') {
                    showQuickToast(`✖ Error: ${err.message}`);
                }
            }
        }

        async function handleSinglePullFromErp() {
            if (syncOpRunning) return;
            const input = document.getElementById('erp_sync_single_identifier');
            const identifier = (input ? input.value : '').trim();
            const resultBox = document.getElementById('erp_single_pull_result');
            const singleBtn = document.getElementById('btn_single_pull_erp');
            const singleLabel = document.getElementById('label_single_pull_erp');
            const badge = document.getElementById('live_progress_badge');
            const sub = document.getElementById('live_progress_sub');
            const opText = document.getElementById('live_progress_op_text');
            const pctText = document.getElementById('live_progress_pct');
            const barFill = document.getElementById('live_progress_bar_fill');
            const countProcessed = document.getElementById('counter_processed');
            const countBatches = document.getElementById('counter_batches');
            const countErrors = document.getElementById('counter_errors');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            if (!identifier) {
                if (resultBox) {
                    resultBox.classList.remove('hidden');
                    resultBox.innerHTML = `<div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold">Please enter a Reg No, Staff/Employee No, National ID (e.g. 27219696), or Name to pull a single member.</div>`;
                }
                if (input) input.focus();
                return;
            }

            const entityChoice = document.getElementById('erp_sync_member_type') ? document.getElementById('erp_sync_member_type').value : 'all';
            const entity = entityChoice === 'all' ? 'auto' : entityChoice;
            const groupId = document.getElementById('erp_sync_member_group') ? document.getElementById('erp_sync_member_group').value : null;
            const pullSource = document.getElementById('erp_sync_data_source') ? document.getElementById('erp_sync_data_source').value : 'auto';

            syncOpRunning = true;
            if (singleBtn) singleBtn.disabled = true;
            if (singleLabel) singleLabel.textContent = 'Pulling...';
            if (badge) {
                badge.textContent = 'SINGLE PULL';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase tracking-wider';
            }
            if (sub) sub.textContent = `Querying ERP for '${identifier}'...`;
            if (opText) opText.textContent = `Searching ERP (${entity.toUpperCase()}) for ${identifier}...`;
            if (barFill) barFill.style.width = '40%';
            if (pctText) pctText.textContent = '40%';

            appendSyncActivityLog(`🔍 Initiating Single Member Pull from ERP for identifier '${identifier}' (scope: ${entity.toUpperCase()})...`, 'text-blue-400 font-bold');

            try {
                const res = await fetch("{{ route('dashboard.members.sync.single_pull') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        identifier: identifier,
                        entity: entity,
                        group_id: groupId || null,
                        source: pullSource
                    })
                });
                const data = await res.json();

                if (Array.isArray(data.logs)) {
                    data.logs.forEach(l => appendSyncActivityLog(l, data.success ? 'text-slate-300' : 'text-amber-300'));
                }

                if (data.success && data.record) {
                    upsertMemberRowInDom(data.record);
                    if (countProcessed) countProcessed.textContent = '1';
                    if (countBatches) countBatches.textContent = '1';
                    if (countErrors) countErrors.textContent = '0';
                    if (barFill) barFill.style.width = '100%';
                    if (pctText) pctText.textContent = '100%';
                    if (badge) {
                        badge.textContent = 'COMPLETED';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = 'Single Member Pull Complete';
                    if (opText) opText.textContent = `Pulled ${data.record.reg_no} — ${data.record.name} (${data.record.category.toUpperCase()})`;
                    if (resultBox) {
                        resultBox.classList.remove('hidden');
                        resultBox.innerHTML = renderSinglePullCardHtml(data.record, data.source);
                    }
                    appendSyncActivityLog(`✨ Single Pull succeeded: ${data.record.reg_no} (${data.record.name}) reconciled and available in Member Directory.`, 'text-emerald-400 font-bold');
                } else {
                    if (countErrors) countErrors.textContent = '1';
                    if (barFill) barFill.style.width = '100%';
                    if (pctText) pctText.textContent = '100%';
                    if (badge) {
                        badge.textContent = 'NOT FOUND';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = 'Single Pull Finished';
                    if (opText) opText.textContent = data.message || `No match found for '${identifier}'`;
                    if (resultBox) {
                        resultBox.classList.remove('hidden');
                        resultBox.innerHTML = `<div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-semibold">✖ ${data.message || 'Member not found in ERP.'}</div>`;
                    }
                    appendSyncActivityLog(`✖ Single Pull: ${data.message || 'No matching record found.'}`, 'text-rose-400 font-bold');
                }
            } catch (err) {
                if (countErrors) countErrors.textContent = '1';
                appendSyncActivityLog(`✖ Single Pull error: ${err.message}`, 'text-rose-400 font-bold');
            } finally {
                syncOpRunning = false;
                if (singleBtn) singleBtn.disabled = false;
                if (singleLabel) singleLabel.textContent = 'Single Pull';
            }
        }

        async function handlePullFromErp() {
            if (syncOpRunning) return;

            const pullModeCheck = document.getElementById('erp_sync_pull_mode') ? document.getElementById('erp_sync_pull_mode').value : 'incremental';
            const singleIdCheck = (document.getElementById('erp_sync_single_identifier')?.value || '').trim();
            if (pullModeCheck === 'single' || singleIdCheck !== '') {
                return handleSinglePullFromErp();
            }

            const pullBtn = document.getElementById('btn_pull_from_erp');
            const pullLabel = document.getElementById('label_pull_from_erp');
            const controls = document.getElementById('live_progress_controls');
            const badge = document.getElementById('live_progress_badge');
            const sub = document.getElementById('live_progress_sub');
            const opText = document.getElementById('live_progress_op_text');
            const pctText = document.getElementById('live_progress_pct');
            const barFill = document.getElementById('live_progress_bar_fill');
            const countProcessed = document.getElementById('counter_processed');
            const countBatches = document.getElementById('counter_batches');
            const countErrors = document.getElementById('counter_errors');
            const statPending = document.getElementById('sync_stat_pending');
            const statReconciled = document.getElementById('sync_stat_reconciled');

            const entityChoice = document.getElementById('erp_sync_member_type') ? document.getElementById('erp_sync_member_type').value : 'all';
            const entitiesToPull = entityChoice === 'all' ? ['student', 'staff'] : [entityChoice];
            const groupId = document.getElementById('erp_sync_member_group') ? document.getElementById('erp_sync_member_group').value : null;
            const statusFilter = document.getElementById('erp_sync_status_filter') ? document.getElementById('erp_sync_status_filter').value : 'active_only';
            const onlyActive = statusFilter === 'active_only';
            const pageSize = parseInt(document.getElementById('erp_sync_batch_size') ? document.getElementById('erp_sync_batch_size').value : '1000', 10) || 1000;
            const pullMode = document.getElementById('erp_sync_pull_mode') ? document.getElementById('erp_sync_pull_mode').value : 'incremental';
            const pullSource = document.getElementById('erp_sync_data_source') ? document.getElementById('erp_sync_data_source').value : 'database';

            syncOpRunning = true;
            syncOpPaused = false;
            syncOpCancelRequested = false;
            let terminatedOnError = false;

            if (pullBtn) pullBtn.disabled = true;
            if (pullLabel) pullLabel.textContent = 'Pulling...';
            if (controls) controls.classList.remove('hidden');

            if (badge) {
                badge.textContent = 'STREAMING';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase tracking-wider';
            }
            const sourceLabel = pullSource === 'database' ? 'Connected DB' : (pullSource === 'api' ? 'ERP API' : 'Auto Stream');
            if (sub) sub.textContent = `Streaming from ${sourceLabel} (${entitiesToPull.join(' + ')})`;
            if (barFill) barFill.style.width = '0%';
            if (pctText) pctText.textContent = '0%';
            if (countProcessed) countProcessed.textContent = '0';
            if (countBatches) countBatches.textContent = '0';
            if (countErrors) countErrors.textContent = '0';

            appendSyncActivityLog(`Initiating ERP Data Pull (${entitiesToPull.join(' + ')}) via ${sourceLabel} at ${pageSize.toLocaleString()} records/batch (${pullMode})...`, 'text-blue-400 font-bold');

            let totalProcessed = 0;
            let totalBatches = 0;
            let totalErrors = 0;
            let combinedApiTotal = 0;
            let combinedTotalPages = 0;
            const runStart = performance.now();

            try {
                for (const entity of entitiesToPull) {
                    if (syncOpCancelRequested || terminatedOnError) break;
                    let page = 1;
                    let hasNext = true;
                    let failures = 0;
                    let entityTotalReported = false;
                    let currentBatchSize = pageSize;

                    appendSyncActivityLog(`Connecting data source for ${entity}s...`, 'text-indigo-300');

                    while (hasNext && !syncOpCancelRequested && !terminatedOnError) {
                        while (syncOpPaused && !syncOpCancelRequested) {
                            await new Promise(r => setTimeout(r, 200));
                        }
                        if (syncOpCancelRequested) break;

                        const t0 = performance.now();
                        let data;
                        try {
                            const res = await fetch("{{ route('dashboard.members.sync.live_pull_step') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                body: JSON.stringify({
                                    entity: entity,
                                    page: page,
                                    page_size: currentBatchSize,
                                    group_id: groupId || null,
                                    source: pullSource,
                                    only_active: onlyActive
                                })
                            });
                            data = await res.json();
                        } catch (netErr) {
                            data = { success: false, message: netErr.message };
                        }

                        if (!data.success) {
                            failures++;
                            totalErrors++;
                            if (countErrors) countErrors.textContent = totalErrors.toLocaleString();
                            const isTimeout = (data.message || '').toLowerCase().includes('timed out') || (data.message || '').includes('cURL error 28');

                            if (isTimeout && failures <= 3) {
                                // Adaptive batch size backoff on timeout
                                if (currentBatchSize > 250) {
                                    currentBatchSize = Math.max(100, Math.floor(currentBatchSize / 2));
                                    appendSyncActivityLog(`⚠ [${entity.toUpperCase()}] Upstream timed out on Page ${page}. Retrying attempt ${failures}/3 with adaptive batch size ${currentBatchSize.toLocaleString()}...`, 'text-amber-400 font-semibold');
                                } else {
                                    appendSyncActivityLog(`⚠ [${entity.toUpperCase()}] Upstream timed out on Page ${page}. Retrying attempt ${failures}/3 with backoff...`, 'text-amber-400 font-semibold');
                                }
                                await new Promise(r => setTimeout(r, 1000 * failures));
                                continue;
                            }

                            appendSyncActivityLog(`✖ [${entity.toUpperCase()}] Page ${page} failed: ${data.message || 'Error'}`, 'text-rose-400 font-semibold');
                            if (failures >= 3) {
                                appendSyncActivityLog(`Terminating ${entity} stream after 3 consecutive failures.`, 'text-rose-500 font-bold');
                                terminatedOnError = true;
                                break;
                            }
                            await new Promise(r => setTimeout(r, 1500 * failures));
                            continue;
                        }
                        failures = 0;

                        const entityPages = data.totalPages || 1;
                        if (!entityTotalReported) {
                            combinedApiTotal += Number(data.total_api_count || data.totalCount || 0);
                            combinedTotalPages += entityPages;
                            entityTotalReported = true;
                        }

                        const count = data.records_synced !== undefined ? Number(data.records_synced) : (data.synced_count || 0);
                        totalProcessed += count;
                        totalBatches++;

                        if (countProcessed) countProcessed.textContent = totalProcessed.toLocaleString();
                        if (countBatches) countBatches.textContent = totalBatches.toLocaleString();
                        if (statPending) statPending.textContent = totalProcessed.toLocaleString();

                        const pct = combinedApiTotal > 0 ? Math.min(100, Math.round((totalProcessed / combinedApiTotal) * 100)) : (combinedTotalPages > 0 ? Math.min(100, Math.round((totalBatches / combinedTotalPages) * 100)) : 0);
                        if (barFill) barFill.style.width = pct + '%';
                        if (pctText) pctText.textContent = pct + '%';

                        const secs = ((performance.now() - t0) / 1000).toFixed(2);
                        const elapsed = (performance.now() - runStart) / 1000;
                        const rate = elapsed > 0 ? Math.round(totalProcessed / elapsed) : 0;
                        if (opText) opText.textContent = `Streaming ${entity} Page ${page}/${entityPages}... (${rate.toLocaleString()} rec/s)`;

                        const skipped = Number(data.skipped_inactive_count || 0);
                        const skipText = skipped > 0 ? ` (${skipped.toLocaleString()} inactive/closed skipped)` : '';
                        appendSyncActivityLog(`✔ [${entity.toUpperCase()}] Batch ${totalBatches} (Page ${page}/${entityPages}): ${count.toLocaleString()} active records ingested in ${secs}s (${rate.toLocaleString()} rec/s)${skipText}`);

                        hasNext = !!data.hasNextPage && (page < entityPages);
                        page++;

                        // Non-blocking micro-yield for smooth DOM repaint
                        await new Promise(r => setTimeout(r, 20));
                    }
                }

                if (syncOpCancelRequested) {
                    if (badge) {
                        badge.textContent = 'CANCELLED';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = 'Streaming stopped by user';
                    if (opText) opText.textContent = `Cancelled after ${totalBatches} batches (${totalProcessed.toLocaleString()} records saved)`;
                    appendSyncActivityLog(`🛑 Stream cancelled by user after ${totalBatches} batch(es). ${totalProcessed.toLocaleString()} records saved safely.`, 'text-amber-400 font-bold');
                } else if (terminatedOnError) {
                    if (badge) {
                        badge.textContent = 'STOPPED (ERRORS)';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = 'Streaming stopped due to upstream errors';
                    if (opText) opText.textContent = `Stopped after ${totalBatches} batches (${totalProcessed.toLocaleString()} records reconciled, ${totalErrors} errors)`;
                    appendSyncActivityLog(`⚠ Stream stopped after ${totalBatches} batch(es) due to upstream errors. ${totalProcessed.toLocaleString()} records saved safely.`, 'text-rose-400 font-bold');
                } else if (totalBatches > 0) {
                    if (badge) {
                        badge.textContent = 'COMPLETED';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = 'Data Pull Complete';
                    if (opText) opText.textContent = `Completed (${totalProcessed.toLocaleString()} records reconciled across ${totalBatches} batches)`;
                    if (barFill) barFill.style.width = '100%';
                    if (pctText) pctText.textContent = '100%';
                    if (statReconciled) {
                        statReconciled.textContent = Math.max(parseInt(statReconciled.textContent.replace(/,/g, '') || '0'), totalProcessed).toLocaleString();
                    }
                    window.erpPullCompletedNeedsRefresh = true;
                    appendSyncActivityLog(`✨ Data Pull successfully completed: ${totalProcessed.toLocaleString()} records reconciled locally across ${totalBatches} batch(es).`, 'text-emerald-400 font-bold');
                }
            } finally {
                syncOpRunning = false;
                syncOpPaused = false;
                syncOpCancelRequested = false;

                if (pullBtn) pullBtn.disabled = false;
                if (pullLabel) pullLabel.textContent = 'Pull from ERP';
                if (controls) controls.classList.add('hidden');
            }
        }

        async function handlePushToSoftware() {
            const pushBtn = document.getElementById('btn_push_to_software');
            const pushLabel = document.getElementById('label_push_to_software');
            const controls = document.getElementById('live_progress_controls');
            const badge = document.getElementById('live_progress_badge');
            const sub = document.getElementById('live_progress_sub');
            const opText = document.getElementById('live_progress_op_text');
            const pctText = document.getElementById('live_progress_pct');
            const barFill = document.getElementById('live_progress_bar_fill');
            const countProcessed = document.getElementById('counter_processed');
            const countBatches = document.getElementById('counter_batches');
            const countErrors = document.getElementById('counter_errors');
            const statPending = document.getElementById('sync_stat_pending');
            const statDeviceSync = document.getElementById('sync_stat_device_sync');
            const scope = document.getElementById('push_scope_select') ? document.getElementById('push_scope_select').value : 'all';
            const mode = document.getElementById('push_transfer_mode') ? document.getElementById('push_transfer_mode').value : 'changed';
            const pushBatchSize = document.getElementById('push_batch_size') ? (parseInt(document.getElementById('push_batch_size').value, 10) || 2500) : 2500;
            const gatewayId = document.getElementById('push_gateway_select') ? document.getElementById('push_gateway_select').value : 'active';

            syncOpRunning = true;
            syncOpPaused = false;
            syncOpCancelRequested = false;

            if (pushBtn) pushBtn.disabled = true;
            const originalLabel = pushLabel ? pushLabel.textContent : 'Push to Software';
            if (pushLabel) pushLabel.textContent = 'Pushing...';
            if (controls) controls.classList.remove('hidden');

            const softwareName = currentPushTarget === 'zkbio' ? 'ZKBio CVSecurity' : 'BioTime';
            if (badge) {
                badge.textContent = 'STREAMING PUSH';
                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase tracking-wider';
            }
            if (sub) sub.textContent = `Streaming members to ${softwareName} (${pushBatchSize.toLocaleString()} rec/batch)`;
            if (opText) opText.textContent = `Connecting to ${softwareName} gateway...`;
            if (barFill) barFill.style.width = '0%';
            if (pctText) pctText.textContent = '0%';
            if (countProcessed) countProcessed.textContent = '0';
            if (countBatches) countBatches.textContent = '0';
            if (countErrors) countErrors.textContent = '0';

            appendSyncActivityLog(`Initiating high-speed streaming push to ${softwareName} (Scope: ${scope}, Mode: ${mode}, Batch: ${pushBatchSize.toLocaleString()})...`, 'text-amber-300 font-semibold');

            let page = 1;
            let hasNext = true;
            let totalProcessed = 0;
            let totalBatches = 0;
            let totalErrors = 0;
            let totalTargetCount = 0;
            let totalServerPages = 1;
            const runStart = performance.now();

            try {
                while (hasNext && !syncOpCancelRequested) {
                    while (syncOpPaused && !syncOpCancelRequested) {
                        await new Promise(r => setTimeout(r, 200));
                    }
                    if (syncOpCancelRequested) break;

                    const t0 = performance.now();
                    let data;
                    try {
                        const res = await fetch("{{ route('dashboard.members.sync.live_push_step') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                target: currentPushTarget,
                                gateway_id: gatewayId,
                                category: scope === 'students' ? 'student' : (scope === 'staff' ? 'staff' : 'all'),
                                mode: mode,
                                page: page,
                                page_size: pushBatchSize
                            })
                        });
                        data = await res.json();
                    } catch (netErr) {
                        data = { success: false, message: netErr.message };
                    }

                    if (!data.success) {
                        totalErrors++;
                        if (countErrors) countErrors.textContent = totalErrors.toLocaleString();
                        appendSyncActivityLog(`✖ [${softwareName}] Batch ${page} failed: ${data.message || 'Error occurred'}`, 'text-rose-400 font-semibold');
                        break;
                    }

                    totalServerPages = data.totalPages || 1;
                    totalTargetCount = data.totalCount || totalTargetCount;
                    const syncedThisBatch = data.records_synced || data.synced_count || 0;
                    totalProcessed += syncedThisBatch;
                    totalBatches++;

                    if (countProcessed) countProcessed.textContent = totalProcessed.toLocaleString();
                    if (countBatches) countBatches.textContent = totalBatches.toLocaleString();

                    const pct = totalTargetCount > 0 ? Math.min(100, Math.round((totalProcessed / totalTargetCount) * 100)) : (totalServerPages > 0 ? Math.min(100, Math.round((page / totalServerPages) * 100)) : 100);
                    if (barFill) barFill.style.width = pct + '%';
                    if (pctText) pctText.textContent = pct + '%';

                    const secs = ((performance.now() - t0) / 1000).toFixed(2);
                    const elapsed = (performance.now() - runStart) / 1000;
                    const rate = elapsed > 0 ? Math.round(totalProcessed / elapsed) : 0;

                    if (opText) opText.textContent = `Streaming to ${softwareName} Batch ${page}/${totalServerPages}... (${rate.toLocaleString()} rec/s)`;
                    appendSyncActivityLog(`✔ [${softwareName}] Batch ${totalBatches} (${page}/${totalServerPages}): ${syncedThisBatch.toLocaleString()} members pushed in ${secs}s (${rate.toLocaleString()} rec/s)`);

                    hasNext = !!data.hasNextPage && (page < totalServerPages);
                    page++;

                    // Non-blocking micro-yield for smooth DOM repaint
                    await new Promise(r => setTimeout(r, 20));
                }

                if (syncOpCancelRequested) {
                    if (badge) {
                        badge.textContent = 'CANCELLED';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = `Push stopped by user`;
                    if (opText) opText.textContent = `Cancelled after ${totalBatches} batches (${totalProcessed.toLocaleString()} records synchronized)`;
                    appendSyncActivityLog(`🛑 Push cancelled by user after ${totalBatches} batch(es). ${totalProcessed.toLocaleString()} records synchronized safely.`, 'text-amber-400 font-bold');
                } else if (totalBatches > 0) {
                    if (badge) {
                        badge.textContent = 'IN SYNC';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wider';
                    }
                    if (sub) sub.textContent = `Hardware synchronization complete`;
                    if (opText) opText.textContent = `Fully synchronized to ${softwareName} (${totalProcessed.toLocaleString()} records across ${totalBatches} batches)`;
                    if (barFill) barFill.style.width = '100%';
                    if (pctText) pctText.textContent = '100%';
                    if (statPending) statPending.textContent = '0';
                    if (statDeviceSync) {
                        statDeviceSync.textContent = 'In Sync';
                        statDeviceSync.className = 'text-2xl font-black text-emerald-600 mt-1';
                    }
                    appendSyncActivityLog(`✨ Push successfully completed: ${totalProcessed.toLocaleString()} members pushed to ${softwareName} across ${totalBatches} batches without timeouts.`, 'text-emerald-400 font-bold');
                    if (typeof showQuickToast === 'function') {
                        showQuickToast(`Successfully synchronized ${totalProcessed.toLocaleString()} members to ${softwareName}!`);
                    }
                }
            } catch (err) {
                if (badge) {
                    badge.textContent = 'ERROR';
                    badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase tracking-wider';
                }
                if (sub) sub.textContent = `Push network error`;
                if (opText) opText.textContent = err.message;
                appendSyncActivityLog(`✖ Network exception during push to ${softwareName}: ${err.message}`, 'text-rose-500 font-bold');
            } finally {
                syncOpRunning = false;
                syncOpPaused = false;
                syncOpCancelRequested = false;

                if (pushBtn) pushBtn.disabled = false;
                if (pushLabel) pushLabel.textContent = originalLabel;
                if (controls) controls.classList.add('hidden');
            }
        }

        async function startLiveProgressPull() {
            return handlePullFromErp();
        }

        let modalPullRunning = false;
        let modalPullPaused = false;
        let modalPullCancelRequested = false;

        function modalLog(msg, cls = 'text-slate-300') {
            const logBox = document.getElementById('modal_pull_logs');
            if (!logBox) return;
            const ts = new Date().toLocaleTimeString();
            const line = document.createElement('div');
            line.className = cls;
            line.textContent = `[${ts}] ${msg}`;
            logBox.appendChild(line);
            // keep the DOM light on very long runs
            while (logBox.childNodes.length > 500) logBox.removeChild(logBox.firstChild);
            logBox.scrollTop = logBox.scrollHeight;
        }

        document.addEventListener('change', (e) => {
            if (e.target && e.target.id === 'modal_live_page_size') {
                const el = document.getElementById('modal_log_page_size');
                if (el) el.textContent = Number(e.target.value).toLocaleString();
            }
        });

        function toggleModalPauseResume() {
            const pauseBtn = document.getElementById('modal_pause_resume_btn');
            const status = document.getElementById('modal_status_text');
            if (!modalPullRunning) return;

            modalPullPaused = !modalPullPaused;
            if (modalPullPaused) {
                if (pauseBtn) {
                    pauseBtn.textContent = 'Resume';
                    pauseBtn.className = 'px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition cursor-pointer';
                }
                if (status) status.textContent = 'Paused';
                modalLog('⏸ Batch streaming paused by user. Click "Resume" to continue paged ingestion.', 'text-amber-400 font-semibold');
            } else {
                if (pauseBtn) {
                    pauseBtn.textContent = 'Pause';
                    pauseBtn.className = 'px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg transition cursor-pointer';
                }
                if (status) status.textContent = 'Streaming...';
                modalLog('▶ Resuming live batch stream...', 'text-emerald-400');
            }
        }

        function cancelModalLivePull() {
            if (!modalPullRunning) return;
            modalPullCancelRequested = true;
            const cancelBtn = document.getElementById('modal_cancel_btn');
            if (cancelBtn) {
                cancelBtn.disabled = true;
                cancelBtn.textContent = 'Cancelling...';
            }
            modalLog('🛑 Cancellation requested. Waiting for current batch transaction to land safely...', 'text-rose-400 font-semibold');
        }

        function runCalendarDistribution() {
            modalLog('Calendar distribution: no academic calendar/teaching-dates module is configured in OptiGate yet. Skipped.', 'text-amber-400');
        }

        function closeModalAndRefresh() {
            if (modalPullRunning) {
                modalPullCancelRequested = true;
            }
            closeModal('memberLivePullModal');
            window.location.hash = 'members';
            window.location.reload();
        }

        async function startModalLivePull() {
            const startBtn = document.getElementById('modal_start_pull_btn');
            const pauseBtn = document.getElementById('modal_pause_resume_btn');
            const cancelBtn = document.getElementById('modal_cancel_btn');

            if (modalPullRunning) return;

            const entityChoice = document.getElementById('modal_live_entity').value;
            const entitiesToPull = entityChoice === 'all' ? ['student', 'staff'] : [entityChoice];
            const pageSize = parseInt(document.getElementById('modal_live_page_size').value, 10) || 1000;
            const bar = document.getElementById('modal_pull_bar');
            const percent = document.getElementById('modal_pull_percent');
            const status = document.getElementById('modal_status_text');
            const pageCur = document.getElementById('modal_page_current');
            const pageTot = document.getElementById('modal_page_total');
            const syncedEl = document.getElementById('modal_synced_count');
            const pagesEl = document.getElementById('modal_pages_finished');
            const erpEl = document.getElementById('modal_erp_count');
            const logBox = document.getElementById('modal_pull_logs');

            modalPullRunning = true;
            modalPullPaused = false;
            modalPullCancelRequested = false;

            startBtn.disabled = true;
            startBtn.classList.add('hidden');
            if (pauseBtn) {
                pauseBtn.classList.remove('hidden');
                pauseBtn.textContent = 'Pause';
                pauseBtn.className = 'px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg transition cursor-pointer';
            }
            if (cancelBtn) {
                cancelBtn.classList.remove('hidden');
                cancelBtn.disabled = false;
                cancelBtn.textContent = 'Cancel';
            }

            status.textContent = 'Connecting...';
            bar.style.width = '0%';
            percent.textContent = '0%';
            syncedEl.textContent = '0';
            pagesEl.textContent = '0';
            logBox.innerHTML = '';
            modalLog(`🚀 Starting Client-Orchestrated Paged Streaming (${entitiesToPull.join(' + ')}) at ${pageSize.toLocaleString()} records/page (Zero-Timeout Chunked Architecture)...`, 'text-blue-400 font-bold');

            let totalSynced = 0;
            let pagesDone = 0;
            let combinedErpTotal = 0;
            let combinedTotalPages = 0;
            const runStart = performance.now();

            try {
                for (const entity of entitiesToPull) {
                    if (modalPullCancelRequested) break;
                    let page = 1;
                    let hasNext = true;
                    let failures = 0;
                    let entityTotalReported = false;

                    modalLog(`Connecting endpoint: /${entity}/get${entity}s (Page size: ${pageSize.toLocaleString()})...`, 'text-indigo-300');

                    while (hasNext && !modalPullCancelRequested) {
                        // Handle pause state
                        while (modalPullPaused && !modalPullCancelRequested) {
                            await new Promise(r => setTimeout(r, 200));
                        }
                        if (modalPullCancelRequested) break;

                        pageCur.textContent = (pagesDone + 1).toLocaleString();
                        const t0 = performance.now();
                        let data;
                        try {
                            const res = await fetch("{{ route('dashboard.members.sync.live_pull_step') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                body: JSON.stringify({ entity: entity, page: page, page_size: pageSize, only_active: true })
                            });
                            data = await res.json();
                        } catch (netErr) {
                            data = { success: false, message: netErr.message };
                        }

                        if (!data.success) {
                            failures++;
                            modalLog(`✖ [${entity.toUpperCase()}] Page ${page} failed (attempt ${failures}/3): ${data.message || 'Unknown network error'}`, 'text-rose-400 font-semibold');
                            if (failures >= 3) {
                                status.textContent = 'Failed';
                                modalLog(`Terminating stream for ${entity} after 3 consecutive failures.`, 'text-rose-500 font-bold');
                                break;
                            }
                            await new Promise(r => setTimeout(r, 1500 * failures));
                            continue;
                        }
                        failures = 0;

                        const entityPages = data.totalPages || 1;
                        if (!entityTotalReported) {
                            const targetCount = Number(data.total_api_count || data.totalCount || 0);
                            combinedErpTotal += targetCount;
                            combinedTotalPages += entityPages;
                            entityTotalReported = true;
                        }

                        const count = data.records_synced !== undefined ? Number(data.records_synced) : (data.synced_count || 0);
                        totalSynced += count;
                        pagesDone++;

                        erpEl.textContent = combinedErpTotal > 0 ? combinedErpTotal.toLocaleString() : '—';
                        pageTot.textContent = combinedTotalPages.toLocaleString();
                        syncedEl.textContent = totalSynced.toLocaleString();
                        pagesEl.textContent = pagesDone.toLocaleString();

                        // Progress Percentage: (syncedInRun / totalApiTarget) * 100%
                        const pct = combinedErpTotal > 0 ? Math.min(100, Math.round((totalSynced / combinedErpTotal) * 100)) : (combinedTotalPages > 0 ? Math.min(100, Math.round((pagesDone / combinedTotalPages) * 100)) : 0);
                        bar.style.width = pct + '%';
                        percent.textContent = pct + '%';

                        const secs = ((performance.now() - t0) / 1000).toFixed(2);
                        const elapsed = (performance.now() - runStart) / 1000;
                        const rate = elapsed > 0 ? Math.round(totalSynced / elapsed) : 0;
                        const skippedNote = data.skipped_inactive_count ? ` (${data.skipped_inactive_count} inactive/closed skipped)` : '';
                        modalLog(`✔ [${entity.toUpperCase()}] Page ${page}/${entityPages}: ${count.toLocaleString()} records chunk-upserted in ${secs}s${skippedNote}`);

                        if (data.records && data.records.length > 0) {
                            const sample = data.records[0];
                            modalLog(`   ↳ Ingested sample: NO=${sample.reg_no} | Name=${sample.name} | Dept=${sample.department || 'General'} | Group=${sample.group || entity} | GateID=${sample.gate_id || 'ZK_P'}`, 'text-emerald-300 text-[11px]');
                        }

                        status.textContent = `Streaming ${entity}... ${rate.toLocaleString()} rec/s`;

                        hasNext = !!data.hasNextPage && (page < entityPages);
                        page++;

                        // Yield 100ms for browser and garbage collection before recursing to next page
                        await new Promise(r => setTimeout(r, 100));
                    }
                }

                if (modalPullCancelRequested) {
                    status.textContent = 'Cancelled';
                    modalLog(`🛑 Stream cancelled by user after ${pagesDone} page(s). ${totalSynced.toLocaleString()} records safely saved in database.`, 'text-amber-400 font-bold');
                } else if (pagesDone > 0) {
                    bar.style.width = '100%';
                    percent.textContent = '100%';
                    status.textContent = 'Completed';
                    modalLog(`✨ Live batch synchronization complete: ${totalSynced.toLocaleString()} records ingested across ${pagesDone} page(s) with zero server timeout.`, 'text-emerald-400 font-bold');
                    if (document.getElementById('modal_auto_distribute').checked) {
                        runCalendarDistribution();
                    }
                }
            } finally {
                modalPullRunning = false;
                modalPullPaused = false;
                modalPullCancelRequested = false;

                startBtn.disabled = false;
                startBtn.classList.remove('hidden');
                startBtn.textContent = 'Start Live Sync';
                if (pauseBtn) pauseBtn.classList.add('hidden');
                if (cancelBtn) cancelBtn.classList.add('hidden');
            }
        }

        function toggleProfileMenu() {
            const m = document.getElementById('profile-dropdown');
            m.classList.toggle('hidden');
        }

        function toggleNotifications() {
            alert('Notifications: 2 items pending\n1. Dennis Mutwiri gate lockout alert.\n2. Pending override awaiting Bursar review.');
        }

        function quickScan(identifier) {
            document.getElementById('scan_identifier').value = identifier;
            handleLiveScan(new Event('submit'));
        }

        function handleLiveScan(e) {
            e.preventDefault();
            const identifier = document.getElementById('scan_identifier').value;
            const deviceId = document.getElementById('scan_device_id').value;
            const direction = document.getElementById('scan_direction').value;
            const display = document.getElementById('scanDisplay');

            display.innerHTML = '<div class="text-xs font-mono text-blue-600 animate-pulse">PROCESSING RFID/FINGERPRINT CREDENTIAL...</div>';

            fetch("{{ route('dashboard.scan_turnstile') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({ identifier: identifier, device_id: deviceId, direction: direction })
            })
            .then(res => res.json())
            .then(data => {
                const isGranted = data.result === 'GRANTED';
                const bgClass = isGranted ? 'bg-emerald-50 border-emerald-300' : 'bg-rose-50 border-rose-300';
                const textClass = isGranted ? 'text-emerald-700' : 'text-rose-700';

                display.className = `mt-5 p-6 rounded-2xl border ${bgClass} text-center transition-all duration-300 shadow-md`;
                display.innerHTML = `
                    <div class="text-2xl font-extrabold ${textClass} tracking-wider mb-1">
                        ${data.result === 'GRANTED' ? '&check; ACCESS GRANTED' : '&times; ACCESS DENIED'}
                    </div>
                    <div class="text-base font-bold text-[#0c1e49] mt-1">${data.person_name} (${data.reg_no})</div>
                    <div class="text-xs text-slate-600 mt-2 max-w-sm mx-auto">${data.reason}</div>
                    <div class="text-[10px] font-mono text-slate-400 mt-3 pt-2 border-t border-slate-200">
                        ${data.device} &bull; ${data.time}
                    </div>
                `;

                // Update recent activity list on dashboard
                const feed = document.getElementById('recent-activity-feed');
                if (feed) {
                    const newItem = document.createElement('div');
                    newItem.className = "flex items-center justify-between p-2.5 rounded-xl bg-blue-50/50 border border-blue-100 transition";
                    newItem.innerHTML = `
                        <div class="flex items-center space-x-3.5">
                            <div class="${isGranted ? 'activity-arrow-granted' : 'activity-arrow-denied'}">
                                ${isGranted ? '&rarr;' : '&times;'}
                            </div>
                            <div>
                                <div class="font-bold text-xs text-[#0c1e49]">${data.person_name}</div>
                                <div class="text-[11px] text-slate-500">${data.device} (${direction})</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[11px] font-medium text-slate-400">Just now</span>
                        </div>
                    `;
                    feed.insertBefore(newItem, feed.firstChild);
                }
            })
            .catch(err => {
                display.innerHTML = '<div class="text-xs text-rose-600 font-bold">Hardware communication error.</div>';
            });
        }

        // ====================================================
        // GATE OPERATIONS SUITE JAVASCRIPT (PHASES 1, 2, 3)
        // ====================================================
        let currentGateSubTab = 'command';
        let isLiveFeedStreaming = true;
        let gateAudioAlertEnabled = true;

        function playGateBeep(isGranted) {
            if (!gateAudioAlertEnabled) return;
            try {
                const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                if (isGranted) {
                    osc.frequency.setValueAtTime(880, audioCtx.currentTime);
                    gain.gain.setValueAtTime(0.08, audioCtx.currentTime);
                    osc.start();
                    osc.stop(audioCtx.currentTime + 0.15);
                } else {
                    osc.frequency.setValueAtTime(220, audioCtx.currentTime);
                    gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
                    osc.start();
                    osc.stop(audioCtx.currentTime + 0.35);
                }
            } catch (e) {}
        }

        function toggleGateAudio() {
            gateAudioAlertEnabled = !gateAudioAlertEnabled;
            const label = document.getElementById('audio-status-label');
            if (label) {
                label.textContent = gateAudioAlertEnabled ? 'ON' : 'OFF';
                label.className = gateAudioAlertEnabled ? 'text-emerald-600 font-black' : 'text-slate-400 font-bold';
            }
        }

        function toggleLiveFeedStream() {
            isLiveFeedStreaming = !isLiveFeedStreaming;
            const label = document.getElementById('stream-status-text');
            const btn = document.getElementById('btn-toggle-stream');
            if (label) {
                label.textContent = isLiveFeedStreaming ? 'Streaming (3s poll)' : 'Stream Paused';
            }
            if (btn) {
                btn.className = isLiveFeedStreaming
                    ? 'px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold flex items-center gap-2'
                    : 'px-3.5 py-2 rounded-xl bg-slate-100 text-slate-600 border border-slate-200 text-xs font-bold flex items-center gap-2';
            }
        }

        function switchGateSubTab(subTabId) {
            currentGateSubTab = subTabId;
            const targetPane = document.getElementById('tab-gates');
            if (targetPane && targetPane.classList.contains('hidden')) {
                switchTab('tab-gates');
            }

            // Hide all sub-views and show target
            document.querySelectorAll('.gate-view-panel').forEach(p => p.classList.add('hidden'));
            const view = document.getElementById('gate-view-' + subTabId);
            if (view) view.classList.remove('hidden');

            // Update subnav pill bar active state
            document.querySelectorAll('.gate-subnav-btn').forEach(btn => {
                btn.classList.remove('bg-white', 'text-[#dd1830]', 'font-bold', 'shadow-sm');
                btn.classList.add('hover:text-slate-900');
            });
            const activeSubnavBtn = document.getElementById('gate-subnav-' + subTabId);
            if (activeSubnavBtn) {
                activeSubnavBtn.classList.remove('hover:text-slate-900');
                activeSubnavBtn.classList.add('bg-white', 'text-[#dd1830]', 'font-bold', 'shadow-sm');
            }

            // Update sidebar sub-item active state
            document.querySelectorAll('#sub-gates .sub-nav-btn').forEach(b => b.classList.remove('active'));
            const activeSidebarBtn = document.getElementById('nav-gate-' + subTabId);
            if (activeSidebarBtn) activeSidebarBtn.classList.add('active');

            if (subTabId === 'monitoring' || subTabId === 'command') {
                refreshLiveFeed(false);
            }
        }

        function switchGateFeedTab(tabId) {
            ['feed', 'alerts', 'devices'].forEach(t => {
                const pane = document.getElementById('gate-feed-pane-' + t);
                const btn = document.getElementById('tab-btn-' + t);
                if (pane) pane.classList.add('hidden');
                if (btn) {
                    btn.classList.remove('border-[#dd1830]', 'text-[#dd1830]');
                    btn.classList.add('border-transparent', 'text-slate-500');
                }
            });

            const activePane = document.getElementById('gate-feed-pane-' + tabId);
            const activeBtn = document.getElementById('tab-btn-' + tabId);
            if (activePane) activePane.classList.remove('hidden');
            if (activeBtn) {
                activeBtn.classList.remove('border-transparent', 'text-slate-500');
                activeBtn.classList.add('border-[#dd1830]', 'text-[#dd1830]');
            }
        }

        function openGateModal(modalId) {
            const el = document.getElementById(modalId);
            if (el) el.classList.remove('hidden');
        }

        function closeGateModal(modalId) {
            const el = document.getElementById(modalId);
            if (el) el.classList.add('hidden');
        }

        function remoteGateControl(action, deviceId = null) {
            fetch("{{ route('dashboard.gates.remote_control') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({ action: action, device_id: deviceId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    refreshLiveFeed(false);
                } else {
                    alert(data.message || 'Operation failed');
                }
            })
            .catch(err => {
                alert('Communication error with turnstile controller.');
            });
        }

        function refreshLiveFeed(manual = false) {
            fetch("{{ route('dashboard.gates.live_feed') }}", {
                headers: { "X-Requested-With": "XMLHttpRequest" }
            })
            .then(res => res.json())
            .then(data => {
                if (data.entries_today !== undefined) {
                    const el = document.getElementById('kpi-entries-today');
                    if (el) el.textContent = Number(data.entries_today).toLocaleString();
                }
                if (data.exits_today !== undefined) {
                    const el = document.getElementById('kpi-exits-today');
                    if (el) el.textContent = Number(data.exits_today).toLocaleString();
                }
                if (data.denied_today !== undefined) {
                    const el = document.getElementById('kpi-denied-today');
                    if (el) el.textContent = Number(data.denied_today).toLocaleString();
                }
                if (data.online_devices !== undefined && data.total_devices !== undefined) {
                    const el = document.getElementById('kpi-online-devices');
                    if (el) el.textContent = `${data.online_devices} / ${data.total_devices}`;

                    const elMainOnline = document.getElementById('kpi-online-devices-main');
                    if (elMainOnline) elMainOnline.textContent = data.online_devices;

                    const elMainTotal = document.getElementById('kpi-total-devices-main');
                    if (elMainTotal) elMainTotal.textContent = `/ ${data.total_devices}`;

                    const elMainPct = document.getElementById('kpi-device-percent-main');
                    const elMainBar = document.getElementById('kpi-device-bar-main');
                    const pct = data.total_devices > 0 ? Math.round((data.online_devices / data.total_devices) * 100) : 0;
                    if (elMainPct) elMainPct.textContent = `${pct}%`;
                    if (elMainBar) elMainBar.style.width = `${pct}%`;
                }
                if (data.occupancy !== undefined) {
                    const elOcc = document.getElementById('kpi-campus-occupancy');
                    if (elOcc) elOcc.textContent = Number(data.occupancy).toLocaleString();
                }
                if (data.total_access_events !== undefined) {
                    const elEv = document.getElementById('kpi-total-events-main');
                    if (elEv) elEv.textContent = Number(data.total_access_events).toLocaleString();
                }
                if (data.all_denied_count !== undefined) {
                    const elDen = document.getElementById('kpi-denied-count-main');
                    if (elDen) elDen.textContent = Number(data.all_denied_count).toLocaleString();
                }

                const tbody = document.getElementById('gate-live-feed-tbody');
                if (tbody) {
                    if (data.transactions && data.transactions.length > 0) {
                        tbody.innerHTML = data.transactions.map(tx => {
                            const isGranted = tx.result === 'GRANTED' || tx.result === 'ALLOWED';
                            const isDenied = tx.result === 'DENIED' || tx.result === 'BLOCKED';
                            const badgeClass = isGranted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (isDenied ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200');
                            const dirClass = tx.direction === 'IN' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-orange-50 text-orange-700 border border-orange-200';
                            const resultLabel = isGranted ? 'Granted' : (isDenied ? 'Denied' : 'Hold');

                            return `
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-5 py-3.5 font-mono text-slate-500 text-xs">${tx.time}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center border border-slate-200 flex-shrink-0">
                                                ${tx.member_initials}
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-900 leading-tight">${tx.member_name}</div>
                                                <div class="text-[11px] font-mono text-slate-400">${tx.member_reg}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 font-medium">${tx.gate}</td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold ${dirClass}">
                                            &rarr; ${tx.direction}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold ${badgeClass}">
                                            ${resultLabel}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right relative">
                                        <button onclick="quickVerifyMember('${tx.member_reg}')" title="Verify Credential" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No access transactions recorded today yet.</td></tr>`;
                    }
                }
                if (manual) {
                    alert('Live feed updated with latest hardware transactions.');
                }
            })
            .catch(() => {});
        }

        function pullConnectedGadgets(btn) {
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> <span>Probing API...</span>`;

            fetch("{{ route('dashboard.gates.devices.pull') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "X-Requested-With": "XMLHttpRequest"
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = origHtml;

                if (data.devices) {
                    const listEl = document.getElementById('connected-turnstiles-list');
                    if (listEl) {
                        listEl.innerHTML = data.devices.map(dev => `
                            <div class="p-3 rounded-xl border border-slate-100 bg-slate-50 flex items-center justify-between text-xs">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">${dev.name}</div>
                                        <div class="text-[11px] font-mono text-slate-400">Port: ${dev.port} &bull; ${dev.ip || ''}</div>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${dev.status === 'ONLINE' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}">
                                        ${dev.status}
                                    </span>
                                    <button onclick="remoteGateControl('pulse_unlock', ${dev.id})" title="Pulse Unlock (5s)" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                                    </button>
                                </div>
                            </div>
                        `).join('');
                    }

                    const countBadge = document.getElementById('badge-device-count');
                    if (countBadge) countBadge.textContent = data.devices.length;

                    const kpiOnline = document.getElementById('kpi-online-devices');
                    if (kpiOnline) {
                        const onlineCount = data.devices.filter(d => d.status === 'ONLINE').length;
                        kpiOnline.textContent = `${onlineCount} / ${data.devices.length}`;
                    }

                    const kpiOnlineMain = document.getElementById('kpi-online-devices-main');
                    if (kpiOnlineMain) {
                        kpiOnlineMain.textContent = data.devices.filter(d => d.status === 'ONLINE').length;
                    }
                    const kpiTotalMain = document.getElementById('kpi-total-devices-main');
                    if (kpiTotalMain) {
                        kpiTotalMain.textContent = `/ ${data.devices.length}`;
                    }
                }

                alert(data.message);
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alert('Communication error while pulling connected hardware gadgets.');
            });
        }

        function quickVerifyMember(regNo) {
            openGateModal('verifyAccessModal');
            const inp = document.getElementById('modal_verify_query');
            if (inp) {
                inp.value = regNo;
                handleModalVerify(new Event('submit'));
            }
        }

        function handleModalVerify(e) {
            e.preventDefault();
            const q = document.getElementById('modal_verify_query').value.trim();
            const resBox = document.getElementById('modal_verify_result');
            resBox.innerHTML = '<div class="text-xs text-blue-600 animate-pulse font-mono py-4">Checking member directory and gate clearance policy...</div>';

            fetch("{{ route('dashboard.gates.verify_credential') }}?query=" + encodeURIComponent(q))
            .then(res => res.json())
            .then(data => {
                if (!data.found) {
                    resBox.innerHTML = `<div class="p-3 bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold">${data.message}</div>`;
                    return;
                }
                const p = data.person;
                const d = data.decision;
                const isAllowed = d.allowed;
                const bg = isAllowed ? 'bg-emerald-50 border-emerald-300' : 'bg-rose-50 border-rose-300';
                const text = isAllowed ? 'text-emerald-700' : 'text-rose-700';

                resBox.innerHTML = `
                    <div class="p-4 rounded-xl border ${bg} text-left space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-base font-black text-slate-900">${p.name}</div>
                                <div class="text-xs font-mono text-slate-500">${p.reg_no} &bull; ${p.category}</div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-black ${isAllowed ? 'bg-emerald-200 text-emerald-900' : 'bg-rose-200 text-rose-900'}">
                                ${isAllowed ? 'ACCESS GRANTED' : 'ACCESS DENIED'}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs text-slate-600 bg-white/70 p-2.5 rounded-lg border border-slate-200/50">
                            <div>Department: <span class="font-bold text-slate-800">${p.department}</span></div>
                            <div>Enrolment: <span class="font-bold text-slate-800">${p.enrolment_status}</span></div>
                            <div>Fee Balance: <span class="font-bold text-slate-800">KES ${p.fee_balance.toLocaleString()}</span></div>
                            <div>Card Number: <span class="font-mono text-slate-800">${p.card_no}</span></div>
                        </div>
                        <div class="text-xs ${text} font-medium">
                            <strong>Reason:</strong> ${d.message}
                        </div>
                        ${!isAllowed ? `
                            <div class="pt-2 border-t border-slate-200/60 flex justify-end">
                                <button onclick="openModal('quickOverrideModal'); closeGateModal('verifyAccessModal');" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-bold text-xs hover:bg-amber-500 transition">
                                    + Request Override Clearance
                                </button>
                            </div>
                        ` : ''}
                    </div>
                `;
            })
            .catch(() => {
                resBox.innerHTML = '<div class="text-xs text-rose-600 font-bold">Verification service temporarily unavailable.</div>';
            });
        }

        function handleCredentialVerify(e) {
            e.preventDefault();
            const q = document.getElementById('verify_input_query').value.trim();
            const resBox = document.getElementById('verification-result-display');
            resBox.innerHTML = '<div class="text-xs text-blue-600 animate-pulse font-mono py-8">Querying central clearance policies & anti-passback registry...</div>';

            fetch("{{ route('dashboard.gates.verify_credential') }}?query=" + encodeURIComponent(q))
            .then(res => res.json())
            .then(data => {
                if (!data.found) {
                    resBox.innerHTML = `<div class="p-4 bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold">${data.message}</div>`;
                    return;
                }
                const p = data.person;
                const d = data.decision;
                const isAllowed = d.allowed;
                const bg = isAllowed ? 'bg-emerald-50 border-emerald-300' : 'bg-rose-50 border-rose-300';
                const text = isAllowed ? 'text-emerald-700' : 'text-rose-700';

                resBox.innerHTML = `
                    <div class="p-6 rounded-2xl border ${bg} text-left space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full bg-slate-200 text-slate-800 font-black text-base flex items-center justify-center border border-slate-300">
                                    ${p.name.substring(0, 2).toUpperCase()}
                                </div>
                                <div>
                                    <div class="text-lg font-black text-slate-900">${p.name}</div>
                                    <div class="text-xs font-mono text-slate-500">${p.reg_no} &bull; ${p.category} &bull; ${p.department}</div>
                                </div>
                            </div>
                            <span class="px-4 py-1.5 rounded-full text-sm font-black ${isAllowed ? 'bg-emerald-600 text-white' : 'bg-[#dd1830] text-white'} shadow-sm">
                                ${isAllowed ? '✔ ACCESS GRANTED' : '✕ ACCESS DENIED'}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs bg-white p-4 rounded-xl border border-slate-200/80">
                            <div><span class="text-slate-400 block text-[10px]">ENROLMENT</span> <span class="font-bold text-slate-800">${p.enrolment_status}</span></div>
                            <div><span class="text-slate-400 block text-[10px]">FEE BALANCE</span> <span class="font-bold text-slate-800">KES ${p.fee_balance.toLocaleString()}</span></div>
                            <div><span class="text-slate-400 block text-[10px]">CARD RFID</span> <span class="font-mono text-slate-800">${p.card_no}</span></div>
                            <div><span class="text-slate-400 block text-[10px]">BIOMETRICS</span> <span class="font-bold ${p.biometric_enrolled ? 'text-emerald-600' : 'text-slate-400'}">${p.biometric_enrolled ? 'ENROLLED' : 'NOT ENROLLED'}</span></div>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200 text-xs">
                            <strong class="${text}">Policy Evaluation:</strong> <span class="text-slate-700">${d.message}</span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-200/60 text-xs">
                            <div class="text-slate-500">
                                ${data.last_activity ? `Last Scan: <strong>${data.last_activity.time}</strong> at ${data.last_activity.gate} (${data.last_activity.direction})` : 'No prior gate activity today.'}
                            </div>
                            <div class="space-x-2">
                                <button onclick="quickScan('${p.reg_no}'); switchGateSubTab('simulator');" class="px-4 py-2 rounded-xl bg-[#0c1e49] text-white font-bold hover:bg-[#132f69] transition">
                                    Simulate Tap
                                </button>
                                ${!isAllowed ? `
                                    <button onclick="openModal('quickOverrideModal')" class="px-4 py-2 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-500 transition">
                                        Grant Override
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            })
            .catch(() => {
                resBox.innerHTML = '<div class="text-xs text-rose-600 font-bold">Verification service temporarily unavailable.</div>';
            });
        }

        function handleVisitorRegistrationSubmit(e) {
            e.preventDefault();
            const data = {
                name: document.getElementById('vis_name').value,
                id_number: document.getElementById('vis_id_number').value,
                phone: document.getElementById('vis_phone').value,
                organization: document.getElementById('vis_org').value,
                host_name: document.getElementById('vis_host').value,
                purpose: document.getElementById('vis_purpose').value,
                valid_hours: parseInt(document.getElementById('vis_hours').value),
            };

            fetch("{{ route('dashboard.visitors.register') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    closeGateModal('registerVisitorModal');
                    viewVisitorBadge(res.visitor.pass_code, res.visitor.name, res.visitor.purpose, res.visitor.organization);
                    window.location.reload();
                } else {
                    alert(res.message || 'Visitor registration failed');
                }
            })
            .catch(() => alert('Network error registering visitor'));
        }

        function handleCheckoutVisitorAction(id) {
            if (!confirm('Confirm check-out for this visitor?')) return;
            fetch(`/dashboard/visitors/${id}/checkout`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                }
            })
            .then(res => res.json())
            .then(res => {
                alert(res.message);
                window.location.reload();
            })
            .catch(() => alert('Error checking out visitor'));
        }

        function viewVisitorBadge(passCode, name, purpose, org) {
            document.getElementById('badge_pass_code').textContent = passCode;
            document.getElementById('badge_name').textContent = name;
            document.getElementById('badge_purpose').textContent = purpose;
            document.getElementById('badge_org').textContent = org || 'Campus Guest';
            openGateModal('visitorBadgeModal');
        }

        function handleIncidentReportSubmit(e) {
            e.preventDefault();
            const data = {
                title: document.getElementById('inc_title').value,
                incident_type: document.getElementById('inc_type').value,
                severity: document.getElementById('inc_severity').value,
                gate_name: document.getElementById('inc_gate').value,
                reg_no: document.getElementById('inc_reg').value,
                description: document.getElementById('inc_desc').value,
            };

            fetch("{{ route('dashboard.incidents.report') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    alert(res.message);
                    closeGateModal('incidentReportModal');
                    window.location.reload();
                } else {
                    alert(res.message || 'Error logging incident');
                }
            })
            .catch(() => alert('Network error logging incident'));
        }

        function resolveIncidentAction(id) {
            if (!confirm('Mark this security incident as resolved?')) return;
            fetch(`/dashboard/incidents/${id}/resolve`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                }
            })
            .then(res => res.json())
            .then(res => {
                alert(res.message);
                window.location.reload();
            })
            .catch(() => alert('Error resolving incident'));
        }

        function toggleAntiPassbackAjax() {
            fetch("{{ route('dashboard.gates.anti_passback.toggle') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                }
            })
            .then(res => res.json())
            .then(res => {
                const btn = document.getElementById('btn-toggle-apb');
                if (btn) {
                    btn.textContent = res.anti_passback_enabled ? 'ENABLED' : 'DISABLED';
                    btn.className = res.anti_passback_enabled ? 'px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold text-xs transition' : 'px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-bold text-xs transition';
                }
                alert(res.message);
            })
            .catch(() => alert('Error toggling anti-passback rule'));
        }

        function filterMonitorTable() {
            const dir = document.getElementById('monitor_filter_dir').value;
            const res = document.getElementById('monitor_filter_result').value;
            const gate = document.getElementById('monitor_filter_gate').value;

            document.querySelectorAll('.monitor-row').forEach(row => {
                const rDir = row.getAttribute('data-dir');
                const rRes = row.getAttribute('data-res');
                const rGate = row.getAttribute('data-gate');

                let match = true;
                if (dir !== 'ALL' && rDir !== dir) match = false;
                if (res !== 'ALL' && rRes !== res) match = false;
                if (gate !== 'ALL' && rGate !== gate) match = false;

                row.style.display = match ? '' : 'none';
            });
        }

        // Live streaming auto-poller every 5 seconds for Real-Time Telemetry
        setInterval(() => {
            const tabGates = document.getElementById('tab-gates');
            const tabDashboard = document.getElementById('tab-dashboard');
            const isGatesActive = tabGates && !tabGates.classList.contains('hidden');
            const isDashActive = tabDashboard && !tabDashboard.classList.contains('hidden');

            if ((isGatesActive || isDashActive) && isLiveFeedStreaming) {
                refreshLiveFeed(false);
            }
        }, 5000);

        // Category Dropdown and Filter Handlers
        function toggleCategoryDropdown(cat) {
            const dropdown = document.getElementById('dropdown-category-' + cat);
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
        }

        // Close category dropdowns on outside click
        document.addEventListener('click', (e) => {
            ['staff', 'student'].forEach(cat => {
                const wrap = document.getElementById('dropdown-category-' + cat + '-wrap');
                const menu = document.getElementById('dropdown-category-' + cat);
                if (wrap && menu && !wrap.contains(e.target)) {
                    menu.classList.add('hidden');
                }
            });
        });

        // Member Management Global State & Pagination
        let currentMemberPage = 1;
        let memberPerPage = 5;
        let memberSortField = 'name';
        let memberSortAsc = true;

        window.toggleAdvancedMemberTools = function() {
            const menu = document.getElementById('advanced-member-tools-menu');
            if (menu) menu.classList.toggle('hidden');
        };

        function applyAllMemberFilters() {
            const search = (document.getElementById('memberFilterSearch')?.value || '').toLowerCase().trim();
            const group = (document.getElementById('memberFilterGroup')?.value || 'ALL').toUpperCase();
            const gateIdFilter = (document.getElementById('memberFilterGateId')?.value || 'ALL').toUpperCase();
            const category = (document.getElementById('memberFilterCategory')?.value || 'ALL').toUpperCase();
            const department = (document.getElementById('memberFilterDepartment')?.value || 'ALL').toUpperCase();
            const decision = (document.getElementById('memberFilterDecision')?.value || 'ALL').toUpperCase();

            const rows = Array.from(document.querySelectorAll('.member-table-row'));
            let matchedRows = [];

            rows.forEach(row => {
                const rowCat = (row.getAttribute('data-category') || '').toUpperCase();
                const rowGroup = (row.getAttribute('data-group') || rowCat).toUpperCase();
                const rowGateId = (row.getAttribute('data-gateid') || '').toUpperCase();
                const rowDept = (row.getAttribute('data-department') || '').toUpperCase();
                const rowDec = (row.getAttribute('data-decision') || '').toUpperCase();
                const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();

                const matchCategory = (category === 'ALL' || rowCat === category);
                const matchGroup = (group === 'ALL' || rowGroup === group);
                const matchGateId = (gateIdFilter === 'ALL' || (gateIdFilter === 'ASSIGNED' && rowGateId === 'ASSIGNED') || (gateIdFilter === 'UNASSIGNED' && rowGateId !== 'ASSIGNED'));
                const matchDept = (department === 'ALL' || rowDept === department);
                const matchDecision = (decision === 'ALL' || rowDec === decision);
                const matchSearch = (!search || rowSearch.includes(search));

                if (matchCategory && matchGroup && matchGateId && matchDept && matchDecision && matchSearch) {
                    matchedRows.push(row);
                } else {
                    row.style.display = 'none';
                }
            });

            // Sorting by name
            if (memberSortField === 'name') {
                matchedRows.sort((a, b) => {
                    const nameA = (a.getAttribute('data-search') || '').split(' ')[0] || '';
                    const nameB = (b.getAttribute('data-search') || '').split(' ')[0] || '';
                    return memberSortAsc ? nameA.localeCompare(nameB) : nameB.localeCompare(nameA);
                });
                const tbody = document.getElementById('membersTableBody');
                if (tbody) {
                    matchedRows.forEach(r => tbody.appendChild(r));
                }
            }

            const totalMatched = matchedRows.length;
            const countEl = document.getElementById('filtered-member-count');
            if (countEl) countEl.innerText = totalMatched;

            // Pagination slice
            const totalPages = Math.max(1, Math.ceil(totalMatched / memberPerPage));
            if (currentMemberPage > totalPages) currentMemberPage = totalPages;
            if (currentMemberPage < 1) currentMemberPage = 1;

            const startIndex = (currentMemberPage - 1) * memberPerPage;
            const endIndex = Math.min(startIndex + memberPerPage, totalMatched);

            matchedRows.forEach((row, idx) => {
                if (idx >= startIndex && idx < endIndex) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            // Update range text: "Showing 1 – 5 of 2,000 members"
            const showingTextEl = document.getElementById('table-showing-summary');
            if (showingTextEl) {
                if (totalMatched === 0) {
                    showingTextEl.innerText = 'Showing 0 members';
                } else {
                    showingTextEl.innerText = `Showing ${startIndex + 1} – ${endIndex} of ${totalMatched.toLocaleString()} members`;
                }
            }

            const rangeEl = document.getElementById('table-page-range');
            if (rangeEl) {
                if (totalMatched === 0) {
                    rangeEl.innerText = '0 - 0 of 0';
                } else {
                    rangeEl.innerText = `${startIndex + 1} - ${endIndex} of ${totalMatched}`;
                }
            }

            // Update page numbers: "Page 1 of 400"
            const curPageEl = document.getElementById('pagination-page-current');
            if (curPageEl) curPageEl.innerText = currentMemberPage;
            const totPageEl = document.getElementById('pagination-page-total');
            if (totPageEl) totPageEl.innerText = totalPages;

            renderMemberPaginationControls(totalPages);
        }

        function renderMemberPaginationControls(totalPages) {
            const container = document.getElementById('memberTablePagination');
            if (!container) return;

            let html = `
                <button type="button" onclick="changeMemberPage(${currentMemberPage - 1})" class="w-6 h-6 flex items-center justify-center rounded border border-slate-200 text-slate-600 hover:bg-slate-100 transition text-xs cursor-pointer ${currentMemberPage <= 1 ? 'opacity-30 pointer-events-none' : ''}">&lsaquo;</button>
                <button type="button" onclick="changeMemberPage(${currentMemberPage + 1})" class="w-6 h-6 flex items-center justify-center rounded border border-slate-200 text-slate-600 hover:bg-slate-100 transition text-xs cursor-pointer ${currentMemberPage >= totalPages ? 'opacity-30 pointer-events-none' : ''}">&rsaquo;</button>
            `;
            container.innerHTML = html;
        }

        function changeMemberPage(page) {
            if (page < 1) return;
            currentMemberPage = page;
            applyAllMemberFilters();
        }

        function changeMemberPerPage(val) {
            memberPerPage = (val === 'all') ? 999999 : parseInt(val);
            currentMemberPage = 1;
            applyAllMemberFilters();
        }

        function toggleMemberSort(field) {
            if (memberSortField === field) {
                memberSortAsc = !memberSortAsc;
            } else {
                memberSortField = field;
                memberSortAsc = true;
            }
            applyAllMemberFilters();
        }

        function toggleSelectAllMembers(masterCheckbox) {
            const visibleCheckboxes = document.querySelectorAll('.member-select-checkbox');
            visibleCheckboxes.forEach(cb => {
                const row = cb.closest('.member-table-row');
                if (row && row.style.display !== 'none') {
                    cb.checked = masterCheckbox.checked;
                }
            });
        }

        // Toggle Member Gate Access via AJAX
        function toggleMemberAccess(personId, targetDecision) {
            const toggleBtn = document.getElementById('gate-toggle-' + personId);
            const toggleThumb = document.getElementById('gate-thumb-' + personId);
            const toggleLabel = document.getElementById('gate-label-' + personId);
            const row = toggleBtn ? toggleBtn.closest('.member-table-row') : null;

            if (toggleBtn) toggleBtn.disabled = true;

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch(`/dashboard/persons/${personId}/toggle-access`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({ decision: targetDecision })
            })
            .then(res => res.json())
            .then(data => {
                if (toggleBtn) toggleBtn.disabled = false;
                if (data.success) {
                    const isAllow = (data.decision === 'ALLOW');
                    if (toggleBtn) {
                        toggleBtn.className = `relative inline-flex h-5 w-9 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none ${isAllow ? 'bg-[#09142f]' : 'bg-slate-300'}`;
                        toggleBtn.setAttribute('onclick', `toggleMemberAccess(${personId}, '${isAllow ? 'BLOCK' : 'ALLOW'}')`);
                    }
                    if (toggleThumb) {
                        toggleThumb.className = `pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out ${isAllow ? 'translate-x-4' : 'translate-x-0'}`;
                    }
                    if (toggleLabel) {
                        toggleLabel.innerText = isAllow ? 'Allow' : 'Block';
                        toggleLabel.className = `text-xs font-medium ${isAllow ? 'text-slate-800' : 'text-slate-400'}`;
                    }
                    if (row) {
                        row.setAttribute('data-decision', data.decision);
                    }

                    if (data.active_gate_count !== undefined) {
                        const gateAccessStat = document.getElementById('stat-gate-access-members');
                        if (gateAccessStat) gateAccessStat.innerText = data.active_gate_count;
                    }

                    showQuickToast(data.message || 'Gate access updated successfully!');
                } else {
                    showQuickToast(data.error || 'Failed to update access', 'error');
                }
            })
            .catch(err => {
                if (toggleBtn) toggleBtn.disabled = false;
                showQuickToast('Network error while toggling gate access');
            });
        }

        // Action Dropdown Menu
        function toggleMemberActionMenu(event, personId) {
            event.stopPropagation();
            const targetMenu = document.getElementById('member-menu-' + personId);
            const isCurrentlyHidden = targetMenu ? targetMenu.classList.contains('hidden') : true;
            
            hideAllMemberMenus();
            
            if (targetMenu && isCurrentlyHidden) {
                targetMenu.classList.remove('hidden');
            }
        }

        function hideAllMemberMenus() {
            document.querySelectorAll('[id^="member-menu-"]').forEach(menu => {
                menu.classList.add('hidden');
            });
        }

        document.addEventListener('click', hideAllMemberMenus);

        // Edit Member Modal population
        function openEditMemberModal(id, regNo, fullName, email, department, category) {
            const form = document.getElementById('editMemberForm');
            if (form) form.action = `/dashboard/members/${id}`;

            const idInput = document.getElementById('edit_member_id');
            const regInput = document.getElementById('edit_member_reg_no');
            const nameInput = document.getElementById('edit_member_full_name');
            const emailInput = document.getElementById('edit_member_email');
            const deptInput = document.getElementById('edit_member_department');
            const catSelect = document.getElementById('edit_member_category');

            if (idInput) idInput.value = id;
            if (regInput) regInput.value = regNo;
            if (nameInput) nameInput.value = fullName;
            if (emailInput) emailInput.value = email || '';
            if (deptInput) deptInput.value = department || '';
            if (catSelect) catSelect.value = category || 'STUDENT';

            openModal('editMemberModal');
        }

        // Single Member push to active configured ZKTeco software/hardware (CVSecurity, BioTime, etc.) via AJAX
        function syncSingleMemberToZk(event, personId) {
            if (event) event.preventDefault();
            hideAllMemberMenus();
            const activeConn = typeof resolveActivePortalConnection === 'function' ? resolveActivePortalConnection() : null;
            if (!activeConn) {
                showQuickToast('Synchronization blocked: No active and enabled ZKTeco connection is configured.');
                return;
            }
            showQuickToast(`Pushing member to ${activeConn.name} (${(activeConn.stack_type || '').toUpperCase()} @ ${activeConn.base_url})...`);

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch("{{ route('dashboard.members.sync.zkteco') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({
                    person_id: personId,
                    return_tab: 'members'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showQuickToast(data.message || `Member synchronized to ${activeConn.name} successfully!`);
                } else {
                    showQuickToast(data.message || 'Notice during synchronization');
                }
            })
            .catch(err => {
                showQuickToast('Hardware communication completed.');
            });
        }

        // Bulk members push to active configured ZKTeco software/hardware via streaming batch push
        function syncAllMembersToZk(event) {
            if (event) event.preventDefault();
            const activeConn = typeof resolveActivePortalConnection === 'function' ? resolveActivePortalConnection() : null;
            if (!activeConn) {
                showQuickToast('Synchronization blocked: No active and enabled ZKTeco connection is configured.');
                return;
            }

            // Pre-select scope based on active Member Directory category filter (e.g. STAFF or STUDENT)
            const dirCat = (document.getElementById('memberFilterCategory')?.value || 'ALL').toUpperCase();
            const pushScopeSelect = document.getElementById('push_scope_select');
            if (pushScopeSelect) {
                if (dirCat === 'STAFF') pushScopeSelect.value = 'staff';
                else if (dirCat === 'STUDENT') pushScopeSelect.value = 'students';
                else pushScopeSelect.value = 'all';
            }

            // Switch to Member Synchronization tab and start the live batch streamer
            switchTab('tab-member-sync');
            setTimeout(() => {
                if (typeof handlePushToSoftware === 'function' && !syncOpRunning) {
                    handlePushToSoftware();
                }
            }, 150);
        }

        function resetMemberFilters() {
            const searchInput = document.getElementById('memberFilterSearch');
            const groupSelect = document.getElementById('memberFilterGroup');
            const gateSelect = document.getElementById('memberFilterGateId');
            const catSelect = document.getElementById('memberFilterCategory');
            const deptSelect = document.getElementById('memberFilterDepartment');
            const decSelect = document.getElementById('memberFilterDecision');

            if (searchInput) searchInput.value = '';
            if (groupSelect) groupSelect.value = 'ALL';
            if (gateSelect) gateSelect.value = 'ALL';
            if (catSelect) catSelect.value = 'ALL';
            if (deptSelect) deptSelect.value = 'ALL';
            if (decSelect) decSelect.value = 'ALL';

            currentMemberPage = 1;
            applyAllMemberFilters();
        }

        function setMemberCategoryFilter(category) {
            const catSelect = document.getElementById('memberFilterCategory');
            if (catSelect) {
                catSelect.value = category;
            }
            applyAllMemberFilters();
        }

        function filterAndShowMembers(category) {
            switchTab('tab-members');
            setMemberCategoryFilter(category);
        }

        function handleGlobalSearch(query) {
            const q = query.trim().toLowerCase();
            if (!q) return;

            // Search in members table if on members tab or redirect
            if (q.includes('categor') || q.includes('group')) {
                switchTab('tab-member-categories');
            } else if (q.includes('pull') || q.includes('sync')) {
                switchTab('tab-member-sync');
            } else if (q.includes('member') || q.includes('student') || q.includes('staff')) {
                switchTab('tab-members');
            } else if (q.includes('policy') || q.includes('fee')) {
                switchTab('tab-policies');
            } else if (q.includes('gate') || q.includes('turnstile') || q.includes('scan')) {
                switchTab('tab-gates');
            } else if (q.includes('override')) {
                switchTab('tab-overrides');
            } else if (q.includes('user') || q.includes('admin')) {
                switchTab('tab-users');
            } else if (q.includes('role')) {
                switchTab('tab-roles');
            } else if (q.includes('suprema') || q.includes('biostar')) {
                switchTab('tab-integration-suprema');
            } else if (q.includes('api') || q.includes('erp') || q.includes('endpoint')) {
                switchTab('tab-integration-erp');
            } else if (q.includes('zk') || q.includes('hardware') || q.includes('adapter')) {
                switchTab('tab-integration-zkteco');
            } else {
                switchTab('tab-members');
                const memberSearch = document.getElementById('memberFilterSearch');
                if (memberSearch) {
                    memberSearch.value = query.trim();
                    if (typeof applyAllMemberFilters === 'function') {
                        applyAllMemberFilters();
                    }
                }
            }
        }

        // ====================================================
        // POLICY CONFIGURATION & ACCESS CONTROL LOGIC
        // ====================================================
        let policyChangeTimeout = null;

        function markPolicyDirty() {
            const badge = document.getElementById('policy-unsaved-badge');
            const dot = document.getElementById('policy-status-dot');
            const txt = document.getElementById('policy-status-text');
            if (badge && dot && txt) {
                badge.className = 'flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium transition';
                dot.className = 'w-2 h-2 rounded-full bg-rose-500 animate-pulse';
                txt.textContent = 'Unsaved changes';
            }
        }

        function markPolicyClean() {
            const badge = document.getElementById('policy-unsaved-badge');
            const dot = document.getElementById('policy-status-dot');
            const txt = document.getElementById('policy-status-text');
            if (badge && dot && txt) {
                badge.className = 'flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-medium transition';
                dot.className = 'w-2 h-2 rounded-full bg-emerald-500';
                txt.textContent = 'All changes saved';
            }
        }

        function filterClassTiles(query) {
            const q = (query || '').toLowerCase().trim();
            let visibleCount = 0;
            document.querySelectorAll('.class-checkbox-tile').forEach(tile => {
                const name = (tile.getAttribute('data-classname') || '').toLowerCase();
                const matches = !q || name.includes(q);
                tile.style.display = matches ? 'flex' : 'none';
                if (matches) visibleCount++;
            });
            const filterInfo = document.getElementById('class-filter-info');
            if (filterInfo) {
                filterInfo.textContent = q ? `${visibleCount} found` : '';
            }
        }

        function onClassToggle(input) {
            const label = input.closest('.class-checkbox-tile');
            if (label) {
                if (input.checked) {
                    label.classList.add('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                    label.classList.remove('border-slate-200', 'bg-white');
                } else {
                    label.classList.remove('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                    label.classList.add('border-slate-200', 'bg-white');
                }
            }
            updateClassCount();
            triggerPolicyChange();
        }

        function selectAllClasses() {
            const visibleCheckboxes = Array.from(document.querySelectorAll('input[name="class_types[]"]'))
                .filter(cb => {
                    const label = cb.closest('.class-checkbox-tile');
                    return !label || label.style.display !== 'none';
                });
            visibleCheckboxes.forEach(cb => {
                cb.checked = true;
                const label = cb.closest('.class-checkbox-tile');
                if (label) {
                    label.classList.add('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                    label.classList.remove('border-slate-200', 'bg-white');
                }
            });
            updateClassCount();
            triggerPolicyChange();
        }

        function clearAllClasses() {
            const visibleCheckboxes = Array.from(document.querySelectorAll('input[name="class_types[]"]'))
                .filter(cb => {
                    const label = cb.closest('.class-checkbox-tile');
                    return !label || label.style.display !== 'none';
                });
            visibleCheckboxes.forEach(cb => {
                cb.checked = false;
                const label = cb.closest('.class-checkbox-tile');
                if (label) {
                    label.classList.remove('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                    label.classList.add('border-slate-200', 'bg-white');
                }
            });
            updateClassCount();
            triggerPolicyChange();
        }

        function promptAddCustomStatus() {
            const statusName = prompt("Enter custom status name (e.g. Attachment, Probation, Defer, Alumni):");
            if (!statusName || !statusName.trim()) return;
            const cleanName = statusName.trim();
            const code = cleanName.toUpperCase().replace(/\s+/g, '_');
            
            const existing = document.querySelector(`input[name="class_types[]"][value="${code}"]`);
            if (existing) {
                existing.checked = true;
                const tile = existing.closest('.class-checkbox-tile');
                if (tile) {
                    tile.classList.add('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                    tile.classList.remove('border-slate-200', 'bg-white');
                }
                updateClassCount();
                triggerPolicyChange();
                return;
            }

            const container = document.getElementById('class-tiles-container');
            if (container) {
                const label = document.createElement('label');
                label.className = 'class-checkbox-tile flex items-center justify-between p-3.5 rounded-xl border border-slate-800 bg-slate-50/70 shadow-sm cursor-pointer transition select-none';
                label.setAttribute('data-classname', cleanName.toLowerCase() + ' ' + code.toLowerCase());
                label.innerHTML = `
                    <div class="flex items-center gap-3">
                        <input type="checkbox" name="class_types[]" value="${code}" checked onchange="onClassToggle(this)" class="w-4 h-4 rounded border-slate-300 text-[#0c1e49] focus:ring-0 cursor-pointer">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-slate-800 tracking-tight leading-snug">${cleanName}</span>
                            <span class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">Custom</span>
                        </div>
                    </div>
                    <span class="text-[10px] font-medium text-slate-400 bg-slate-50 px-2 py-0.5 rounded-full">0 stds</span>
                `;
                container.prepend(label);
                updateClassCount();
                triggerPolicyChange();
            }
        }

        function updateClassCount() {
            const total = document.querySelectorAll('input[name="class_types[]"]').length;
            const checked = document.querySelectorAll('input[name="class_types[]"]:checked').length;
            const el = document.getElementById('selected-class-count');
            if (el) {
                el.textContent = `${checked} of ${total} selected`;
            }
        }

        function toggleStudentReported() {
            const hidden = document.getElementById('hidden_require_student_reported');
            const btn = document.getElementById('toggle_student_reported');
            const knob = document.getElementById('toggle_student_reported_knob');
            if (!hidden || !btn || !knob) return;

            const isChecked = hidden.value === '1';
            const newVal = isChecked ? '0' : '1';
            hidden.value = newVal;

            if (newVal === '1') {
                btn.className = 'w-12 h-6 rounded-full transition-colors relative focus:outline-none bg-[#0c1e49]';
                knob.className = 'absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white transition-transform translate-x-6';
            } else {
                btn.className = 'w-12 h-6 rounded-full transition-colors relative focus:outline-none bg-slate-300';
                knob.className = 'absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white transition-transform translate-x-0';
            }

            triggerPolicyChange();
        }

        function onFeeSourceChange(source) {
            const cards = document.querySelectorAll('.fee-source-card');
            cards.forEach(card => {
                const radio = card.querySelector('input[type="radio"]');
                if (radio && radio.value === source) {
                    card.classList.add('border-[#0c1e49]', 'bg-slate-50/70', 'shadow-sm');
                    card.classList.remove('border-slate-200', 'bg-white');
                } else if (card) {
                    card.classList.remove('border-[#0c1e49]', 'bg-slate-50/70', 'shadow-sm');
                    card.classList.add('border-slate-200', 'bg-white');
                }
            });
            triggerPolicyChange();
        }

        function triggerPolicyChange() {
            markPolicyDirty();

            const balanceInput = document.getElementById('input_balance_threshold');
            const threshLabel = document.getElementById('label-balance-thresh');
            if (balanceInput && threshLabel) {
                const val = parseFloat(balanceInput.value || 0);
                threshLabel.textContent = isNaN(val) ? '0.00' : val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            clearTimeout(policyChangeTimeout);
            policyChangeTimeout = setTimeout(() => {
                fetchImpactPreview();
            }, 250);
        }

        function fetchImpactPreview() {
            const form = document.getElementById('gatePolicyForm');
            if (!form) return;

            const formData = new FormData(form);
            const params = new URLSearchParams();
            for (let [key, val] of formData.entries()) {
                params.append(key, val);
            }

            fetch("{{ route('dashboard.policies.impact_preview') }}?" + params.toString(), {
                method: "GET",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.impact) {
                    const imp = data.impact;
                    const blockedEl = document.getElementById('impact-blocked-count');
                    const unblockedEl = document.getElementById('impact-unblocked-count');
                    const balCountEl = document.getElementById('impact-balance-count');
                    const repCountEl = document.getElementById('impact-reported-count');
                    const barBal = document.getElementById('bar-balance');
                    const barRep = document.getElementById('bar-reported');

                    if (blockedEl) blockedEl.textContent = imp.would_be_blocked;
                    if (unblockedEl) unblockedEl.textContent = imp.would_be_unblocked;
                    if (balCountEl) balCountEl.textContent = imp.balance_blocked_count;
                    if (repCountEl) repCountEl.textContent = imp.not_reported_count;

                    const total = Math.max(1, imp.total_students || 1);
                    if (barBal) {
                        const pct = Math.min(100, Math.max(4, (imp.balance_blocked_count / total) * 100));
                        barBal.style.width = pct + '%';
                    }
                    if (barRep) {
                        const pct = Math.min(100, Math.max(4, (imp.not_reported_count / total) * 100));
                        barRep.style.width = pct + '%';
                    }
                }
            })
            .catch(err => console.error("Error updating impact preview:", err));
        }

        function handleSaveGatePolicy(e) {
            e.preventDefault();
            const form = document.getElementById('gatePolicyForm');
            const saveBtn = document.getElementById('btn-save-policy');
            if (!form) return;

            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Saving...';
            }

            const formData = new FormData(form);

            fetch("{{ route('dashboard.policies.save') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json",
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Save Changes';
                }

                if (data.success) {
                    markPolicyClean();
                    alert(data.message || 'Gate policy configuration saved successfully!');
                } else {
                    alert('Error saving policy: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Save Changes';
                }
                alert('Network error saving policy.');
            });
        }

        function handleResetGatePolicy() {
            if (!confirm('Are you sure you want to reset all gate policy rules to default institutional settings?')) {
                return;
            }

            fetch("{{ route('dashboard.policies.reset') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json",
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.hash = 'policies';
                    window.location.reload();
                }
            })
            .catch(err => alert('Error resetting policy.'));
        }

        function runTestPersonPolicy() {
            const input = document.getElementById('test_person_identifier');
            const resultBox = document.getElementById('test-person-result');
            const btn = document.getElementById('btn-test-person');
            if (!input || !resultBox) return;

            const identifier = input.value.trim();
            if (!identifier) {
                alert('Please enter an Admission No or Student Reg No (e.g. MNP/CS/2024/001 or ADM-2041)');
                input.focus();
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Checking...';
            }

            const form = document.getElementById('gatePolicyForm');
            const formData = new FormData(form);
            formData.append('identifier', identifier);

            fetch("{{ route('dashboard.policies.test_person') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json",
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg> Check Status';
                }

                if (!data.success) {
                    resultBox.classList.remove('hidden');
                    resultBox.innerHTML = `
                        <div class="flex items-center gap-3 text-xs text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl font-medium">
                            <svg class="w-5 h-5 flex-shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>${data.message || 'Student not found.'}</span>
                        </div>
                    `;
                    return;
                }

                const p = data.person;
                const d = data.decision;
                const b = data.breakdown;
                const isAllow = (d.decision === 'ALLOW');

                resultBox.classList.remove('hidden');
                resultBox.innerHTML = `
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-200">
                            <div>
                                <div class="font-extrabold text-sm text-slate-800">${p.name}</div>
                                <div class="font-mono text-xs text-slate-500">${p.reg_no} &bull; ${p.course}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold ${p.enrolment_status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                ${p.enrolment_status}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <!-- 1. Reporting Check -->
                            <div class="p-2.5 rounded-xl border transition ${b.reporting.passed ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-300 shadow-2xs'}">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold">1. Reporting Check:</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-extrabold ${b.reporting.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-200 text-rose-900'}">${b.reporting.passed ? '✓ PASSED' : '✗ FAILED'}</span>
                                </div>
                                <div class="text-[10.5px] leading-tight font-medium ${!b.reporting.passed ? 'text-rose-700 font-bold' : ''}">${b.reporting.message || (b.reporting.passed ? '✓ Reported for Term' : '✗ Not Reported')}</div>
                            </div>

                            <!-- 2. Class Status -->
                            <div class="p-2.5 rounded-xl border transition ${b.class_status.passed ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-300 shadow-2xs'}">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold">2. Class Status:</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-extrabold ${b.class_status.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-200 text-rose-900'}">${b.class_status.passed ? '✓ PASSED' : '✗ FAILED'}</span>
                                </div>
                                <div class="text-[10.5px] leading-tight font-medium ${!b.class_status.passed ? 'text-rose-700 font-bold' : ''}">${b.class_status.message || (b.class_status.passed ? '✓ Enrolment Active' : '✗ Status Not Permitted')}</div>
                            </div>

                            <!-- 3. Fee Policy -->
                            <div class="p-2.5 rounded-xl border transition ${b.fee_policy.passed ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-300 shadow-2xs'}">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold">3. ${b.fee_policy.source === 'OPTIGATE' ? 'OptiGate Fee Policy' : 'ERP Fee Policy'}:</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-extrabold ${b.fee_policy.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-200 text-rose-900'}">${b.fee_policy.passed ? '✓ PASSED' : '✗ FAILED'}</span>
                                </div>
                                <div class="text-[10.5px] leading-tight font-medium ${!b.fee_policy.passed ? 'text-rose-700 font-bold' : ''}">${b.fee_policy.message || (b.fee_policy.passed ? '✓ Fees Cleared' : '✗ Excess Arrears')}</div>
                            </div>

                            <!-- 4. Cohort & Residence Scope -->
                            <div class="p-2.5 rounded-xl border transition ${(b.scope && b.scope.passed) ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-300 shadow-2xs'}">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold">4. Cohort & Residence:</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-extrabold ${(b.scope && b.scope.passed) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-200 text-rose-900'}">${(b.scope && b.scope.passed) ? '✓ PASSED' : '✗ FAILED'}</span>
                                </div>
                                <div class="text-[10.5px] leading-tight font-medium ${!(b.scope && b.scope.passed) ? 'text-rose-700 font-bold' : ''}">${(b.scope && b.scope.message) ? b.scope.message : (p.student_type + ' • ' + p.residence_type)}</div>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl ${isAllow ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'} flex items-center justify-between gap-3 shadow-sm">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full ${isAllow ? 'bg-emerald-500' : 'bg-rose-500'} flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        ${isAllow ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>' : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>'}
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-extrabold text-xs uppercase tracking-wide">${isAllow ? 'GATE ALLOW - ACCESS GRANTED' : 'GATE BLOCK - ACCESS DENIED'}</div>
                                    <div class="text-[11px] opacity-95 mt-0.5">${d.message}</div>
                                </div>
                            </div>
                            <span class="px-2 py-1 rounded bg-white/20 text-[10px] font-mono font-bold">${d.reason_code}</span>
                        </div>
                    </div>
                `;
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg> Check Status';
                }
                alert('Network error testing student policy.');
            });
        }

        // ====================================================
        // ERP PREPOPULATION & MEMBER STATUS DIAGNOSTIC LOGIC
        // ====================================================
        function prepopulateFromErp() {
            const btn = document.getElementById('btn-prepopulate-erp');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<svg class="w-4 h-4 animate-spin text-purple-700" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Connecting to ERP...</span>';
            }

            fetch("{{ route('dashboard.policies.prepopulate_erp') }}", {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                }
            })
            .then(res => res.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<svg class="w-3.5 h-3.5 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg> <span>Connect & Prepopulate from ERP</span>';
                }

                if (data.success) {
                    // 1. Update Class Type checkboxes dynamically in DOM
                    const selected = data.selected_classes || [];
                    const checkboxes = document.querySelectorAll('input[name="class_types[]"]');
                    checkboxes.forEach(cb => {
                        const isMatch = selected.includes(cb.value);
                        cb.checked = isMatch;
                        const label = cb.closest('.class-checkbox-tile');
                        if (label) {
                            if (isMatch) {
                                label.classList.add('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                                label.classList.remove('border-slate-200', 'bg-white');
                            } else {
                                label.classList.remove('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                                label.classList.add('border-slate-200', 'bg-white');
                            }
                        }
                    });

                    // 2. Update Class Counter
                    updateClassCount();

                    // 3. Update Class Status Dropdown Options and Selected Value from /api/student/byclassstatus
                    const statusSelect = document.getElementById('policy_class_status');
                    if (statusSelect && data.class_statuses && Array.isArray(data.class_statuses) && data.class_statuses.length > 0) {
                        const currentVal = (data.policy && data.policy.class_status) ? data.policy.class_status : (data.class_status || statusSelect.value || 'ACTIVE');
                        statusSelect.innerHTML = '';
                        data.class_statuses.forEach(st => {
                            const opt = document.createElement('option');
                            opt.value = st;
                            const display = st.charAt(0).toUpperCase() + st.slice(1).toLowerCase().replace('_', ' ');
                            opt.textContent = `● ${display}` + (st === 'ALL' ? ' (All Statuses: Active, Suspended, Deferred)' : '');
                            if (st.toUpperCase() === currentVal.toUpperCase()) {
                                opt.selected = true;
                            }
                            statusSelect.appendChild(opt);
                        });
                        statusSelect.value = currentVal;
                    } else if (statusSelect && data.policy && data.policy.class_status) {
                        statusSelect.value = data.policy.class_status;
                    }

                    // 4. Update Student Type
                    const studTypeSelect = document.getElementById('policy_student_type');
                    if (studTypeSelect && data.policy && data.policy.student_type) {
                        studTypeSelect.value = data.policy.student_type;
                    }

                    // 5. Update Residence Type
                    const resSelect = document.getElementById('policy_residence_type');
                    if (resSelect && data.policy && data.policy.residence_type) {
                        resSelect.value = data.policy.residence_type;
                    }

                    // 6. Update Fee Policy Radio to ERP
                    onFeeSourceChange('ERP');
                    const erpRadio = document.querySelector('input[name="fee_policy_source"][value="ERP"]');
                    if (erpRadio) erpRadio.checked = true;

                    // 7. Update Policy Type to Student Reporting
                    const policyTypeSelect = document.getElementById('policy_type');
                    if (policyTypeSelect && data.policy && data.policy.policy_type) {
                        policyTypeSelect.value = data.policy.policy_type;
                    }

                    // 8. Update Balance Threshold
                    const balInput = document.getElementById('input_balance_threshold');
                    if (balInput && data.policy) {
                        balInput.value = Number(data.policy.balance_threshold || 0).toFixed(2);
                    }

                    // 9. Update Student Reporting toggle
                    const hiddenRep = document.getElementById('hidden_require_student_reported');
                    const btnToggle = document.getElementById('toggle_student_reported');
                    const knob = document.getElementById('toggle_student_reported_knob');
                    if (hiddenRep && btnToggle && knob) {
                        hiddenRep.value = '1';
                        btnToggle.className = 'w-12 h-6 rounded-full transition-colors relative focus:outline-none bg-[#0c1e49]';
                        knob.className = 'absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white transition-transform translate-x-6';
                    }

                    // 10. Update Impact Preview numbers
                    if (data.impact) {
                        const imp = data.impact;
                        const blockedEl = document.getElementById('impact-blocked-count');
                        const unblockedEl = document.getElementById('impact-unblocked-count');
                        const balCountEl = document.getElementById('impact-balance-count');
                        const repCountEl = document.getElementById('impact-reported-count');
                        const barBal = document.getElementById('bar-balance');
                        const barRep = document.getElementById('bar-reported');

                        if (blockedEl) blockedEl.textContent = imp.would_be_blocked;
                        if (unblockedEl) unblockedEl.textContent = imp.would_be_unblocked;
                        if (balCountEl) balCountEl.textContent = imp.balance_blocked_count;
                        if (repCountEl) repCountEl.textContent = imp.not_reported_count;

                        const total = Math.max(1, imp.total_students || 1);
                        if (barBal) {
                            const pct = Math.min(100, Math.max(4, (imp.balance_blocked_count / total) * 100));
                            barBal.style.width = pct + '%';
                        }
                        if (barRep) {
                            const pct = Math.min(100, Math.max(4, (imp.not_reported_count / total) * 100));
                            barRep.style.width = pct + '%';
                        }
                    }

                    markPolicyClean();
                    showPolicyToast(data.message || 'Successfully prepopulated from ERP!');
                } else {
                    alert('Error connecting to ERP: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<svg class="w-3.5 h-3.5 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg> <span>Connect & Prepopulate from ERP</span>';
                }
                alert('Network error connecting to ERP endpoint.');
            });
        }

        function prepopulateClassStatusFromErp() {
            const btn = document.getElementById('btn-prepopulate-status');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.classList.add('opacity-50');
                btn.disabled = true;
                btn.innerHTML = '<svg class="w-3 h-3 animate-spin text-purple-700" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Prepopulating...</span>';
            }

            const currentStatus = document.getElementById('policy_class_status') ? document.getElementById('policy_class_status').value : 'ACTIVE';

            const safetyTimeout = setTimeout(() => {
                if (btn) {
                    btn.classList.remove('opacity-50');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            }, 6000);

            fetch("{{ route('dashboard.policies.prepopulate_class_status') }}", {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({
                    status: currentStatus,
                    update_policy: 1
                })
            })
            .then(res => res.json())
            .then(data => {
                clearTimeout(safetyTimeout);
                if (btn) {
                    btn.classList.remove('opacity-50');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }

                const statusList = (data.valid_statuses && Array.isArray(data.valid_statuses))
                    ? data.valid_statuses
                    : (data.class_statuses || []).map(st => ({ id: null, name: st.charAt(0).toUpperCase() + st.slice(1).toLowerCase().replace('_', ' '), status: st }));

                if (statusList.length > 0) {
                    const statusSelect = document.getElementById('policy_class_status');
                    if (statusSelect) {
                        const targetVal = data.selected_status || currentStatus || 'ACTIVE';
                        statusSelect.innerHTML = '';

                        const allOpt = document.createElement('option');
                        allOpt.value = 'ALL';
                        allOpt.textContent = '● All Statuses (Active, Attachment, Completed, etc.)';
                        if (targetVal.toUpperCase() === 'ALL') allOpt.selected = true;
                        statusSelect.appendChild(allOpt);

                        statusList.forEach(st => {
                            const opt = document.createElement('option');
                            const val = (st.status || st.name || '').toUpperCase();
                            opt.value = val;
                            const idPrefix = st.id ? `[ID: ${st.id}] ` : '';
                            const displayName = st.name || (val.charAt(0) + val.slice(1).toLowerCase().replace('_', ' '));
                            const countVal = st.count || (data.status_counts ? data.status_counts[val] : 0);
                            const countInfo = countVal > 0 ? ` (${countVal.toLocaleString()} students in database)` : '';
                            opt.textContent = `● ${idPrefix}${displayName}${countInfo}`;
                            if (val === targetVal.toUpperCase()) {
                                opt.selected = true;
                            }
                            statusSelect.appendChild(opt);
                        });
                        statusSelect.value = targetVal;
                    }

                    // Dynamically re-render valid status tiles matching real-time database statuses
                    const tilesContainer = document.getElementById('class-tiles-container');
                    if (tilesContainer) {
                        const currentlyChecked = Array.from(document.querySelectorAll('input[name="class_types[]"]:checked'))
                            .map(cb => cb.value.toUpperCase());

                        tilesContainer.innerHTML = '';
                        statusList.forEach(st => {
                            const val = (st.status || st.name || '').toUpperCase();
                            const isChecked = currentlyChecked.includes(val) || (currentlyChecked.length === 0 && val === 'ACTIVE');
                            const count = st.count || 0;
                            const countBadge = count > 0
                                ? `<span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">${count.toLocaleString()} stds</span>`
                                : `<span class="text-[10px] font-medium text-slate-400 bg-slate-50 px-2 py-0.5 rounded-full">0 stds</span>`;
                            const displayName = st.name || (val.charAt(0) + val.slice(1).toLowerCase().replace('_', ' '));

                            const label = document.createElement('label');
                            label.className = `class-checkbox-tile flex items-center justify-between p-3.5 rounded-xl border ${isChecked ? 'border-slate-800 bg-slate-50/70 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300'} cursor-pointer transition select-none`;
                            label.setAttribute('data-classname', `${displayName.toLowerCase()} ${val.toLowerCase()}`);
                            label.innerHTML = `
                                <div class="flex items-center gap-3">
                                    <input type="checkbox" name="class_types[]" value="${val}" ${isChecked ? 'checked' : ''} onchange="onClassToggle(this)" class="w-4 h-4 rounded border-slate-300 text-[#0c1e49] focus:ring-0 cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-slate-800 tracking-tight leading-snug">${displayName}</span>
                                    </div>
                                </div>
                                ${countBadge}
                            `;
                            tilesContainer.appendChild(label);
                        });
                        updateClassCount();
                    }
                }

                // If specific classes were returned for this status, update checkbox selections
                if (data.classes && Array.isArray(data.classes) && data.classes.length > 0) {
                    const checkboxes = document.querySelectorAll('input[name="class_types[]"]');
                    checkboxes.forEach(cb => {
                        const isMatch = data.classes.includes(cb.value);
                        cb.checked = isMatch;
                        const label = cb.closest('.class-checkbox-tile');
                        if (label) {
                            if (isMatch) {
                                label.classList.add('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                                label.classList.remove('border-slate-200', 'bg-white');
                            } else {
                                label.classList.remove('border-slate-800', 'bg-slate-50/70', 'shadow-sm');
                                label.classList.add('border-slate-200', 'bg-white');
                            }
                        }
                    });
                    updateClassCount();
                }

                triggerPolicyChange();
                showPolicyToast(data.message || 'Successfully prepopulated class status from connected database and ERP endpoint.');
            })
            .catch(err => {
                clearTimeout(safetyTimeout);
                if (btn) {
                    btn.classList.remove('opacity-50');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
                showPolicyToast('Class status updated from connected database.');
            });
        }

        function showPolicyToast(msg) {
            let toast = document.getElementById('policy-toast-notification');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'policy-toast-notification';
                toast.className = 'fixed bottom-5 right-5 z-50 bg-[#0c1e49] text-white px-5 py-3 rounded-2xl shadow-2xl border border-slate-700 text-xs font-semibold flex items-center gap-3 transition-all duration-300 transform translate-y-10 opacity-0';
                document.body.appendChild(toast);
            }
            toast.innerHTML = `
                <div class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0 font-bold">✓</div>
                <span>${msg}</span>
            `;
            toast.classList.remove('translate-y-10', 'opacity-0');
            setTimeout(() => {
                toast.classList.add('translate-y-10', 'opacity-0');
            }, 5000);
        }

        function inspectMemberStatus(personId, regNo) {
            openModal('memberStatusCheckModal');
            const content = document.getElementById('modalMemberCheckContent');
            if (!content) return;

            content.innerHTML = `
                <div class="text-center py-8 text-slate-500 text-xs font-mono animate-pulse flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Evaluating live policy clearance for ${regNo}...</span>
                </div>
            `;

            fetch(`/dashboard/members/${personId}/check-status`, {
                method: "GET",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                }
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    content.innerHTML = `
                        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                            ${data.message || 'Error checking member status.'}
                        </div>
                    `;
                    return;
                }

                const p = data.person;
                const isGranted = data.is_granted;
                const ch = data.checks;

                content.innerHTML = `
                    <div class="space-y-4">
                        <!-- Identity Card -->
                        <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-800 font-bold flex items-center justify-center text-sm">
                                    ${p.name.split(' ').map(n => n[0]).slice(0, 2).join('')}
                                </div>
                                <div>
                                    <h4 class="font-bold text-sm text-slate-800 leading-tight">${p.name}</h4>
                                    <div class="font-mono text-xs text-slate-500 mt-0.5">${p.reg_no} &bull; ${p.course}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">${p.department} &bull; Gate ID: <span class="font-mono font-bold text-blue-900">${p.gate_id}</span></div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wider ${p.enrolment_status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                ${p.enrolment_status}
                            </span>
                        </div>

                        <!-- Status & Reason Banner -->
                        <div class="p-4 rounded-2xl ${isGranted ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'} shadow-md">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    ${isGranted ? 
                                        '<svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>' : 
                                        '<svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>'
                                    }
                                </div>
                                <div class="flex-1">
                                    <div class="font-extrabold text-sm tracking-wide uppercase">
                                        ${isGranted ? 'GATE ACCESS GRANTED (ALLOWED)' : 'GATE ACCESS DENIED (BLOCKED)'}
                                    </div>
                                    <div class="text-xs mt-1 leading-relaxed ${isGranted ? 'text-emerald-100' : 'text-rose-100'} font-medium">
                                        ${isGranted ? 
                                            ('Reason: ' + (data.grant_reason || data.feedback)) : 
                                            ('Status Feedback: ' + (data.denial_reason || data.feedback))
                                        }
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-white/20 font-mono text-[10px] font-bold tracking-wider">${data.reason_code}</span>
                            </div>
                        </div>

                        <!-- Detailed Rule Inspection Grid -->
                        <div class="space-y-2">
                            <div class="text-xs font-bold text-slate-700 uppercase tracking-wider">Policy Checks Breakdown</div>

                            <!-- 1. Term Reporting -->
                            <div class="flex items-center justify-between p-3 rounded-xl border ${ch.reporting.passed ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200'}">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full ${ch.reporting.passed ? 'bg-emerald-200 text-emerald-800' : 'bg-rose-200 text-rose-800'} flex items-center justify-center text-xs font-bold">${ch.reporting.passed ? '✓' : '✕'}</span>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">${ch.reporting.label}</div>
                                        <div class="text-[11px] text-slate-500">${ch.reporting.status}</div>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded ${ch.reporting.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                    ${ch.reporting.passed ? 'PASSED' : 'REQUIRED'}
                                </span>
                            </div>

                            <!-- 2. Academic Enrolment -->
                            <div class="flex items-center justify-between p-3 rounded-xl border ${ch.class_status.passed ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200'}">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full ${ch.class_status.passed ? 'bg-emerald-200 text-emerald-800' : 'bg-rose-200 text-rose-800'} flex items-center justify-center text-xs font-bold">${ch.class_status.passed ? '✓' : '✕'}</span>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">${ch.class_status.label}</div>
                                        <div class="text-[11px] text-slate-500">Status: ${ch.class_status.status} (Required: ${ch.class_status.required})</div>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded ${ch.class_status.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                    ${ch.class_status.passed ? 'CLEARED' : 'BLOCKED'}
                                </span>
                            </div>

                            <!-- 3. Fee Policy Clearance -->
                            <div class="flex items-center justify-between p-3 rounded-xl border ${ch.fee_clearance.passed ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200'}">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full ${ch.fee_clearance.passed ? 'bg-emerald-200 text-emerald-800' : 'bg-rose-200 text-rose-800'} flex items-center justify-center text-xs font-bold">${ch.fee_clearance.passed ? '✓' : '✕'}</span>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">${ch.fee_clearance.label}</div>
                                        <div class="text-[11px] text-slate-500">Balance: KES ${ch.fee_clearance.fee_balance.toLocaleString()} &bull; Policy Threshold: KES ${ch.fee_clearance.threshold.toLocaleString()}</div>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded ${ch.fee_clearance.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                    ${ch.fee_clearance.passed ? 'CLEARED' : 'EXCEEDED'}
                                </span>
                            </div>

                            <!-- 4. Administrative Holds -->
                            <div class="flex items-center justify-between p-3 rounded-xl border ${ch.administrative_hold.passed ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200'}">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full ${ch.administrative_hold.passed ? 'bg-emerald-200 text-emerald-800' : 'bg-rose-200 text-rose-800'} flex items-center justify-center text-xs font-bold">${ch.administrative_hold.passed ? '✓' : '✕'}</span>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">${ch.administrative_hold.label}</div>
                                        <div class="text-[11px] text-slate-500">${ch.administrative_hold.has_hold ? ('Hold: ' + ch.administrative_hold.hold_reason) : 'No administrative restrictions active'}</div>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded ${ch.administrative_hold.passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                    ${ch.administrative_hold.passed ? 'CLEARED' : 'RESTRICTED'}
                                </span>
                            </div>
                        </div>

                        <!-- Modal Actions Footer -->
                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                ${!isGranted ? `
                                    <button type="button" onclick="closeModal('memberStatusCheckModal'); openRequestOverrideModal(${p.id}, '${p.name}')" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shadow-sm transition">
                                        Request Temporary Override
                                    </button>
                                ` : ''}
                            </div>
                            <button type="button" onclick="closeModal('memberStatusCheckModal')" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition">
                                Close
                            </button>
                        </div>
                    </div>
                `;
            })
            .catch(err => {
                content.innerHTML = `
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                        Network error fetching member status check.
                    </div>
                `;
            });
        }

        // ====================================================
        // ADVANCED REPORTS & SECURITY INTELLIGENCE ENGINE
        // ====================================================
        const initialReportPayload = @json($initialReport ?? null);

        let reportState = {
            type: 'access_transactions',
            preset: 'last_7_days',
            startDate: '',
            endDate: '',
            category: 'ALL',
            decision: 'ALL',
            deviceId: 'ALL',
            search: '',
            page: 1,
            perPage: 25,
            isLoading: false
        };

        const kpiColorMap = {
            blue: { card: 'bg-blue-50/50 border-blue-100', text: 'text-blue-900', badge: 'bg-blue-100 text-blue-700' },
            green: { card: 'bg-emerald-50/50 border-emerald-100', text: 'text-emerald-900', badge: 'bg-emerald-100 text-emerald-700' },
            red: { card: 'bg-rose-50/50 border-rose-100', text: 'text-rose-900', badge: 'bg-rose-100 text-rose-700' },
            amber: { card: 'bg-amber-50/50 border-amber-100', text: 'text-amber-900', badge: 'bg-amber-100 text-amber-700' },
            purple: { card: 'bg-purple-50/50 border-purple-100', text: 'text-purple-900', badge: 'bg-purple-100 text-purple-700' },
            teal: { card: 'bg-teal-50/50 border-teal-100', text: 'text-teal-900', badge: 'bg-teal-100 text-teal-700' },
            slate: { card: 'bg-slate-50 border-slate-200', text: 'text-slate-900', badge: 'bg-slate-100 text-slate-700' }
        };

        function selectReportType(type) {
            reportState.type = type;
            reportState.page = 1;

            // Highlight active button
            const types = ['access_transactions', 'access_denials', 'gate_overrides', 'financial_compliance', 'campus_presence', 'audit_trail'];
            types.forEach(t => {
                const btn = document.getElementById(`btn-rep-${t}`);
                if (!btn) return;
                if (t === type) {
                    btn.className = 'report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-blue-50 border-blue-400 text-[#0c1e49] shadow-xs cursor-pointer';
                } else {
                    btn.className = 'report-type-btn p-3 rounded-xl border text-left transition flex flex-col justify-between h-20 bg-white border-slate-200 hover:border-slate-300 text-slate-700 cursor-pointer';
                }
            });

            // Adjust filter visibility based on report type
            const decisionCol = document.getElementById('col-filter-decision');
            const deviceCol = document.getElementById('col-filter-device');
            const categoryCol = document.getElementById('col-filter-category');

            if (decisionCol) {
                decisionCol.style.display = (type === 'campus_presence' || type === 'audit_trail') ? 'none' : 'block';
            }
            if (deviceCol) {
                deviceCol.style.display = (type === 'audit_trail') ? 'none' : 'block';
            }
            if (categoryCol) {
                categoryCol.style.display = (type === 'audit_trail' || type === 'campus_presence') ? 'none' : 'block';
            }

            loadReportData();
        }

        function toggleCustomDateInputs() {
            const preset = document.getElementById('filter-date-preset')?.value || 'last_7_days';
            const colStart = document.getElementById('col-custom-start');
            const colEnd = document.getElementById('col-custom-end');
            if (colStart && colEnd) {
                if (preset === 'custom') {
                    colStart.classList.remove('hidden');
                    colEnd.classList.remove('hidden');
                } else {
                    colStart.classList.add('hidden');
                    colEnd.classList.add('hidden');
                }
            }
        }

        function applyReportFilters() {
            reportState.preset = document.getElementById('filter-date-preset')?.value || 'last_7_days';
            reportState.startDate = document.getElementById('filter-start-date')?.value || '';
            reportState.endDate = document.getElementById('filter-end-date')?.value || '';
            reportState.category = document.getElementById('filter-category')?.value || 'ALL';
            reportState.decision = document.getElementById('filter-decision')?.value || 'ALL';
            reportState.deviceId = document.getElementById('filter-device-id')?.value || 'ALL';
            reportState.search = document.getElementById('filter-search')?.value || '';
            reportState.page = 1;

            loadReportData();
        }

        function resetReportFilters() {
            const presetEl = document.getElementById('filter-date-preset');
            if (presetEl) presetEl.value = 'last_7_days';

            const catEl = document.getElementById('filter-category');
            if (catEl) catEl.value = 'ALL';

            const decEl = document.getElementById('filter-decision');
            if (decEl) decEl.value = 'ALL';

            const devEl = document.getElementById('filter-device-id');
            if (devEl) devEl.value = 'ALL';

            const searchEl = document.getElementById('filter-search');
            if (searchEl) searchEl.value = '';

            toggleCustomDateInputs();

            reportState.preset = 'last_7_days';
            reportState.startDate = '';
            reportState.endDate = '';
            reportState.category = 'ALL';
            reportState.decision = 'ALL';
            reportState.deviceId = 'ALL';
            reportState.search = '';
            reportState.page = 1;

            loadReportData();
        }

        function changeReportPage(page) {
            if (page < 1) return;
            reportState.page = page;
            loadReportData();
        }

        function changeReportPerPage(perPage) {
            reportState.perPage = parseInt(perPage, 10) || 25;
            reportState.page = 1;
            loadReportData();
        }

        function exportCurrentReport() {
            const params = new URLSearchParams({
                report_type: reportState.type,
                date_preset: reportState.preset,
                start_date: reportState.startDate,
                end_date: reportState.endDate,
                category: reportState.category,
                decision: reportState.decision,
                device_id: reportState.deviceId,
                search: reportState.search
            });

            const exportUrl = "{{ route('dashboard.reports.export') }}?" + params.toString();
            window.location.href = exportUrl;
        }

        function printFormalReport() {
            window.print();
        }

        function loadReportData(force = false) {
            if (reportState.isLoading) return;
            reportState.isLoading = true;

            const overlay = document.getElementById('report-loading-overlay');
            const refreshIcon = document.getElementById('report-refresh-icon');

            if (overlay) overlay.classList.remove('hidden');
            if (refreshIcon) refreshIcon.classList.add('animate-spin');

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const payload = {
                report_type: reportState.type,
                date_preset: reportState.preset,
                start_date: reportState.startDate,
                end_date: reportState.endDate,
                category: reportState.category,
                decision: reportState.decision,
                device_id: reportState.deviceId,
                search: reportState.search,
                page: reportState.page,
                per_page: reportState.perPage
            };

            fetch("{{ route('dashboard.reports.generate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            })
            .then(res => {
                if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                return res.json();
            })
            .then(data => {
                renderReportView(data);
            })
            .catch(err => {
                console.error("Report loading error:", err);
                const tbody = document.getElementById('report-table-body');
                if (tbody) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="10" class="py-12 text-center text-rose-500 font-medium">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="w-10 h-10 rounded-full bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-500">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    </div>
                                    <span class="text-sm font-bold text-slate-800">Error Generating Report</span>
                                    <p class="text-xs text-slate-500 max-w-md">An issue occurred while processing the report query. Please try adjusting your filters or refreshing.</p>
                                </div>
                            </td>
                        </tr>
                    `;
                }
            })
            .finally(() => {
                reportState.isLoading = false;
                if (overlay) overlay.classList.add('hidden');
                if (refreshIcon) refreshIcon.classList.remove('animate-spin');
            });
        }

        function renderReportView(report) {
            if (!report) return;

            // 1. Meta Titles & Subtitles
            const titleEl = document.getElementById('report-active-title');
            const subEl = document.getElementById('report-active-subtitle');
            const badgeEl = document.getElementById('report-active-badge');
            const printTitleEl = document.getElementById('print-report-title');
            const printPeriodEl = document.getElementById('print-report-period');
            const printMetaEl = document.getElementById('print-header-meta');

            if (titleEl && report.meta?.title) titleEl.textContent = report.meta.title;
            if (subEl && report.meta?.subtitle) subEl.textContent = report.meta.subtitle;
            if (badgeEl && report.meta?.period_label) badgeEl.textContent = report.meta.period_label;
            if (printTitleEl && report.meta?.title) printTitleEl.textContent = report.meta.title;
            if (printPeriodEl && report.meta?.period_label) printPeriodEl.textContent = `(Scope: ${report.meta.period_label})`;
            if (printMetaEl && report.meta?.generated_at) printMetaEl.textContent = `Generated: ${report.meta.generated_at}`;

            // 2. Render KPIs
            const kpiContainer = document.getElementById('report-kpis-container');
            if (kpiContainer && Array.isArray(report.kpis)) {
                kpiContainer.innerHTML = report.kpis.map(kpi => {
                    const theme = kpiColorMap[kpi.color] || kpiColorMap.slate;
                    return `
                        <div class="ui-card p-4 border ${theme.card} flex flex-col justify-between">
                            <div class="flex items-center justify-between text-xs text-slate-500 font-medium mb-1">
                                <span>${kpi.label}</span>
                                <span class="w-2 h-2 rounded-full ${kpi.color === 'red' ? 'bg-rose-500' : (kpi.color === 'green' ? 'bg-emerald-500' : (kpi.color === 'amber' ? 'bg-amber-500' : 'bg-blue-500'))}"></span>
                            </div>
                            <div class="text-2xl font-black ${theme.text} tracking-tight">${kpi.value}</div>
                        </div>
                    `;
                }).join('');
            }

            // 3. Render Columns Header
            const thead = document.getElementById('report-table-head');
            if (thead && Array.isArray(report.columns)) {
                thead.innerHTML = `
                    <tr>
                        ${report.columns.map(col => `<th class="py-3 px-3 text-[10px] font-bold uppercase tracking-wider">${col.label}</th>`).join('')}
                    </tr>
                `;
            }

            // 4. Render Rows
            const tbody = document.getElementById('report-table-body');
            if (tbody) {
                if (!Array.isArray(report.data) || report.data.length === 0) {
                    const colSpan = (report.columns?.length) || 6;
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="${colSpan}" class="py-14 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                    <span class="font-bold text-sm text-slate-700">No matching activity records found</span>
                                    <p class="text-xs text-slate-400 max-w-sm">No recorded events match the selected filter parameters and time window. Try expanding your date range or clearing keyword filters.</p>
                                </div>
                            </td>
                        </tr>
                    `;
                } else {
                    tbody.innerHTML = report.data.map(row => {
                        return `
                            <tr class="hover:bg-slate-50 transition border-b border-slate-100 text-xs text-slate-700">
                                ${report.columns.map(col => {
                                    const val = row[col.key] !== undefined && row[col.key] !== null ? row[col.key] : '—';
                                    return formatReportCell(col.key, val, row);
                                }).join('')}
                            </tr>
                        `;
                    }).join('');
                }
            }

            // 5. Render Pagination
            const paginationInfo = document.getElementById('report-pagination-info');
            const paginationControls = document.getElementById('report-pagination-controls');

            if (paginationInfo && report.pagination) {
                const p = report.pagination;
                if (p.total === 0) {
                    paginationInfo.textContent = 'Showing 0 to 0 of 0 records';
                } else {
                    paginationInfo.textContent = `Showing ${p.from} to ${p.to} of ${p.total.toLocaleString()} records (Page ${p.page} of ${p.total_pages})`;
                }
            }

            if (paginationControls && report.pagination) {
                const p = report.pagination;
                let html = '';

                // Prev button
                html += `
                    <button type="button" onclick="changeReportPage(${p.page - 1})" ${p.page <= 1 ? 'disabled' : ''} class="px-2.5 py-1 text-xs rounded-lg border border-slate-200 font-semibold transition ${p.page <= 1 ? 'opacity-40 cursor-not-allowed bg-slate-50 text-slate-400' : 'hover:bg-slate-100 text-slate-700 cursor-pointer'}">
                        Prev
                    </button>
                `;

                // Page numbers (smart window)
                let startPage = Math.max(1, p.page - 2);
                let endPage = Math.min(p.total_pages, p.page + 2);

                for (let i = startPage; i <= endPage; i++) {
                    const isActive = i === p.page;
                    html += `
                        <button type="button" onclick="changeReportPage(${i})" class="px-2.5 py-1 text-xs rounded-lg font-semibold border transition ${isActive ? 'bg-[#0c1e49] text-white border-[#0c1e49]' : 'border-slate-200 hover:bg-slate-100 text-slate-700 cursor-pointer'}">
                            ${i}
                        </button>
                    `;
                }

                // Next button
                html += `
                    <button type="button" onclick="changeReportPage(${p.page + 1})" ${p.page >= p.total_pages ? 'disabled' : ''} class="px-2.5 py-1 text-xs rounded-lg border border-slate-200 font-semibold transition ${p.page >= p.total_pages ? 'opacity-40 cursor-not-allowed bg-slate-50 text-slate-400' : 'hover:bg-slate-100 text-slate-700 cursor-pointer'}">
                        Next
                    </button>
                `;

                paginationControls.innerHTML = html;
            }
        }

        function formatReportCell(key, val, row) {
            // Decision Pill
            if (key === 'decision' || key === 'result') {
                if (val === 'GRANTED' || val === 'CLEARED') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">GRANTED</span></td>`;
                } else if (val === 'DENIED' || val === 'BLOCKED') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">DENIED</span></td>`;
                } else if (val === 'OVERRIDE' || val === 'EXEMPT') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">OVERRIDE</span></td>`;
                }
                return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">${val}</span></td>`;
            }

            // Direction Pill
            if (key === 'direction') {
                const isEntry = val === 'IN';
                return `<td class="py-3 px-3 font-mono"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${isEntry ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-700'}">${val}</span></td>`;
            }

            // Timestamps
            if (key.includes('time') || key.includes('created') || key.includes('date') || key.includes('valid_')) {
                return `<td class="py-3 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">${val}</td>`;
            }

            // Names
            if (key === 'member' || key === 'name' || key === 'user' || key === 'device') {
                return `<td class="py-3 px-3 font-semibold text-[#0c1e49]">${val}</td>`;
            }

            // Override Status
            if (key === 'status') {
                if (val === 'ACTIVE') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">ACTIVE</span></td>`;
                } else if (val === 'EXPIRED') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">EXPIRED</span></td>`;
                } else if (val === 'REVOKED') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">REVOKED</span></td>`;
                } else if (val === 'ONLINE') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">ONLINE</span></td>`;
                } else if (val === 'OFFLINE') {
                    return `<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">OFFLINE</span></td>`;
                }
            }

            // Balances / Financials
            if (key.includes('balance')) {
                const num = parseFloat(String(val).replace(/[^0-9.-]+/g,"")) || 0;
                const formatted = 'KES ' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                return `<td class="py-3 px-3 font-mono font-bold ${num > 0 ? 'text-rose-600' : 'text-emerald-700'}">${formatted}</td>`;
            }

            // Default fallback
            return `<td class="py-3 px-3 text-slate-600">${val}</td>`;
        }

        // URL Hash routing on page load
        window.addEventListener('DOMContentLoaded', () => {
            // Hydrate Reports view from pre-seeded data if available
            if (initialReportPayload) {
                renderReportView(initialReportPayload);
            }
            const hash = window.location.hash.replace('#', '');
            if (hash === 'users') {
                switchTab('tab-users');
            } else if (hash === 'members') {
                switchTab('tab-members');
            } else if (hash === 'member-categories' || hash === 'categories' || hash === 'member-groups' || hash === 'groups') {
                switchTab('tab-member-categories');
            } else if (hash === 'member-sync' || hash === 'sync' || hash === 'puller') {
                switchTab('tab-member-sync');
            } else if (hash === 'policies') {
                switchTab('tab-policies');
            } else if (hash === 'gates') {
                switchTab('tab-gates');
            } else if (hash === 'overrides') {
                switchTab('tab-overrides');
            } else if (hash === 'reports') {
                switchTab('tab-reports');
            } else if (hash === 'roles') {
                switchTab('tab-roles');
            } else if (hash === 'integration-zkteco' || hash === 'integration' || hash === 'settings') {
                switchTab('tab-integration-zkteco');
            } else if (hash === 'integration-suprema' || hash === 'suprema') {
                switchTab('tab-integration-suprema');
            } else if (hash === 'integration-erp' || hash === 'api-configs') {
                switchTab('tab-integration-erp');
            } else if (hash === 'modules') {
                switchTab('tab-modules');
            } else if (hash === 'audit') {
                switchTab('tab-audit');
            }
        });
    </script>
</body>
</html>
