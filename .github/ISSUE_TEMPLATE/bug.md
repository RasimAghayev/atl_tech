name: Bug Report
description: Report a bug or unexpected behavior
title: "[BUG] "
labels: ["bug"]
body:
  - type: markdown
    attributes:
      value: |
        Thanks for reporting a bug! Please fill out the sections below.
  - type: input
    id: environment
    attributes:
      label: Environment
      description: Docker image tag, stack version, OS, etc.
      placeholder: e.g., Docker image ghcr.io/rasimaghayev/atl_tech:v1.2.3, PHP 8.5, Laravel 13
    validations:
      required: true
  - type: textarea
    id: steps
    attributes:
      label: Steps to Reproduce
      description: Clear steps to reproduce the issue
      placeholder: |
        1. Start the stack with `make up`
        2. Send a POST to /api/v1/call-events with ...
        3. Observe the error
    validations:
      required: true
  - type: textarea
    id: expected
    attributes:
      label: Expected Behavior
      description: What should happen?
    validations:
      required: true
  - type: textarea
    id: actual
    attributes:
      label: Actual Behavior
      description: What actually happens?
    validations:
      required: true
  - type: textarea
    id: evidence
    attributes:
      label: Evidence
      description: Logs, screenshots, error messages (redact secrets!)
      render: shell
  - type: dropdown
    id: severity
    attributes:
      label: Severity
      options:
        - P0 - Critical (production down, data loss, security)
        - P1 - High (major feature broken, no workaround)
        - P2 - Medium (minor feature broken, workaround exists)
        - P3 - Low (cosmetic, enhancement)
    validations:
      required: true