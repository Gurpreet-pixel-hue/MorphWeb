# Architecture & Engineering Decisions — MorphWeb

## Key Architectural Choices

### 1. Grounded "Verified Fact Ledger" Before Website Generation
Instead of prompting an LLM to jump straight from raw user inputs to HTML/copy, MorphWeb separates ingestion into a persisted **Verified Fact Ledger** (`business_facts`, `fact_conflicts`, `verification_questions`, `disambiguation_candidates`).
- **Why**: Direct prompt-to-HTML pipelines routinely hallucinate phone numbers, street addresses, opening hours, and customer testimonials when inputs are incomplete. Storing atomic facts with source provenance (`source_id`, `source_label`, `source_url`) guarantees that `WebsiteGeneratorService` only sees verified truths and user-omitted keys, and records `cited_fact_ids` per section.

### 2. Hybrid Frontend: Inertia.js (React + TypeScript) Studio + Blade Public Sites
- **Studio (`Home`, `Create`, `Verify`, `Studio`)**: Built with Inertia.js + React + TypeScript so complex interactive flows (multi-file role staging, conflict resolution cards, split-pane responsive preview, section reorder, revision diffs) stay crisp without building and duplicating a separate REST/auth SPA layer.
- **Public Published Sites (`/sites/{slug}`)**: Rendered via lightweight, zero-build-dependency Laravel Blade (`resources/views/sites/show.blade.php`) with inline theme CSS variables and `LocalBusiness` JSON-LD. Visitors get fast SSR HTML, clean SEO metadata, and zero client bundle overhead.

### 3. Gemini Interactions API (`v1beta/interactions`) with Model Cascade & Search Fallback
- Uses Google's `v1beta/interactions` REST endpoint with structured JSON schemas (`response_format`), inline base64 PDFs (`document`) and photos (`image`), and `google_search` tool support.
- Real-world testing on a free-tier API key showed intermittent HTTP 503 capacity spikes and free-tier quota limits on the `google_search` tool. Rather than failing, `GeminiClient` cascades across configured models (`gemini-3.1-flash-lite` -> `gemini-4-hydrogen` -> `gemini-3.5-flash-lite`), and `BusinessResearchService` transparently falls back to public DuckDuckGo HTML + OpenStreetMap Nominatim search results fed into structured Gemini extraction.

### 4. Handling All Three Edge Cases Explicitly
- **Same-name ambiguity**: `BusinessResearchService::discoverCandidates()` pauses pipeline progression whenever >1 distinct candidate or <0.85 confidence match is returned, letting the owner choose a listing or opt out to uploaded-files-only.
- **Disagreeing sources**: `FactLedgerService::normalizeForComparison()` ignores superficial formatting differences (e.g., `+91 98200-11223` vs `098200 11223`) while flagging genuine discrepancies into `fact_conflicts` for side-by-side resolution (pick one, keep primary + secondary, or enter custom).
- **Blocked social sites**: `LinkScraperService` detects 401/403/429/999 status codes, login-wall redirects (`/accounts/login`, `/authwall`), Cloudflare gates, and empty JS shells, surfaces the exact reason, preserves the profile URL, and accepts owner-pasted bio text or a profile screenshot.

### 5. Native Platform Accessibility & Intentional Visual System
- Modals use native `<dialog>` (`showModal()`, `overscroll-behavior: contain`, reset `returnValue` on close, `closedby` progressive enhancement) instead of div overlays.
- Forms validate post-interaction (`:user-invalid` + ARIA sync) with hints positioned above fields.
- Styled strictly with a 60-30-10 Creative & Lifestyle palette (Blush `#FAF3F0`, Editorial Indigo `#1C2340`, Coral `#E45A45`), intentionally excluding generic AI-template tropes (purple gradients, glowing pill badges, glassmorphism cards, and placeholder copy).

---

## What We Cut (Deliberate Scope Boundaries)

- **Multi-tenant user authentication / billing**: Omitted login walls so reviewers and local demos can immediately test creating, verifying, editing, and publishing sites. Adding Laravel Breeze/Fortify and scoping `projects.user_id` is straightforward.
- **Queued background workers**: Ingestion runs synchronously in `ProjectController@store` (with fast HTTP timeouts) so local setup works without running a separate `php artisan queue:work` daemon.
- **Custom domain DNS mapping**: Sites publish to `/sites/{slug}` locally; wildcard subdomain or custom-domain CNAME routing requires production reverse-proxy configuration.
- **Visual drag-and-drop block builder**: Replaced freeform canvas positioning with structured, accessible up/down reordering and visibility toggles so published pages stay mobile-responsive across all themes.

---

## What's Next

1. **Async Job Pipeline + Live Progress Streaming**: Dispatch source scraping, PDF OCR, and web research onto Laravel Horizon/queues with SSE or Reverb progress updates in the UI.
2. **Owner Authentication & Workspace Roles**: Add user accounts, team invites, and audit logs for multi-business agencies.
3. **Playwright Headless Rendering Fallback**: Optional headless browser worker for dynamic public business directories that render client-side while continuing to respect platform login gates.
4. **Custom Domains & Analytics**: Per-site visitor analytics, WhatsApp deep-link click tracking, and automated SSL domain binding.
