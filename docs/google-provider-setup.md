# Private Google provider setup — Alpha.71.3

Owner confirmed Google project uniatlas-517022, OAuth web client, test user, branding, checkbox key, restricted reCAPTCHA Enterprise API key and observed CLI IPv4 egress. The project and site hostname are fixed, API secrets are never committed. No public auth or signup in this release. Billing remains off per owner direction; actual settings not independently inspected.

Upload the original Google OAuth JSON through Hostinger File Manager to the existing uniatlas_private directory (outside public_html), rename it google-oauth.json. Set permissions 0600. In the same private directory create account-provider-settings.json with exactly:

```json
{"site_key":"REPLACE_SITE_KEY_HERE","api_key":"REPLACE_API_KEY_HERE"}
````
Replace placeholders directly in private File Manager; set 0600. Do not upload or screenshot secrets in chat/GitHub. OAuth JSON should retain original structure. Do not paste a legacy reCAPTCHA secret into api_key. No service account, additional billable resources or redirects needed at this stage.

```sh
php "$HOME/domains/elahimiavagh.com/uniatlas_private/tools/ua-account-providers.php" --check
```

Four lines only; format/permissions checks offline. Success does not validate Google access or secrets. Next slice: official OAuth verifier/library and state/nonce flow, web session and account ownership controls, rate limits before CAPTCHA requests, live checkbox UI and assessment testing, email delivery and manual registration, updated privacy terms before pilot. Private assessment adapter uses TLS, IPv4, bounded response, hostname, token validity, 120-second freshness and initial 0.5 score gate, fail closed. Explicit checkbox render has no action names; Google docs: https://docs.cloud.google.com/recaptcha/docs/create-assessment-website . Test real web PHP egress and quota before public rollout. No Google API requests performed by preflight. Existing tools remain guest-accessible. Reassess threshold using real data; no public endpoint invokes this adapter yet.
