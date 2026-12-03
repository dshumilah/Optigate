# Njoro Technical Training Institute Portal

Responsive HTML/CSS/JavaScript interface based on the supplied institutional logo. This is a front-end starter, **not a replacement for your existing ASP.NET Core/ABP authentication logic**.

## Files
- `index.html` — interface and service links
- `styles.css` — navy, burgundy and white branding; responsive curved divider
- `script.js` — dynamic public configuration, animated login/reset switching, form feedback
- `portal-config.example.json` — public configuration schema
- `portal-config.json` — local example for testing
- `assets/njoro-logo.png` — uploaded institutional logo
- `AspNetCoreIntegration.md` — instructions and example public configuration controller

## Running locally
Serve the folder over HTTP (opening `index.html` using `file://` may prevent config loading):

```bash
python -m http.server 8000
```
Then visit `http://localhost:8000`.

## Configured navigation
The browser first tries **GET `/api/portal/public-config`**, then falls back to `portal-config.json`. The JSON's `links` object provides `admissions`, `admissionLetter`, `courses`, `studentPortal`, `support`, `signup`. The interface never guesses endpoints: a missing route is disabled with an explanation.

For safety, this starter permits only **same-origin URLs**. If the system intentionally uses other domains, implement a backend-controlled allowlist instead of accepting arbitrary URLs or relaxing the current client-side validation.

Example values to set in the *real* system config (replace these illustrative routes with your application's actual ones):

```json
"links": {
  "admissions": "/Admission/Apply",
  "admissionLetter": "/Admission/Letter",
  "courses": "/Courses",
  "studentPortal": "/Student",
  "support": "/HelpDesk",
  "signup": "/Account/Register"
}
```

These route names are **examples only**, not verified endpoints.

## Authentication
Login and reset controls are interactive, but submission is intentionally off until `auth.mode` is `form-post`, actual URLs are supplied, and an anti-forgery token is rendered into the hosting ASP.NET Core page.

ASP.NET Core form POST needs exact field names, anti-forgery tokens, identity cookies, and the correct response contract. Review `AspNetCoreIntegration.md`; adjust login input names and handler response parsing to match your actual controller before production use. Do not assume an HTTP 200 implies login succeeded. Configure a server-provided redirect and preserve ABP login flows.

Never return secrets, tokens, SMTP credentials, permissions or internal system settings in the public config endpoint. Only public branding and approved navigation.
