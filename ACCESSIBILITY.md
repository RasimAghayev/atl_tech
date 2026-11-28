# Accessibility Statement

## Commitment

The ATLTechCallCenterAPI project is committed to ensuring digital accessibility
for people with disabilities. We are continually improving the user experience
for everyone and applying the relevant accessibility standards.

## Conformance Status

**Target: WCAG 2.1 Level AA** for all web-facing interfaces.

This project is **partially conformant** with WCAG 2.1 AA. Partially conformant
means that some parts of the content do not fully conform to the accessibility
standard.

## Supported Environments

- **Browsers**: Latest 2 versions of Chrome, Firefox, Safari, Edge
- **Assistive Technology**: NVDA, JAWS, VoiceOver, TalkBack
- **Operating Systems**: Windows 10/11, macOS 12+, Ubuntu 20.04+, iOS 15+, Android 12+

## Known Limitations

The following are known accessibility barriers that exist today:

| Component | Limitation | Status |
|-----------|------------|--------|
| Swagger UI | Third-party component; limited keyboard navigation in some views | Accepted — upstream dependency |
| API Documentation | Auto-generated from annotations; may lack descriptive labels for some endpoints | In progress — improving OpenAPI descriptions |
| Error Responses | JSON error format may not include user-friendly messages for all codes | Planned — standardize error payloads |
| CLI Tools | Terminal-based; no screen reader optimization | Accepted — not a web interface |

## Reporting Barriers

If you encounter an accessibility barrier, please report it:

- **GitHub Issue**: Use the issue template with label `accessibility`
- **Email**: rasim.aghayev@example.com

Include:
- Description of the barrier
- Steps to reproduce
- Assistive technology used (if applicable)
- Expected vs actual behavior

We aim to respond within 5 business days.

## Accessibility Testing

Accessibility is verified through:
- Automated testing with axe-core in CI
- Manual testing with NVDA/VoiceOver
- Keyboard-only navigation testing
- Color contrast validation (4.5:1 minimum for text)

## Feedback

We welcome feedback on how to improve accessibility. Contact us via the
channels above.