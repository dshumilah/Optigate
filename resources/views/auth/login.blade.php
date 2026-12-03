<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>UltimateGate Control | Ultimate Control System</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <style>
    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 30px 16px;
      font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
      background-color: #06193b;
      position: relative;
      overflow-x: hidden;
      color: #0f172a;
    }

    /* Blurred Campus Architecture Background matching reference photo */
    .bg-blur {
      position: fixed;
      inset: -40px;
      background: url('{{ asset('images/mockup-reference.jpg') }}') center center / cover no-repeat;
      filter: blur(22px) brightness(0.82) saturate(1.1);
      transform: scale(1.08);
      z-index: 0;
      pointer-events: none;
    }

    .bg-overlay {
      position: fixed;
      inset: 0;
      background: radial-gradient(circle at 50% 40%, rgba(6, 25, 58, 0.42) 0%, rgba(2, 10, 26, 0.78) 100%);
      z-index: 1;
      pointer-events: none;
    }

    /* Floating Main Card Container */
    .main-wrapper {
      position: relative;
      z-index: 10;
      width: 100%;
      max-width: 1100px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .card-shell {
      width: 100%;
      min-height: 600px;
      border-radius: 32px;
      overflow: hidden;
      box-shadow: 0 32px 90px rgba(0, 14, 40, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.16);
      display: grid;
      grid-template-columns: 53.5% 46.5%;
      position: relative;
      background: #061d44;
    }

    /* LEFT PANEL */
    .left-panel {
      position: relative;
      background: radial-gradient(circle at 85% 20%, #0d3b7e 0%, #061f48 50%, #03132e 100%);
      color: #ffffff;
      padding: 44px 44px 38px 46px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      overflow: hidden;
      z-index: 2;
    }

    .left-panel::before {
      content: "";
      position: absolute;
      top: -160px;
      right: -130px;
      width: 380px;
      height: 380px;
      border-radius: 50%;
      border: 1px solid rgba(88, 154, 250, 0.18);
      pointer-events: none;
    }

    .left-panel::after {
      content: "";
      position: absolute;
      top: -90px;
      right: -60px;
      width: 260px;
      height: 260px;
      border-radius: 50%;
      border: 1px solid rgba(88, 154, 250, 0.12);
      pointer-events: none;
    }

    .brand-row {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .brand-logo-img {
      width: 62px;
      height: 62px;
      object-fit: contain;
      filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.25));
    }

    .brand-titles {
      display: flex;
      flex-direction: column;
    }

    .brand-name {
      font-size: 34px;
      font-weight: 800;
      letter-spacing: -0.8px;
      line-height: 1;
      color: #ffffff;
    }

    .brand-name .red-text {
      color: #e51d38;
    }

    .brand-sub {
      font-size: 10px;
      font-weight: 700;
      color: #9cb8dd;
      letter-spacing: 1.8px;
      margin-top: 6px;
      text-transform: uppercase;
    }

    .hero-block {
      margin-top: 26px;
    }

    .hero-title {
      font-size: 30px;
      font-weight: 800;
      line-height: 1.14;
      letter-spacing: -0.7px;
      color: #ffffff;
    }

    .hero-desc {
      font-size: 13px;
      line-height: 1.6;
      color: #b3c9e6;
      margin-top: 11px;
      max-width: 440px;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-top: 28px;
    }

    .feature-card {
      background: rgba(255, 255, 255, 0.065);
      border: 1px solid rgba(200, 225, 255, 0.16);
      border-radius: 15px;
      padding: 16px 13px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      text-decoration: none;
      color: #ffffff;
      transition: all 0.25s ease;
      cursor: pointer;
      user-select: none;
    }

    .feature-card:hover {
      background: rgba(255, 255, 255, 0.14);
      border-color: rgba(255, 255, 255, 0.38);
      transform: translateY(-3px);
    }

    .feature-icon {
      width: 26px;
      height: 26px;
      color: #ffffff;
      flex-shrink: 0;
    }

    .feature-icon svg {
      width: 100%;
      height: 100%;
    }

    .feature-card strong {
      font-size: 12.5px;
      font-weight: 700;
      line-height: 1.25;
      color: #ffffff;
    }

    .feature-card small {
      font-size: 10.5px;
      color: #9cb8dd;
      line-height: 1.35;
    }

    /* RIGHT PANEL */
    .right-panel {
      position: relative;
      background: #ffffff;
      padding: 48px 46px 42px 48px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      z-index: 3;
    }

    .s-curve-container {
      position: absolute;
      top: 0;
      bottom: 0;
      left: -90px;
      width: 95px;
      height: 100%;
      pointer-events: none;
      z-index: 5;
    }

    .s-curve-svg {
      width: 100%;
      height: 100%;
      display: block;
    }

    .form-box {
      width: 100%;
      max-width: 410px;
      margin: 0 auto;
      position: relative;
      z-index: 10;
    }

    .form-heading {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      margin-bottom: 28px;
    }

    .heading-red-bar {
      width: 4.5px;
      height: 32px;
      background: #e51d38;
      border-radius: 4px;
      flex-shrink: 0;
      margin-top: 4px;
    }

    .heading-text h2 {
      font-size: 28px;
      font-weight: 800;
      letter-spacing: -0.7px;
      color: #071936;
      line-height: 1.15;
    }

    .heading-text p {
      font-size: 13.5px;
      color: #64748b;
      margin-top: 5px;
    }

    .input-group {
      margin-bottom: 18px;
    }

    .input-field-wrap {
      display: flex;
      align-items: center;
      gap: 12px;
      height: 52px;
      padding: 0 16px;
      border: 1.5px solid #dce4ee;
      border-radius: 14px;
      background: #ffffff;
      transition: border-color 0.2s, box-shadow 0.2s;
    }

    .input-field-wrap:focus-within {
      border-color: #0b50be;
      box-shadow: 0 0 0 3.5px rgba(11, 80, 190, 0.12);
    }

    .input-icon {
      width: 20px;
      height: 20px;
      color: #627591;
      flex-shrink: 0;
    }

    .input-icon svg {
      width: 100%;
      height: 100%;
    }

    .input-field-wrap input {
      border: none;
      outline: none;
      background: transparent;
      width: 100%;
      font-size: 13.5px;
      color: #0f172a;
      font-family: inherit;
    }

    .input-field-wrap input::placeholder {
      color: #94a3b8;
    }

    .eye-btn {
      background: transparent;
      border: none;
      cursor: pointer;
      color: #64748b;
      padding: 4px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .eye-btn:hover {
      color: #0b50be;
    }

    .options-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin: 8px 0 24px;
      font-size: 13px;
    }

    .remember-label {
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
      color: #071936;
      cursor: pointer;
      user-select: none;
    }

    .remember-label input {
      accent-color: #071d47;
      width: 16px;
      height: 16px;
      cursor: pointer;
    }

    .forgot-link {
      color: #0d5bce;
      font-weight: 700;
      text-decoration: none;
      background: none;
      border: none;
      cursor: pointer;
      font-family: inherit;
      font-size: 13px;
    }

    .forgot-link:hover {
      text-decoration: underline;
      color: #083c8a;
    }

    .sign-in-btn {
      width: 100%;
      height: 52px;
      border-radius: 26px;
      border: none;
      background: #061d44;
      color: #ffffff;
      font-size: 15px;
      font-weight: 700;
      font-family: inherit;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      cursor: pointer;
      box-shadow: 0 12px 24px rgba(6, 29, 68, 0.24);
      transition: all 0.2s ease;
    }

    .sign-in-btn:hover {
      background: #082963;
      transform: translateY(-2px);
      box-shadow: 0 16px 28px rgba(6, 29, 68, 0.32);
    }

    .sign-in-btn .arrow-ico {
      font-size: 20px;
      font-weight: 400;
      transition: transform 0.2s;
    }

    .sign-in-btn:hover .arrow-ico {
      transform: translateX(4px);
    }

    .sso-btn {
      width: 100%;
      height: 44px;
      border-radius: 14px;
      border: 1px solid #dce4ee;
      background: #f8fbff;
      color: #092c68;
      font-size: 12.5px;
      font-weight: 700;
      font-family: inherit;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin-top: 12px;
      text-decoration: none;
      transition: all 0.2s ease;
    }

    .sso-btn:hover {
      background: #eef5ff;
      border-color: #0b50be;
    }

    .status-alert {
      font-size: 12.5px;
      min-height: 20px;
      margin-top: 14px;
      line-height: 1.5;
      text-align: center;
    }

    .status-alert.error {
      color: #dc2626;
      font-weight: 600;
    }

    .status-alert.success {
      color: #16a34a;
      font-weight: 600;
    }

    .demo-bar {
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px dashed #e2e8f0;
    }

    .demo-bar small {
      display: block;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .demo-chips {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }

    .demo-chip {
      font-size: 11px;
      padding: 5px 10px;
      border-radius: 12px;
      border: 1px solid #dce4ee;
      background: #f8fafc;
      color: #0f172a;
      cursor: pointer;
      font-weight: 600;
      font-family: inherit;
      transition: all 0.15s;
    }

    .demo-chip:hover {
      border-color: #0b50be;
      color: #0b50be;
      background: #eff6ff;
    }

    .panel-view {
      display: none;
    }

    .panel-view.is-active {
      display: block;
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateX(10px); }
      to { opacity: 1; transform: translateX(0); }
    }

    .back-btn {
      background: transparent;
      border: none;
      color: #061d44;
      font-weight: 700;
      font-size: 12.5px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      margin-top: 16px;
      font-family: inherit;
    }

    .back-btn:hover {
      text-decoration: underline;
    }

    .bottom-footer {
      position: relative;
      z-index: 10;
      margin-top: 24px;
      color: rgba(255, 255, 255, 0.88);
      font-size: 12px;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 12px;
      text-shadow: 0 1px 4px rgba(0, 0, 0, 0.5);
    }

    .bottom-footer a {
      color: #ffffff;
      text-decoration: none;
    }

    .bottom-footer a:hover {
      text-decoration: underline;
    }

    .bottom-footer .divider {
      opacity: 0.6;
    }

    @media (max-width: 960px) {
      .card-shell {
        grid-template-columns: 1fr;
        border-radius: 24px;
      }
      .s-curve-container {
        display: none;
      }
      .left-panel {
        padding: 34px 28px;
      }
      .right-panel {
        padding: 40px 28px;
      }
      .features-grid {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 540px) {
      .features-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .hero-title {
        font-size: 24px;
      }
      .brand-name {
        font-size: 28px;
      }
      .heading-text h2 {
        font-size: 24px;
      }
    }
  </style>
</head>
<body>

  <div class="bg-blur" aria-hidden="true"></div>
  <div class="bg-overlay" aria-hidden="true"></div>

  <div class="main-wrapper">
    
    <div class="card-shell" id="optigateShell">
      
      <!-- LEFT PANEL -->
      <section class="left-panel" aria-label="UltimateGate Control Platform Overview">
        <div>
          <div class="brand-row">
            <img class="brand-logo-img" src="{{ asset('assets/optigate-logo.png') }}" alt="UltimateGate Control logo" />
            <div class="brand-titles">
              <span class="brand-name">Ultimate<span class="red-text">Gate</span></span>
              <span class="brand-sub">Control</span>
            </div>
          </div>

          <div class="hero-block">
            <h1 class="hero-title">UltimateGate<br>Control System</h1>
            <p class="hero-desc">
              A secure platform for access control, biometric verification, attendance sync, and real-time monitoring.
            </p>
          </div>

          <div class="features-grid">
            <div class="feature-card" onclick="window.location.href='{{ url('/') }}'">
              <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="11" width="5" height="10" rx="1"/>
                  <path d="M8 14h12l-3-3m3 3l-3 3"/>
                  <circle cx="5.5" cy="6" r="2.5"/>
                  <line x1="5.5" y1="8.5" x2="5.5" y2="11"/>
                </svg>
              </div>
              <strong>Access Control</strong>
              <small>Manage gate permissions</small>
            </div>

            <div class="feature-card" onclick="triggerBiometricLogin()">
              <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 11c0 3.5-1 6.8-2.7 9.6M5.8 18.6A13.9 13.9 0 0 0 8 11a4 4 0 1 1 8 0c0 1-.1 2-.2 3M13.7 20.8A21.9 21.9 0 0 0 15.2 17M19 18.1c.6-2.2 1-4.6 1-7.1A8 8 0 0 0 4 9"/>
                </svg>
              </div>
              <strong>Biometric Login</strong>
              <small>Fast identity verification</small>
            </div>

            <div class="feature-card" onclick="window.location.href='{{ url('/') }}'">
              <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="5" y="4" width="14" height="17" rx="2"/>
                  <path d="M9 2h6v4H9z"/>
                  <line x1="9" y1="10" x2="15" y2="10"/>
                  <line x1="9" y1="14" x2="15" y2="14"/>
                  <line x1="9" y1="18" x2="12" y2="18"/>
                </svg>
              </div>
              <strong>Visitor Logs</strong>
              <small>Track entries and exits</small>
            </div>

            <div class="feature-card">
              <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="9" cy="7" r="3"/>
                  <path d="M3 19v-2a5 5 0 0 1 10 0v2"/>
                  <circle cx="16" cy="9" r="2.5"/>
                  <path d="M14.5 19v-1.5a3.5 3.5 0 0 1 6.5-1.5"/>
                </svg>
              </div>
              <strong>Attendance Sync</strong>
              <small>Integrate with ERP records</small>
            </div>

            <div class="feature-card">
              <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 3l8 3.5v5.5c0 5-3.5 9.5-8 11-4.5-1.5-8-6-8-11V6.5L12 3z"/>
                  <path d="M9 12l2 2 4-4"/>
                </svg>
              </div>
              <strong>Alerts &amp; Security</strong>
              <small>Real-time monitoring</small>
            </div>

            <div class="feature-card">
              <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="3"/>
                  <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                </svg>
              </div>
              <strong>Admin Control</strong>
              <small>Roles, settings and reports</small>
            </div>
          </div>
        </div>
      </section>

      <!-- RIGHT PANEL -->
      <section class="right-panel" aria-label="Sign In Section">
        
        <div class="s-curve-container" aria-hidden="true">
          <svg class="s-curve-svg" viewBox="0 0 120 620" preserveAspectRatio="none">
            <defs>
              <linearGradient id="redWaveGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fb2841" />
                <stop offset="50%" stop-color="#e01832" />
                <stop offset="100%" stop-color="#8c0a1b" />
              </linearGradient>
            </defs>
            <path d="M 50,0 C 78,35 110,95 95,175 C 85,225 68,260 52,295 C 40,250 55,180 70,120 C 76,80 65,30 40,0 Z" fill="url(#redWaveGrad)" />
            <path d="M 50,0 C 76,45 92,100 84,170 C 70,245 35,310 32,410 C 28,495 55,560 85,620 L 120,620 L 120,0 Z" fill="#ffffff" />
          </svg>
        </div>

        <div class="form-box">
          
          <div class="panel-view is-active" id="loginView">
            <div class="form-heading">
              <span class="heading-red-bar"></span>
              <div class="heading-text">
                <h2>Welcome Back</h2>
                <p>Sign in to your UltimateGate Control account</p>
              </div>
            </div>

            <form id="loginForm" method="POST" action="{{ route('login') }}">
              @csrf

              <div class="input-group">
                <div class="input-field-wrap">
                  <div class="input-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="8" r="4"/>
                      <path d="M4 20v-1a7 7 0 0 1 14 0v1"/>
                    </svg>
                  </div>
                  <input type="text" id="usernameInput" name="login" value="{{ old('login') ?? old('userNameOrEmailAddress') }}" placeholder="Enter your username or email" required autocomplete="username">
                </div>
              </div>

              <div class="input-group">
                <div class="input-field-wrap">
                  <div class="input-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="5" y="11" width="14" height="10" rx="2"/>
                      <path d="M8 11V7a4 4 0 1 1 8 0v4"/>
                    </svg>
                  </div>
                  <input type="password" id="passwordInput" name="password" placeholder="Enter your password" required autocomplete="current-password">
                  <button type="button" class="eye-btn" onclick="togglePasswordVisibility()" aria-label="Toggle password visibility">
                    <svg id="eyeSvg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                  </button>
                </div>
              </div>

              <div class="options-row">
                <label class="remember-label">
                  <input type="checkbox" name="remember" value="true" {{ old('remember') ? 'checked' : '' }}>
                  <span>Remember me</span>
                </label>
                <button type="button" class="forgot-link" onclick="switchView('reset')">Forgot password?</button>
              </div>

              <button type="submit" class="sign-in-btn" id="loginBtn">
                <span>Sign In</span>
                <span class="arrow-ico">&rarr;</span>
              </button>

              <a href="{{ route('login.sso') }}" class="sso-btn">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                <span>Sign in with college ERP (SSO)</span>
              </a>

              <div id="statusMsg" class="status-alert @if($errors->any()) error @elseif(session('success')) success @endif">
                @if($errors->has('login'))
                  {{ $errors->first('login') }}
                @elseif(session('success'))
                  {{ session('success') }}
                @elseif(session('info'))
                  {{ session('info') }}
                @endif
              </div>

            </form>
          </div>

          <div class="panel-view" id="resetView">
            <div class="form-heading">
              <span class="heading-red-bar"></span>
              <div class="heading-text">
                <h2>Reset Password</h2>
                <p>Enter your email to receive recovery instructions</p>
              </div>
            </div>

            <form method="POST" action="{{ route('password.forgot') }}">
              @csrf
              <div class="input-group">
                <div class="input-field-wrap">
                  <div class="input-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="2" y="4" width="20" height="16" rx="2"/>
                      <path d="m3 6 9 7 9-7"/>
                    </svg>
                  </div>
                  <input type="email" name="EmailAddress" value="{{ old('EmailAddress') }}" placeholder="Enter your email address" required autocomplete="email">
                </div>
              </div>

              <button type="submit" class="sign-in-btn">
                <span>Send Reset Link</span>
                <span class="arrow-ico">&rarr;</span>
              </button>

              <div class="status-alert @if(session('reset_error')) error @elseif(session('reset_status')) success @endif">
                {{ session('reset_status') ?? session('reset_error') }}
              </div>

              <button type="button" class="back-btn" onclick="switchView('login')">
                &larr; Back to Sign In
              </button>
            </form>
          </div>

        </div>

      </section>

    </div>

    <footer class="bottom-footer">
      <span>&copy; 2026 UltimateGate Control</span>
      <span class="divider">|</span>
      <a href="{{ url('/') }}">Privacy Policy</a>
      <span class="divider">|</span>
      <a href="{{ url('/') }}">Terms and Conditions</a>
    </footer>

  </div>

  <script>
    function togglePasswordVisibility() {
      const pass = document.getElementById('passwordInput');
      const show = pass.type === 'password';
      pass.type = show ? 'text' : 'password';
      
      const svg = document.getElementById('eyeSvg');
      if (show) {
        svg.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
      } else {
        svg.innerHTML = '<path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>';
      }
    }

    function switchView(mode) {
      document.getElementById('loginView').classList.toggle('is-active', mode === 'login');
      document.getElementById('resetView').classList.toggle('is-active', mode === 'reset');
    }

    function triggerBiometricLogin() {
      const alert = document.getElementById('statusMsg');
      alert.className = 'status-alert';
      alert.textContent = 'Scanning fingerprint sensor #01...';
      
      fetch('{{ route('login.biometric') }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ role: 'gate_officer' })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.redirect) {
          alert.className = 'status-alert success';
          alert.textContent = 'Biometric verification successful! Redirecting...';
          setTimeout(() => window.location.href = data.redirect, 400);
        } else {
          alert.className = 'status-alert error';
          alert.textContent = data.message || 'Biometric authentication failed.';
        }
      })
      .catch(() => {
        alert.className = 'status-alert error';
        alert.textContent = 'Biometric reader device connection timed out.';
      });
    }

    @if(session('active_panel') === 'reset' || session('reset_status') || session('reset_error'))
      switchView('reset');
    @endif
  </script>
</body>
</html>
