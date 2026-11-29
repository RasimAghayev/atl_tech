# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.x.x   | ✅ Yes             |
| < 1.0   | ❌ No              |

Only the latest stable release receives security updates.

## Reporting a Vulnerability

**Do not open a public issue for security vulnerabilities.**

Report vulnerabilities privately via:

1. **GitHub Security Advisories** (preferred): Use the "Report a vulnerability" tab on this repository
2. **Email**: rasim.aghayev@example.com

Include in your report:
- Description of the vulnerability
- Steps to reproduce
- Potential impact
- Suggested fix (if any)
- Your contact information

## Response Timeline

| Severity | Response Time | Resolution Target |
| -------- | ------------- | ----------------- |
| P0 (Critical) | Immediate | 24 hours |
| P1 (High) | 24 hours | 72 hours |
| P2 (Medium) | 72 hours | 1 week |
| P3 (Low) | 1 week | Next release |

## Scope

This policy covers:
- Application code (PHP, JavaScript, configs)
- CI/CD pipelines (GitHub Actions)
- Docker images (base images, dependencies)
- Dependencies (Composer, npm)
- Secrets management
- Infrastructure as code

## After a Report

1. **Acknowledge** — within response timeline above
2. **Triage** — assess severity, impact, exploitability
3. **Fix** — develop and test patch in private
4. **Coordinated Disclosure** — publish advisory, release patch
5. **Rotate** — any exposed secrets/credentials

## Security Practices

- **Private vulnerability reporting enabled** (GitHub Security Advisories)
- **Secret scanning + Push protection** enabled
- **Code scanning (CodeQL)** enabled
- **Dependency graph + Dependency review** enabled
- **Branch protection** on `main`, `test`, `preview`
- **No secrets in code, history, images, or CI**
- **Docker**: no secrets in `ARG`/`ENV`/`COPY`; use BuildKit `--mount=type=secret`
- **CI**: environment-scoped secrets, OIDC over long-lived credentials, least-privilege `permissions:`
- **Kubernetes**: `Secret` templates only; real values via External Secrets / Sealed Secrets / SOPS

## Contact

Security contact: rasim.aghayev@example.com
PGP key: available on request