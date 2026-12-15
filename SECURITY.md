# Security policy

## Scope

This policy covers UniAtlas source code and its own authorized services. UniAtlas is an early-stage project; no version is represented as security-certified, and no fixed support lifetime or response SLA is promised.

## Reporting a vulnerability

Use GitHub's private vulnerability reporting option on the repository's Security tab if it is enabled. If it is not available, contact the [maintainer](https://github.com/yahyaelahimiavagh-arch) through a private contact channel listed on the maintainer's public website or profile. If you cannot find a private channel, request one without disclosing vulnerability details in a public issue.

Include the affected component and version, impact, minimal reproducible details and suggested mitigation if known. Redact tokens, credentials, personal records and other sensitive data. Do not post exploit details in public issues before coordinated disclosure.

## Research boundaries

Test only systems you own or have explicit authorization to test. Prefer local installations and synthetic data. Avoid accessing real student records, live credentials, destructive operations, service disruption or third-party systems. Stop if you encounter personal data or secrets.

The maintainer will assess reports and coordinate fixes and disclosure as capacity permits. This policy is not a bug bounty, legal safe-harbor promise, or authorization to test production systems.

## Development safeguards

Keep secrets outside version control and the web root. Use least-privilege access and isolated test fixtures. Do not expose configuration, database backups or deployment logs. Review the deployment guidance and release checks in [README.md](README.md). Security checks reduce risk but do not certify the software.
