---
description: Always include practical test strategies after every update and never commit/push without explicit user approval in MajamaMeet.
---

# MajamaMeet Project Rules

## Never Commit Without Explicit Approval
You **MUST NEVER** run `git commit` or `git push` unless the user explicitly asks or approves committing/pushing the changes.

## Always Provide Test Strategies After Every Update
Whenever you make any code, database, backend, or UI/CSS update in this workspace, you **MUST** include a concise **Test Strategy** section in your final response.

Each test strategy should cover:
1. **What to test:** Concrete test cases tailored to the files changed (happy path, invalid/edge cases, authorization/security checks if applicable, and responsive/mobile checks for UI changes).
2. **How to test:** Exact local URLs (`http://localhost/Majamameet/...`), inputs, or commands to run.
3. **Expected result:** Clear pass/fail criteria for each test case.
