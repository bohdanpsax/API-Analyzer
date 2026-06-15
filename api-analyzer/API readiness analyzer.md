# AI-powered API Readiness Analyzer — Camping.care

## Project Description

Build an AI-powered API Readiness Analyzer specifically for the camping.care API. Upload existing Postman collection, run it through the 8-pillar scoring system, and get a detailed report showing exactly what needs to be improved to make the API agent-ready — missing examples, inconsistent endpoint naming, unclear error responses, and more.

That report becomes the roadmap. The tool automatically rewrites the documentation — filling in missing fields, generating realistic AI examples, standardizing structure, and clarifying edge cases. The fixed collection is then exported back as a Postman JSON you can import directly.

The end result: AI agents like Claude can take that corrected collection and independently build fully functional booking engines on top of the camping.care API — no human guidance required.

> **The goal:** turn an incomplete, human-readable Postman collection into a machine-understandable, agent-ready API — automatically, in one pass, with a measurable score to prove it.

---

## Tech Stack

| Technology | Role |
|---|---|
| Laravel | Backend, controllers, services, routes |
| Vue.js | Frontend pages, no separate API needed |
| CSS | Component styles, no third-party UI libraries |
| Claude API (Sonnet 4) | 8-pillar analysis and doc rewriting |
| SQLite | Database, file in project, zero setup |
| Postman JSON | Input — export your collection, upload and analyze |

---

## Full Flow

```
Upload Postman JSON
       ↓
Claude analyzes collection
       ↓
8-pillar score report
       ↓
AI rewrites & fills missing docs
       ↓
Export fixed Postman JSON
       ↓
Agent builds booking engine autonomously
```

---

## 8 Scoring Pillars

1. **Naming consistency** — are endpoints and fields named consistently?
2. **Examples** — does every endpoint have a request/response example?
3. **Error responses** — are all error codes documented with examples?
4. **Auth flow** — is authentication clearly explained end-to-end?
5. **Pagination** — is pagination documented with examples?
6. **Webhooks** — are webhooks described and documented?
7. **Versioning** — is API versioning clear and consistent?
8. **Agent-readiness** — can an AI agent use this API without human help?

---

## Work Plan

### Step 1 — Setup & configuration
- Create Laravel project via Composer
- Install Vue.js
- Configure `.env` — SQLite + Anthropic API key
- Base layout with navigation (CSS)

### Step 2 — Database
- Migration: `reports` table — id, filename, raw_docs, scores, rewritten_docs, status
- Eloquent model `Report` with fillable fields
- `php artisan migrate` — verify everything works

### Step 3 — Backend services & controllers
- `DocsFetcherService` — reads and parses uploaded Postman JSON
- `AnthropicService` — Claude API wrapper with 8-pillar scoring prompt
- `AnalyzerController` — upload → parse → Claude → save scores to SQLite
- `RewriterController` — scores → Claude → save rewritten docs to SQLite
- `ReportController` — pass data to Vue

### Step 4 — Vue pages
- `pages/Analyzer.vue` — upload Postman JSON + start analysis button
- `pages/Report.vue` — 8 pillar scores with progress bars and issue breakdown
- `pages/Rewriter.vue` — original vs rewritten docs side-by-side diff view
- Polling every 2s while Claude is processing

### Step 5 — Export to Postman JSON 
- `ExportController` — takes rewritten docs, rebuilds Postman Collection v2.1 format
- Fills in missing examples, descriptions and error responses with AI-generated data
- `GET /export/{id}` — returns downloadable `.json` file
- "Download Postman Collection" button in `Rewriter.vue`

### Step 6 — Agent-ready verification
- Feed exported Postman JSON back to Claude — ask it to build a booking flow
- Verify Claude can auth, check availability and create a booking with no human help
- Show "Agent Score" badge on `Report.vue` — confirms collection is agent-ready

### Step 7 — CSS polish & final check
- Styles for score cards, progress bars, diff viewer, export button
- Full flow test: upload → score → rewrite → export → import in Postman
- README with setup instructions

---
