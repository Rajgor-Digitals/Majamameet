---
description: Always include Problem Statement, Solution Strategy, and Test Strategy after every task, target InfinityFree free hosting compatibility, and never commit/push without explicit user approval in MajamaMeet.
---

# MajamaMeet Project Rules

## Target Hosting: InfinityFree Free Plan
This website will be hosted on **InfinityFree's free hosting plan** (Apache + PHP + MySQL). Always suggest and implement solutions that work cleanly within InfinityFree's limits:
- **Use:** Procedural/standard PHP (`mysqli`, `curl` over HTTPS port `443`, `openssl`, `sessions`), MySQL/MariaDB, `.htaccess`, and zero-dependency frontend/PHP code (no Composer CLI required on server).
- **Avoid:** Node.js, Python, WebSockets, background workers/cron daemons, `exec()`/`shell_exec()`, PHP `mail()` or outbound SMTP (`25`/`465`/`587` — use Brevo HTTPS API on `443` instead), PostgreSQL/remote DBs, and oversized file uploads (keep uploads under 3–5 MB).

## Never Commit Without Explicit Approval
You **MUST NEVER** run `git commit` or `git push` unless the user explicitly asks or approves committing/pushing the changes.

## Always Include Problem Statement & Solution Strategy
After finishing any assigned task in this workspace, you **MUST** include a concise **Problem Statement & Solution Strategy** section near the end of your final response:
1. **Problem Statement:** Clearly state the core problem, bug, or gap that needed to be solved.
2. **Solution Strategy:** Explain the technical approach used to solve it and why that approach fits MajamaMeet.

## Always Provide Test Strategies After Every Update
Whenever you make any code, database, backend, or UI/CSS update in this workspace, you **MUST** include a concise **Test Strategy** section in your final response.

Each test strategy should cover:
1. **What to test:** Concrete test cases tailored to the files changed (happy path, invalid/edge cases, authorization/security checks if applicable, and responsive/mobile checks for UI changes).
2. **How to test:** Exact local URLs (`http://localhost/Majamameet/...`), inputs, or commands to run.
3. **Expected result:** Clear pass/fail criteria for each test case.
