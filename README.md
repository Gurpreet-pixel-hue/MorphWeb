# MorphWeb — AI Builds My Website

MorphWeb is a Laravel + MySQL + Inertia.js (React + TypeScript) + Gemini web application that turns any mix of business materials—name and city, Google Business links, social media URLs, PDFs, price lists, and photos—into a fact-checked, editable, and publishable business website.

Built around one strict rule: **Never invent facts. If unsure, ask the owner.**

**▶ Demo video (building sites for 2 real businesses):** https://youtu.be/-QPO_FB0zC8

---

## Core Capabilities

- **Multi-Source Intake**: Accepts any combination of business name, city, Google Business listing URL, existing website URL, social media profiles, owner notes, and uploaded files (`PDF`, `CSV`, `TXT`, `JPG`, `PNG`, `WebP`).
- **Multimodal & Web Extraction**:
  - Reads uploaded PDFs, price-list images, menus, and shop photos via Gemini Interactions API (`v1beta/interactions`).
  - Safely fetches public web pages (OpenGraph, JSON-LD `LocalBusiness` schema, `tel:` / `mailto:` links, visible text) with SSRF protection.
  - Searches the web via Gemini Google Search grounding with an automatic public web-search fallback (DuckDuckGo + OpenStreetMap Nominatim) when free-tier grounding quotas are limited.
- **Fact Verification Desk (Edge-Case Handling)**:
  1. **Same-Name Disambiguation**: Detects multiple businesses sharing the same name/city and asks the owner to confirm the right listing (or rely solely on uploaded files).
  2. **Disagreeing Sources**: Normalizes phone numbers, emails, addresses, and hours across sources, then pauses to display genuine conflicts side-by-side so the owner chooses the truth (or keeps primary + secondary).
  3. **Blocked Social Scraping**: Detects login gates, HTTP 401/403/429/999 blocks, and JS-only social shells (Instagram, Facebook, LinkedIn), preserves the verified profile URL, and lets the owner paste bio text, upload a screenshot, or keep link-only.
  4. **Missing Facts**: Surfaces explicit questions for missing essentials (phone, address, hours, services) with a one-click **Omit from Website** option.
- **Website Studio & Live Publishing**:
  - Split-pane live responsive preview (`Desktop` / `Mobile`).
  - Inline section editor, AI single-section regeneration grounded strictly in the Verified Fact Ledger, section reordering & visibility toggles, and full revision history with one-click rollback.
  - Three curated editorial themes (`Atelier Blush`, `Botanical Linen`, `Monograph Ink`).
  - One-click publishing to a fast, SEO-ready server-rendered URL (`/sites/{slug}`) with `LocalBusiness` JSON-LD and a working visitor inquiry inbox stored in MySQL.

---

## Tech Stack

- **Backend**: Laravel 13 (PHP 8.6), MySQL 9.x
- **Frontend**: Inertia.js + React 19 + TypeScript + Tailwind CSS v4 (Studio), Server-rendered Blade (Public published sites)
- **AI**: Google Gemini Interactions API (`v1beta/interactions`, configurable `GEMINI_MODEL`, default `gemini-3.1-flash-lite` with `gemini-4-hydrogen` / `gemini-3.5-flash-lite` cascade)

---

## Local Setup

### 1. Prerequisites
- PHP >= 8.3 & Composer
- MySQL >= 8.0
- Node.js >= 20 & npm
- A free Gemini API key from [Google AI Studio](https://aistudio.google.com/apikey)

### 2. Installation

```bash
git clone https://github.com/Gurpreet-pixel-hue/MorphWeb.git
cd MorphWeb

composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

### 3. Configure `.env`

Create a MySQL database (e.g. `morphweb`) and update `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=morphweb
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-3.1-flash-lite
```

### 4. Migrate & Run

```bash
php artisan migrate
npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000` (for hot-reloading during development, run `npm run dev` alongside `php artisan serve`).

---

## Running Automated Tests

```bash
php artisan test
```

The test suite covers:
- SSRF URL validation, HTML/JSON-LD scraping, and Instagram/social scrape-block detection (`LinkScraperServiceTest`)
- Phone normalization, cross-source conflict detection, and missing-fact question generation (`FactLedgerServiceTest`)
- End-to-end workflow from intake + file upload through disambiguation, conflict resolution, blocked-social fallback, generation, manual edit, AI section regeneration, revision rollback, publishing, and public inquiry persistence (`MorphWebWorkflowTest`)

---

## 5-Minute Demo Recording Guide (2 Real Businesses)

1. **Business 1 (Multi-source + Disambiguation + Blocked Social)**: Enter a real local cafe/bakery name + city, add its Instagram link, upload a real menu PDF/photo, and demonstrate disambiguation selection, blocked Instagram bio paste/keep-link-only, conflict resolution (if any), and publishing to `/sites/...`.
2. **Business 2 (Price-list + Section Regeneration + Rollback + Inquiry)**: Upload a local salon/studio rate card or Google Maps link, omit an unknown detail instead of inventing it, customize theme, regenerate the Hero section with a custom instruction, inspect cited fact provenance, publish, and submit a live visitor inquiry.
