name: Documentation Task
description: Report missing, incorrect, or outdated documentation
title: "[DOCS] "
labels: ["documentation"]
body:
  - type: markdown
    attributes:
      value: |
        Help us improve the docs! Describe what's missing or wrong.
  - type: input
    id: location
    attributes:
      label: File / Location
      description: Which file(s) or section(s) need changes?
      placeholder: e.g., README.md, docs/ARCHITECTURE.md, Swagger annotations
    validations:
      required: true
  - type: textarea
    id: issue
    attributes:
      label: Issue Description
      description: What is missing, incorrect, or unclear?
    validations:
      required: true
  - type: textarea
    id: suggestion
    attributes:
      label: Suggested Improvement
      description: How should it be fixed? Provide example text if possible.
  - type: dropdown
    id: priority
    attributes:
      label: Priority
      options:
        - Critical (blocks users, security-related)
        - High (major gap, confusing)
        - Medium (minor gap, improvement)
        - Low (polish, nice to have)
    validations:
      required: true