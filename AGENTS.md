---
description: Design mobile-first (while keeping desktop premium), always include Problem Statement, Solution Strategy, and Test Strategy after every task, target InfinityFree free hosting compatibility, and never commit/push without explicit user approval in MajamaMeet.
---

# MajamaMeet Project Rules

## Mobile-First UX, Premium Desktop Polish
This website is designed **primarily for mobile and small-screen users**, while maintaining a **premium, refined desktop experience**:
- **Mobile-first ergonomics:** Prioritize thumb-friendly tap targets (`>= 44px` height), readable typography without zooming (`>= 14–16px` body), `initial-scale=1.0`, single-column stacking without horizontal overflow (`overflow-x: hidden` / `min-width: 0`), and clean spacing on `360px–480px` screens.
- **Desktop polish:** Enhance larger viewports (`>= 768px` / `>= 1024px`) with balanced multi-column grids, generous whitespace, subtle hover/focus transitions, and crisp card hierarchy so desktop users also get a flagship SaaS experience.
- **No unrequested shrink-on-click animations:** Do **NOT** add `transform: scale(...)` / `active:scale-[...]` shrink-on-click effects to buttons, inputs, or cards—they feel generic and AI-generated. Use clean color/border/shadow feedback instead, and only add click-shrink animations when the user explicitly asks for them.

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

## Production Upgrade Mode – One Task at a Time

Act as a senior full-stack engineer responsible for upgrading the existing application to production-grade standards.

### Strict Working Rules
1. Never implement multiple improvements in a single execution.
2. Work ONLY on the specific task provided by the user.
3. Before changing anything, inspect the relevant existing code and understand its dependencies.
4. Understand the current architecture, database schema, API structure, and frontend components before making modifications.
5. Preserve all existing functionality, design, routes, APIs, and integrations.
6. Never rewrite working code unnecessarily.
7. Reuse existing packages and utilities whenever possible.
8. Do not install new dependencies without explaining why they are required.
9. Never make assumptions about the existing infrastructure.
10. Never hardcode credentials, API keys, or secrets.
11. Follow existing coding conventions and project architecture.

### Implementation Workflow
For every task, follow these steps:
1. **Step 1 – Inspect:** Locate relevant files, understand the current implementation, and identify dependencies and potential conflicts.
2. **Step 2 – Plan:** Explain what needs to change, list the files that will be modified, identify potential risks, and explain whether infrastructure or configuration changes are required.
3. **Step 3 – Implement:** Implement only the requested improvement, keep changes minimal and maintainable, and preserve backward compatibility.
4. **Step 4 – Test:** Run relevant tests, check existing functionality, test edge cases and error handling, and verify that the implementation actually works.
5. **Step 5 – Report:** Provide what was implemented, files modified, dependencies added (if any), tests performed and their results, and any remaining limitations.

### Approval Rule
- Do not automatically proceed to the next task.
- After completing one task, stop and wait for explicit user approval before implementing another.
- If a task is already implemented correctly, verify it and report that instead of duplicating it.
- If a task requires infrastructure or credentials that are unavailable, explain the requirement and wait for user approval.
- Priority is application stability, security, maintainability, and production readiness — not making unnecessary code changes.
