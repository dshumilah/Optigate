# ASP.NET Core / ABP integration notes

## 1. Public route configuration

Create an **anonymous read-only** endpoint that publishes only branding and vetted navigation routes. Replace the values below with those from your existing system configuration and permission-safe public route registry. Do not expose your entire `AbpSettings` table or organization settings object.

```csharp
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;

[ApiController]
[Route("api/portal")]
public class PublicPortalConfigController : ControllerBase
{
    [AllowAnonymous]
    [HttpGet("public-config")]
    public IActionResult GetPublicConfig()
    {
        // Illustrative only: replace with approved values from YOUR system configuration.
        return Ok(new
        {
            institutionName = "Njoro Technical Training Institute",
            motto = "Technology and Innovations at Best",
            logoUrl = "/assets/njoro-logo.png",
            year = 2026,
            links = new
            {
                admissions = (string)null,
                admissionLetter = (string)null,
                courses = (string)null,
                studentPortal = (string)null,
                support = (string)null,
                signup = (string)null
            },
            auth = new
            {
                mode = "unconfigured",
                loginUrl = (string)null,
                resetUrl = (string)null,
                successRedirect = (string)null,
                antiforgeryFieldName = "__RequestVerificationToken"
            }
        });
    }
}
```

If implemented as an **ABP application service** rather than an ASP.NET Core MVC controller, use ABP's appropriate `[AbpAllowAnonymous]` attribute on the public-only method. Keep privileged methods protected. Be careful of authorization checks from the public login Razor view.

## 2. Razor placement and anti-forgery

Prefer moving the markup into the existing account login Razor view while preserving its existing controller action and login scripts. Include the actual anti-forgery token **inside each POST form**, e.g. in a Razor view:

```cshtml
<form id="login-form" method="post">
    @Html.AntiForgeryToken()
    <!-- existing fields from the HTML starter go here -->
</form>
```

Do the same for the password reset form if its endpoint requires anti-forgery tokens. The standalone HTML does not have a token and will reject real submissions until integrated. The JavaScript reads `__RequestVerificationToken` from the page. Set `auth.mode` to `form-post` and map `auth.loginUrl` and `auth.resetUrl` only after verifying their URLs, accepted fields, validation behavior and JSON response shapes.

**ABP warning:** Your existing `AccountController.Login(LoginViewModel, ...)` can have additional parameters and may expect field names, return URL values or special tenant handling. Preserve the existing ABP authentication/sign-in scripts instead of replacing them blindly. If its AJAX response contract differs, update `postForm` in `script.js`. For redirecting, trust only the validated same-origin target URL returned by your server.

## 3. Safety and verification

1. Use HTTPS and a same-origin cookie-based authenticated session.
2. Do not bypass signature validation, login authorization or CSRF protection.
3. Keep login secrets out of the public configuration response.
4. Verify direct navigation and browser back/forward behavior for each configured link.
5. Test login success/failure, reset request, disabled routes, keyboard access, mobile responsiveness, rate limiting and account enumeration protections.
6. Verify the reset flow sends a real email using your configured provider; the front-end text alone does not send email.
