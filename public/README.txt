OPTIGATE UI - HTML/CSS/JS

FILES:
 index.html             Responsive login and password reset page
 styles.css             Navy/blue/red brand styling
 script.js              Panel transitions, password toggle, preview feedback
 assets/optigate-logo.png  OptiGate brand mark

OPEN: Double click index.html to view locally. Internet access loads Inter font;
without it the system font fallback is used.

ASP.NET CORE / ABP INTEGRATION:
1. Transfer HTML markup to your existing Razor Login view and retain its
   real login form endpoint, CSRF token, model binding names, error handling,
   tenant selection and any 2FA/redirect logic.
2. Existing example POST action is /Account/Login and model field name is
   UserNameOrEmailAddress; these are NOT guaranteed for your deployment.
3. Transfer CSS and JS to wwwroot and update paths in the Razor layout.
4. Add data-mode="live" to <body> only after ensuring forms have correct
   action attributes, [ValidateAntiForgeryToken] requirements, reset endpoint,
   authorization and redirect behaviors.
5. If login uses AJAX and JSON responses instead of a full form post, adapt
   script.js to submit via fetch with anti-forgery and handle the JSON result.
6. Fingerprint login is not implemented in this visual template; use the
   application’s existing trusted biometric authentication integration.
7. Verify password-reset email transport and rate-limiting server-side.

SECURITY: Never deploy a static-only form as authentication. Front-end only.
