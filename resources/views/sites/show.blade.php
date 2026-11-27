@php
    $themes = [
        'atelier-blush' => [
            'bg' => '#FAF3F0',
            'surface' => '#FFFDFB',
            'surface_alt' => '#F3E7E1',
            'contrast_bg' => '#1C2340',
            'contrast_ink' => '#FAF3F0',
            'contrast_muted' => '#B8BFD8',
            'ink' => '#1C2340',
            'muted' => '#464E70',
            'accent' => '#E45A45',
            'accent_hover' => '#C94532',
            'rule' => 'rgba(28, 35, 64, 0.14)',
        ],
        'botanical-linen' => [
            'bg' => '#F4F2EC',
            'surface' => '#FCFBF8',
            'surface_alt' => '#EAE6DB',
            'contrast_bg' => '#1E2D24',
            'contrast_ink' => '#F4F2EC',
            'contrast_muted' => '#B8C7BD',
            'ink' => '#1E2D24',
            'muted' => '#4E5D53',
            'accent' => '#C2593F',
            'accent_hover' => '#A5462E',
            'rule' => 'rgba(30, 45, 36, 0.14)',
        ],
        'monograph-ink' => [
            'bg' => '#141724',
            'surface' => '#1D2133',
            'surface_alt' => '#252A40',
            'contrast_bg' => '#F7F3EE',
            'contrast_ink' => '#141724',
            'contrast_muted' => '#4E556B',
            'ink' => '#F7F3EE',
            'muted' => '#B6BCD1',
            'accent' => '#F06A52',
            'accent_hover' => '#D8543C',
            'rule' => 'rgba(247, 243, 238, 0.16)',
        ],
    ];
    $p = $themes[$project->theme] ?? $themes['atelier-blush'];
    $businessName = $project->brand_meta['business_name'] ?? $project->displayTitle();
    $tagline = $project->brand_meta['tagline'] ?? '';
    $seoTitle = $project->brand_meta['seo_title'] ?? $businessName;
    $seoDesc = $project->brand_meta['seo_description'] ?? ($factsByKey['description']->display_value ?? $businessName);
    $logoUrl = $project->brand_meta['logo_url'] ?? null;
    $socialLinks = $project->brand_meta['social_links'] ?? [];

    $words = preg_split('/\s+/', trim($businessName)) ?: ['B'];
    $initials = strtoupper(mb_substr($words[0], 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));

    $verifiedPhone = $factsByKey['phone']->display_value ?? '';
    $verifiedEmail = $factsByKey['email']->display_value ?? '';
    $verifiedAddress = $factsByKey['address']->display_value ?? ($project->city ?? '');
    $verifiedHours = $factsByKey['hours']->display_value ?? '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:type" content="website">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <style>
        :root {
            --bg: {{ $p['bg'] }};
            --surface: {{ $p['surface'] }};
            --surface-alt: {{ $p['surface_alt'] }};
            --contrast-bg: {{ $p['contrast_bg'] }};
            --contrast-ink: {{ $p['contrast_ink'] }};
            --contrast-muted: {{ $p['contrast_muted'] }};
            --ink: {{ $p['ink'] }};
            --muted: {{ $p['muted'] }};
            --accent: {{ $p['accent'] }};
            --accent-hover: {{ $p['accent_hover'] }};
            --rule: {{ $p['rule'] }};
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            line-height: 1.65;
            overflow-x: clip;
        }
        h1, h2, h3, .display { font-family: 'Fraunces', Georgia, serif; letter-spacing: -0.02em; margin: 0; }
        .mono { font-family: 'JetBrains Mono', ui-monospace, monospace; }
        .wrap { max-width: 1160px; margin: 0 auto; padding: 0 clamp(18px, 4vw, 36px); }
        a { color: inherit; }

        /* Sticky Header */
        .topbar {
            border-bottom: 1px solid var(--rule);
            background: var(--surface);
            position: sticky;
            top: 0;
            z-index: 30;
        }
        .topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 14px 0;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-family: 'Fraunces', Georgia, serif;
            font-weight: 600;
            font-size: clamp(1.05rem, 0.95rem + 0.4vw, 1.25rem);
        }
        .brand img { width: 32px; height: 32px; border-radius: 4px; object-fit: cover; }
        .brand-monogram {
            width: 30px;
            height: 30px;
            border-radius: 5px;
            background: var(--contrast-bg);
            color: var(--contrast-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        .nav-right { display: flex; align-items: center; gap: 20px; }
        .nav-links { display: none; flex-wrap: wrap; gap: 20px; font-size: 0.875rem; font-weight: 500; color: var(--muted); }
        .nav-links a { text-decoration: none; transition: color 150ms ease; }
        .nav-links a:hover { color: var(--accent); }
        .nav-cta {
            display: none;
            background: var(--accent);
            color: #fff;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 0.8125rem;
            font-weight: 600;
        }
        .nav-cta:hover { background: var(--accent-hover); }
        .menu-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 14px;
            border: 1px solid var(--rule);
            background: transparent;
            color: var(--ink);
            border-radius: 4px;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
        }
        @media (min-width: 820px) {
            .nav-links, .nav-cta { display: inline-flex; }
            .menu-btn { display: none; }
        }

        /* Scroll Progress */
        .progress-track { height: 2px; width: 100%; background: var(--rule); }
        .progress-fill { height: 100%; width: 100%; background: var(--accent); transform-origin: left center; transform: scaleX(0); }
        @supports (animation-timeline: scroll()) {
            @media (prefers-reduced-motion: no-preference) {
                .progress-fill {
                    animation: site-progress linear both;
                    animation-timeline: scroll(root);
                }
            }
        }
        @keyframes site-progress { from { transform: scaleX(0); } to { transform: scaleX(1); } }

        /* Native <dialog> mobile drawer & lightbox */
        dialog.mobile-nav:modal {
            margin: 0 0 0 auto;
            height: 100dvh;
            max-height: 100dvh;
            width: min(20rem, 84dvw);
            border: 0;
            border-left: 1px solid var(--rule);
            background: var(--surface);
            color: var(--ink);
            padding: 20px 24px;
            overscroll-behavior: contain;
        }
        dialog.lightbox:modal {
            margin: auto;
            max-width: min(56rem, 92dvw);
            border: 1px solid var(--rule);
            border-radius: 8px;
            background: var(--surface);
            color: var(--ink);
            padding: 16px;
            overscroll-behavior: contain;
        }
        dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background: rgba(20, 23, 36, 0.56);
        }
        .drawer-head { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--rule); padding-bottom: 14px; }
        .drawer-links { display: flex; flex-direction: column; gap: 6px; margin-top: 16px; }
        .drawer-links a { display: flex; align-items: center; min-height: 44px; padding: 0 10px; border-radius: 4px; text-decoration: none; font-weight: 500; }
        .drawer-links a:hover { background: var(--surface-alt); }

        /* Sections */
        .section { border-bottom: 1px solid var(--rule); padding: clamp(52px, 6.5vw, 88px) 0; container-type: inline-size; }
        .hero-section {
            background-image: radial-gradient(var(--rule) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        @supports (animation-timeline: view()) {
            @media (prefers-reduced-motion: no-preference) {
                .reveal-section {
                    animation: section-rise linear both;
                    animation-timeline: view();
                    animation-range: entry 0% cover 20%;
                }
            }
        }
        @keyframes section-rise {
            from { opacity: 0.4; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .eyebrow {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--accent);
            margin-bottom: 10px;
        }

        /* Hero */
        .hero-grid { display: grid; gap: clamp(28px, 4.5vw, 52px); align-items: center; }
        @media (min-width: 860px) { .hero-grid { grid-template-columns: 7fr 5fr; } }
        .hero-title { font-size: clamp(2.15rem, 1.45rem + 3vw, 4rem); line-height: 1.05; font-weight: 600; }
        .section-title { font-size: clamp(1.55rem, 1.25rem + 1.3vw, 2.3rem); line-height: 1.14; }
        .hero-sub { margin-top: 20px; font-size: clamp(1rem, 0.92rem + 0.35vw, 1.15rem); color: var(--muted); max-width: 56ch; }
        .cta-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            background: var(--accent);
            color: #FFFFFF;
            text-decoration: none;
            padding: 10px 24px;
            border-radius: 5px;
            font-size: 0.875rem;
            font-weight: 600;
            border: 0;
            cursor: pointer;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-1px); }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            background: var(--surface);
            color: var(--ink);
            border: 1px solid var(--rule);
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 5px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: border-color 150ms ease;
        }
        .btn-secondary:hover { border-color: var(--ink); }

        .hero-quick-facts {
            margin-top: 32px;
            padding-top: 20px;
            border-top: 1px solid var(--rule);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 16px;
        }
        .qf-label { font-family: 'JetBrains Mono', monospace; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); }
        .qf-val { margin-top: 3px; font-size: 0.875rem; font-weight: 600; }

        .hero-photo {
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--rule);
        }

        /* Architectural Brand Monogram Spec Card (when no hero photo uploaded) */
        .spec-card {
            background: var(--contrast-bg);
            color: var(--contrast-ink);
            border-radius: 8px;
            padding: 28px;
            position: relative;
            overflow: hidden;
        }
        .spec-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,0.14);
            padding-bottom: 18px;
        }
        .spec-initials {
            font-family: 'Fraunces', Georgia, serif;
            font-size: 2.2rem;
            font-weight: 600;
            line-height: 1;
        }
        .spec-rows { margin: 18px 0 0; padding: 0; list-style: none; }
        .spec-rows li {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            font-size: 0.84rem;
        }
        .spec-rows li:last-child { border-bottom: 0; }
        .spec-k { font-family: 'JetBrains Mono', monospace; font-size: 0.72rem; text-transform: uppercase; color: var(--contrast-muted); }
        .spec-v { font-weight: 500; text-align: right; word-break: break-word; }

        /* Highlights Contrast Band */
        .highlights-band {
            background: var(--contrast-bg);
            color: var(--contrast-ink);
            padding: clamp(36px, 5vw, 56px) 0;
            border-bottom: 1px solid var(--rule);
            container-type: inline-size;
        }
        .highlights-grid {
            display: grid;
            gap: 20px;
            grid-template-columns: 1fr;
        }
        @container (min-width: 560px) { .highlights-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @container (min-width: 900px) { .highlights-grid { grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); } }
        .highlight-cell {
            border-left: 2px solid var(--accent);
            padding-left: 16px;
        }
        .highlight-k { font-family: 'JetBrains Mono', monospace; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--contrast-muted); }
        .highlight-v { margin-top: 6px; font-family: 'Fraunces', Georgia, serif; font-size: 1.25rem; font-weight: 600; }
        .highlight-d { margin-top: 4px; font-size: 0.8125rem; color: var(--contrast-muted); }

        /* About 12-col split */
        .about-grid { display: grid; gap: 32px; }
        @media (min-width: 820px) { .about-grid { grid-template-columns: 5fr 7fr; align-items: start; } }
        .about-lead { font-family: 'Fraunces', Georgia, serif; font-size: clamp(1.25rem, 1.05rem + 0.8vw, 1.7rem); line-height: 1.3; font-weight: 500; }
        .key-points { margin: 22px 0 0; padding: 0; list-style: none; border-top: 1px solid var(--rule); }
        .key-points li {
            padding: 11px 0;
            border-bottom: 1px solid var(--rule);
            font-size: 0.9rem;
            display: flex;
            align-items: baseline;
            gap: 10px;
        }
        .key-points li::before { content: "—"; color: var(--accent); font-weight: 700; }

        /* Offerings Grid */
        .offerings-grid {
            margin-top: 28px;
            display: grid;
            gap: 18px;
            grid-template-columns: 1fr;
        }
        @container (min-width: 580px) { .offerings-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @container (min-width: 920px) { .offerings-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .service-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: 8px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: border-color 160ms ease, transform 160ms ease;
        }
        .service-card:hover { border-color: var(--ink); transform: translateY(-2px); }
        .service-num { font-family: 'JetBrains Mono', monospace; font-size: 0.72rem; color: var(--accent); }
        .service-name { margin-top: 8px; font-family: 'Fraunces', Georgia, serif; font-size: 1.25rem; font-weight: 600; }
        .service-price { margin-top: 6px; font-family: 'JetBrains Mono', monospace; font-size: 0.9rem; font-weight: 600; color: var(--accent); }
        .service-desc { margin-top: 10px; font-size: 0.875rem; color: var(--muted); }
        .service-inquire {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid var(--rule);
            background: transparent;
            border-left: 0;
            border-right: 0;
            border-bottom: 0;
            text-align: left;
            color: var(--ink);
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            padding-left: 0;
        }
        .service-inquire:hover { color: var(--accent); }

        .offerings-list { border-top: 1px solid var(--rule); margin-top: 24px; }
        .offering-row { display: flex; justify-content: space-between; align-items: baseline; gap: 20px; padding: 16px 0; border-bottom: 1px solid var(--rule); }
        .offering-price { font-family: 'JetBrains Mono', monospace; font-size: 0.875rem; font-weight: 500; white-space: nowrap; }

        /* Gallery */
        .gallery-grid { display: grid; gap: 18px; margin-top: 24px; grid-template-columns: 1fr; }
        @container (min-width: 520px) { .gallery-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @container (min-width: 820px) { .gallery-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .gallery-card { margin: 0; cursor: pointer; }
        .gallery-card img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 6px; border: 1px solid var(--rule); display: block; transition: transform 200ms ease; }
        .gallery-card:hover img { transform: scale(1.015); }
        .gallery-card figcaption { margin-top: 8px; font-size: 0.8125rem; color: var(--muted); }

        /* FAQ Accordion (<details>) */
        .faq-list { margin-top: 24px; border-top: 1px solid var(--rule); }
        .faq-item { border-bottom: 1px solid var(--rule); padding: 16px 0; }
        .faq-item summary {
            cursor: pointer;
            font-family: 'Fraunces', Georgia, serif;
            font-size: 1.08rem;
            font-weight: 600;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item summary::after { content: "+"; font-family: 'JetBrains Mono', monospace; color: var(--accent); font-size: 1.15rem; }
        .faq-item[open] summary::after { content: "−"; }
        .faq-answer { margin-top: 10px; color: var(--muted); font-size: 0.9375rem; max-width: 68ch; }

        .two-col { display: grid; gap: 32px; }
        @media (min-width: 780px) { .two-col { grid-template-columns: 1fr 1fr; } }

        .panel { background: var(--surface); border: 1px solid var(--rule); border-radius: 8px; padding: clamp(20px, 3vw, 28px); }
        .contact-tiles { margin-top: 22px; display: grid; gap: 12px; }
        .contact-tile {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: 6px;
            padding: 14px 16px;
            text-decoration: none;
        }
        .contact-tile:hover { border-color: var(--ink); }

        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 4px; }
        .field input, .field textarea {
            width: 100%;
            min-height: 42px;
            background: var(--bg);
            color: var(--ink);
            border: 1px solid var(--rule);
            border-radius: 4px;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 0.9375rem;
        }
        .field input:user-invalid, .field textarea:user-invalid { border-color: #B3261E; }
        .flash-ok { background: #EAF3EE; color: #245B43; border: 1px solid rgba(36, 91, 67, 0.3); padding: 12px 16px; border-radius: 4px; font-size: 0.875rem; margin-bottom: 16px; }

        /* 3-Column Footer */
        .site-footer { background: var(--surface-alt); border-top: 1px solid var(--rule); padding: 48px 0 32px; font-size: 0.84rem; color: var(--muted); }
        .footer-grid { display: grid; gap: 28px; }
        @media (min-width: 760px) { .footer-grid { grid-template-columns: 5fr 3fr 4fr; } }
        .footer-links { list-style: none; padding: 0; margin: 10px 0 0; display: grid; gap: 6px; }
        .footer-links a { text-decoration: none; }
        .footer-links a:hover { color: var(--accent); }
        .footer-base { margin-top: 32px; padding-top: 18px; border-top: 1px solid var(--rule); display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; font-size: 0.78rem; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap topbar-inner">
            <a href="#top" class="brand">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $businessName }} logo">
                @else
                    <span class="brand-monogram" aria-hidden="true">{{ $initials }}</span>
                @endif
                <span>{{ $businessName }}</span>
            </a>

            <div class="nav-right">
                <nav class="nav-links" aria-label="Primary navigation">
                    @foreach($sections as $navSec)
                        @if(!in_array($navSec->section_key, ['hero', 'highlights'], true))
                            <a href="#section-{{ $navSec->section_key }}">{{ $navSec->title }}</a>
                        @endif
                    @endforeach
                </nav>
                <a href="#section-contact" class="nav-cta">Inquire</a>
                <button type="button" class="menu-btn" id="open-mobile-nav" aria-label="Open navigation menu" aria-controls="site-mobile-drawer">
                    Menu
                </button>
            </div>
        </div>
        <div class="progress-track" aria-hidden="true"><div class="progress-fill"></div></div>
    </header>

    <dialog id="site-mobile-drawer" class="mobile-nav" aria-label="Site navigation" closedby="any">
        <div class="drawer-head">
            <span class="display" style="font-weight: 600;">{{ $businessName }}</span>
            <button type="button" class="menu-btn" id="close-mobile-nav" autofocus aria-label="Close navigation menu">Close</button>
        </div>
        <nav class="drawer-links" aria-label="Mobile section navigation">
            <a href="#top" class="drawer-link">Overview</a>
            @foreach($sections as $navSec)
                @if(!in_array($navSec->section_key, ['hero', 'highlights'], true))
                    <a href="#section-{{ $navSec->section_key }}" class="drawer-link">{{ $navSec->title }}</a>
                @endif
            @endforeach
        </nav>
    </dialog>

    <dialog id="gallery-lightbox" class="lightbox" aria-label="Image preview" closedby="any">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <span id="lightbox-caption" style="font-size:0.875rem; font-weight:600;"></span>
            <button type="button" class="menu-btn" id="close-lightbox" aria-label="Close image preview">Close</button>
        </div>
        <img id="lightbox-img" src="" alt="" style="width:100%; max-height:74dvh; object-fit:contain; border-radius:4px;">
    </dialog>

    <main id="top">
        @foreach($sections as $section)
            @php $c = $section->content_json ?? []; @endphp

            @if($section->section_key === 'hero')
                <section id="section-hero" class="section hero-section">
                    <div class="wrap hero-grid">
                        <div>
                            @if(!empty($c['eyebrow']))
                                <div class="eyebrow">{{ $c['eyebrow'] }}</div>
                            @endif
                            <h1 class="hero-title">{{ $c['heading'] ?? $businessName }}</h1>
                            @if(!empty($c['subheading'] ?? $c['body'] ?? null))
                                <p class="hero-sub">{{ $c['subheading'] ?? $c['body'] }}</p>
                            @endif

                            <div class="cta-row">
                                <a href="{{ $c['cta_href'] ?? '#section-contact' }}" class="btn-primary">{{ $c['cta_label'] ?? 'Send an Inquiry' }}</a>
                                @if(!empty($c['secondary_cta_label']))
                                    <a href="{{ $c['secondary_cta_href'] ?? '#section-contact' }}" class="btn-secondary">{{ $c['secondary_cta_label'] }}</a>
                                @endif
                            </div>

                            @if(!empty($c['quick_facts']))
                                <div class="hero-quick-facts">
                                    @foreach($c['quick_facts'] as $qf)
                                        <div>
                                            <div class="qf-label">{{ $qf['label'] ?? '' }}</div>
                                            <div class="qf-val">{{ $qf['value'] ?? '' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div>
                            @if(!empty($c['image_url']))
                                <img src="{{ $c['image_url'] }}" alt="{{ $c['heading'] ?? $businessName }}" class="hero-photo">
                            @else
                                <div class="spec-card">
                                    <div class="spec-head">
                                        <div>
                                            <div class="mono" style="font-size:0.68rem; text-transform:uppercase; letter-spacing:0.12em; color:var(--contrast-muted);">Verified Business Profile</div>
                                            <div class="spec-initials" style="margin-top:6px;">{{ $initials }}</div>
                                        </div>
                                        <span class="mono" style="font-size:0.7rem; padding:4px 9px; border:1px solid rgba(255,255,255,0.24); border-radius:4px;">{{ $project->city ?: 'Verified' }}</span>
                                    </div>
                                    <ul class="spec-rows">
                                        @if($verifiedAddress !== '')
                                            <li><span class="spec-k">Location</span><span class="spec-v">{{ $verifiedAddress }}</span></li>
                                        @endif
                                        @if($verifiedHours !== '')
                                            <li><span class="spec-k">Hours</span><span class="spec-v">{{ $verifiedHours }}</span></li>
                                        @endif
                                        @if($verifiedPhone !== '')
                                            <li><span class="spec-k">Phone</span><span class="spec-v mono">{{ $verifiedPhone }}</span></li>
                                        @endif
                                        @if($verifiedEmail !== '')
                                            <li><span class="spec-k">Email</span><span class="spec-v mono">{{ $verifiedEmail }}</span></li>
                                        @endif
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

            @elseif($section->section_key === 'highlights' && !empty($c['items']))
                <section id="section-highlights" class="highlights-band">
                    <div class="wrap">
                        <div class="highlights-grid">
                            @foreach($c['items'] as $hl)
                                <div class="highlight-cell">
                                    <div class="highlight-k">{{ $hl['label'] ?? '' }}</div>
                                    <div class="highlight-v">{{ $hl['value'] ?? '' }}</div>
                                    @if(!empty($hl['detail']))
                                        <div class="highlight-d">{{ $hl['detail'] }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif($section->section_key === 'about')
                <section id="section-about" class="section reveal-section">
                    <div class="wrap about-grid">
                        <div>
                            <div class="eyebrow">{{ $c['eyebrow'] ?? $section->title }}</div>
                            <h2 class="section-title">{{ $c['heading'] ?? 'About ' . $businessName }}</h2>
                            @if(!empty($c['lead_statement']))
                                <p class="about-lead" style="margin-top: 18px;">{{ $c['lead_statement'] }}</p>
                            @endif
                        </div>
                        <div>
                            @if(!empty($c['body']))
                                <p style="margin:0; color: var(--muted); white-space: pre-line; font-size: 1rem;">{{ $c['body'] }}</p>
                            @endif
                            @if(!empty($c['key_points']))
                                <ul class="key-points">
                                    @foreach($c['key_points'] as $kp)
                                        <li>{{ $kp }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </section>

            @elseif($section->section_key === 'offerings' && !empty($c['items']))
                <section id="section-offerings" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">{{ $c['eyebrow'] ?? 'Catalog' }}</div>
                        <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                        @if(!empty($c['intro']))
                            <p style="margin-top: 10px; max-width: 62ch; color: var(--muted);">{{ $c['intro'] }}</p>
                        @endif

                        @if(count($c['items']) <= 6)
                            <div class="offerings-grid">
                                @foreach($c['items'] as $idx => $item)
                                    <article class="service-card">
                                        <div>
                                            <div class="service-num">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</div>
                                            <h3 class="service-name">{{ $item['name'] ?? '' }}</h3>
                                            @if(!empty($item['price']))
                                                <div class="service-price">{{ $item['price'] }}</div>
                                            @endif
                                            @if(!empty($item['description']))
                                                <p class="service-desc">{{ $item['description'] }}</p>
                                            @endif
                                        </div>
                                        <button type="button" class="service-inquire" data-service="{{ $item['name'] ?? '' }}">
                                            Inquire about {{ $item['name'] ?? 'this' }} &rarr;
                                        </button>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="offerings-list">
                                @foreach($c['items'] as $item)
                                    <div class="offering-row">
                                        <div>
                                            <div style="font-weight: 600;">{{ $item['name'] ?? '' }}</div>
                                            @if(!empty($item['description']))
                                                <div style="font-size:0.875rem; color:var(--muted); margin-top:3px;">{{ $item['description'] }}</div>
                                            @endif
                                        </div>
                                        @if(!empty($item['price']))
                                            <div class="offering-price">{{ $item['price'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

            @elseif($section->section_key === 'gallery' && !empty($c['photos']))
                <section id="section-gallery" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">Gallery</div>
                        <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                        <div class="gallery-grid">
                            @foreach($c['photos'] as $photo)
                                <figure class="gallery-card" data-photo-url="{{ $photo['url'] }}" data-photo-caption="{{ $photo['caption'] ?? $businessName }}">
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] ?? $businessName }}">
                                    @if(!empty($photo['caption']))
                                        <figcaption>{{ $photo['caption'] }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif($section->section_key === 'hours_location')
                <section id="section-hours_location" class="section reveal-section">
                    <div class="wrap two-col">
                        <div>
                            <div class="eyebrow">Location &amp; Availability</div>
                            <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                            @if(!empty($c['address']))
                                <p style="margin-top: 14px; color: var(--muted); font-size: 1rem;">{{ $c['address'] }}</p>
                            @endif
                            @if(!empty($c['service_mode']))
                                <p class="mono" style="margin-top: 8px; font-size: 0.82rem; color: var(--accent);">Format: {{ $c['service_mode'] }}</p>
                            @endif
                            @if(!empty($c['maps_url']))
                                <a href="{{ $c['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-primary">
                                    Open on Google Maps
                                </a>
                            @endif
                        </div>
                        @if(!empty($c['hours']))
                            <div class="panel">
                                <div class="eyebrow" style="margin-bottom: 6px;">Operating Hours</div>
                                <p style="margin: 0; font-size: 1.05rem; font-weight: 500; white-space: pre-line;">{{ $c['hours'] }}</p>
                            </div>
                        @endif
                    </div>
                </section>

            @elseif($section->section_key === 'faq' && !empty($c['faqs']))
                <section id="section-faq" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">Questions</div>
                        <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                        <div class="faq-list">
                            @foreach($c['faqs'] as $idx => $faq)
                                <details class="faq-item" {{ $idx === 0 ? 'open' : '' }}>
                                    <summary>{{ $faq['q'] ?? '' }}</summary>
                                    <p class="faq-answer">{{ $faq['a'] ?? '' }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif($section->section_key === 'contact')
                <section id="section-contact" class="section reveal-section" style="border-bottom: 0;">
                    <div class="wrap two-col" id="contact">
                        <div>
                            <div class="eyebrow">Contact</div>
                            <h2 class="section-title">{{ $c['heading'] ?? 'Get in Touch' }}</h2>
                            @if(!empty($c['intro']))
                                <p style="margin-top: 12px; color: var(--muted);">{{ $c['intro'] }}</p>
                            @endif

                            <div class="contact-tiles">
                                @if(!empty($c['phone']))
                                    <a href="tel:{{ preg_replace('/\s+/', '', $c['phone']) }}" class="contact-tile">
                                        <span class="mono" style="font-size:0.75rem; text-transform:uppercase; color:var(--muted);">Call</span>
                                        <span class="mono" style="font-weight:600;">{{ $c['phone'] }}</span>
                                    </a>
                                @endif
                                @if(!empty($c['email']))
                                    <a href="mailto:{{ $c['email'] }}" class="contact-tile">
                                        <span class="mono" style="font-size:0.75rem; text-transform:uppercase; color:var(--muted);">Email</span>
                                        <span class="mono" style="font-weight:600;">{{ $c['email'] }}</span>
                                    </a>
                                @endif
                                @if(!empty($c['whatsapp']))
                                    <div class="contact-tile">
                                        <span class="mono" style="font-size:0.75rem; text-transform:uppercase; color:var(--muted);">WhatsApp</span>
                                        <span class="mono" style="font-weight:600;">{{ $c['whatsapp'] }}</span>
                                    </div>
                                @endif
                            </div>

                            @if(!empty($socialLinks))
                                <div style="margin-top: 22px; display: flex; flex-wrap: wrap; gap: 10px;">
                                    @foreach($socialLinks as $link)
                                        @if(!empty($link['url']) && preg_match('/^https?:\/\//i', $link['url']))
                                            <a
                                                href="{{ $link['url'] }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                style="display:inline-flex; align-items:center; min-height:38px; border: 1px solid var(--rule); padding: 7px 14px; border-radius: 4px; text-decoration: none; font-size: 0.8125rem; font-weight: 500;"
                                            >
                                                {{ ucfirst(str_replace('_', ' ', $link['platform'] ?? 'Profile')) }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="panel">
                            <h3 style="font-size: 1.35rem; margin-bottom: 14px;">Send an Inquiry</h3>

                            @if(session('inquiry_sent'))
                                <div class="flash-ok" role="status">{{ session('inquiry_sent') }}</div>
                            @endif

                            @if($errors->any())
                                <div style="background: #FCEAE8; color: #B3261E; padding: 10px 14px; border-radius: 4px; font-size: 0.85rem; margin-bottom: 14px;">
                                    {{ $errors->first() }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('sites.inquiries.store', $project->slug) }}">
                                @csrf
                                <div class="field">
                                    <label for="visitor_name">Your Name</label>
                                    <input id="visitor_name" name="visitor_name" type="text" required value="{{ old('visitor_name') }}" placeholder="Full name">
                                </div>
                                <div class="field">
                                    <label for="visitor_contact">Phone or Email</label>
                                    <input id="visitor_contact" name="visitor_contact" type="text" required value="{{ old('visitor_contact') }}" placeholder="Phone number or email address">
                                </div>
                                <div class="field">
                                    <label for="message">Message</label>
                                    <textarea id="message" name="message" rows="3" required placeholder="How can we help?">{{ old('message') }}</textarea>
                                </div>
                                <button type="submit" class="btn-primary" style="margin-top: 6px; width: 100%;">Send Inquiry</button>
                            </form>
                        </div>
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <div class="footer-grid">
                <div>
                    <div class="display" style="font-size: 1.25rem; font-weight: 600; color: var(--ink);">{{ $businessName }}</div>
                    @if($tagline !== '')
                        <p style="margin: 8px 0 0; max-width: 42ch;">{{ $tagline }}</p>
                    @endif
                </div>
                <div>
                    <div class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--ink);">Navigation</div>
                    <ul class="footer-links">
                        @foreach($sections as $navSec)
                            @if(!in_array($navSec->section_key, ['hero', 'highlights'], true))
                                <li><a href="#section-{{ $navSec->section_key }}">{{ $navSec->title }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
                <div>
                    <div class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--ink);">Direct Contact</div>
                    <ul class="footer-links">
                        @if($verifiedPhone !== '') <li>{{ $verifiedPhone }}</li> @endif
                        @if($verifiedEmail !== '') <li>{{ $verifiedEmail }}</li> @endif
                        @if($verifiedAddress !== '') <li>{{ $verifiedAddress }}</li> @endif
                    </ul>
                </div>
            </div>
            <div class="footer-base">
                <span>&copy; {{ date('Y') }} {{ $businessName }}</span>
                <span class="mono">Published with MorphWeb</span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const drawer = document.getElementById('site-mobile-drawer');
            const openBtn = document.getElementById('open-mobile-nav');
            const closeBtn = document.getElementById('close-mobile-nav');
            if (drawer && openBtn && closeBtn) {
                openBtn.addEventListener('click', () => drawer.showModal());
                closeBtn.addEventListener('click', () => drawer.close());
                drawer.querySelectorAll('.drawer-link').forEach((link) => {
                    link.addEventListener('click', () => drawer.close());
                });
                drawer.addEventListener('close', () => { drawer.returnValue = ''; });
            }

            // Lightbox for gallery photos
            const lightbox = document.getElementById('gallery-lightbox');
            const lbImg = document.getElementById('lightbox-img');
            const lbCap = document.getElementById('lightbox-caption');
            const closeLb = document.getElementById('close-lightbox');
            if (lightbox && lbImg && lbCap && closeLb) {
                document.querySelectorAll('.gallery-card').forEach((card) => {
                    card.addEventListener('click', () => {
                        lbImg.src = card.dataset.photoUrl || '';
                        lbCap.textContent = card.dataset.photoCaption || '';
                        lightbox.showModal();
                    });
                });
                closeLb.addEventListener('click', () => lightbox.close());
                lightbox.addEventListener('close', () => { lightbox.returnValue = ''; });
            }

            // Service "Inquire about X" prefill
            const msgBox = document.getElementById('message');
            const contactSec = document.getElementById('section-contact');
            document.querySelectorAll('.service-inquire').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const srv = btn.getAttribute('data-service') || 'your services';
                    if (msgBox) {
                        msgBox.value = "Hi, I'm interested in " + srv + ".";
                        msgBox.focus();
                    }
                    if (contactSec) contactSec.scrollIntoView({ behavior: 'smooth' });
                });
            });
        })();
    </script>
</body>
</html>
