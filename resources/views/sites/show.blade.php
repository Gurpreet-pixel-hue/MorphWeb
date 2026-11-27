@php
    $themes = [
        'atelier-blush' => [
            'bg' => '#FAF3F0',
            'surface' => '#FFFDFB',
            'surface_alt' => '#F3E7E1',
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
            'ink' => '#F7F3EE',
            'muted' => '#B6BCD1',
            'accent' => '#F06A52',
            'accent_hover' => '#D8543C',
            'rule' => 'rgba(247, 243, 238, 0.16)',
        ],
    ];
    $p = $themes[$project->theme] ?? $themes['atelier-blush'];
    $businessName = $project->brand_meta['business_name'] ?? $project->displayTitle();
    $seoTitle = $project->brand_meta['seo_title'] ?? $businessName;
    $seoDesc = $project->brand_meta['seo_description'] ?? ($factsByKey['description']->display_value ?? $businessName);
    $logoUrl = $project->brand_meta['logo_url'] ?? null;
    $socialLinks = $project->brand_meta['social_links'] ?? [];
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
            line-height: 1.6;
            overflow-x: clip;
        }
        h1, h2, h3, .display { font-family: 'Fraunces', Georgia, serif; letter-spacing: -0.02em; margin: 0; }
        .mono { font-family: 'JetBrains Mono', ui-monospace, monospace; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 clamp(16px, 4vw, 32px); }
        a { color: inherit; }

        .topbar {
            border-bottom: 1px solid var(--rule);
            background: var(--surface);
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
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
        .brand-dot { width: 10px; height: 10px; border-radius: 999px; background: var(--accent); display: inline-block; }

        .nav-links { display: none; flex-wrap: wrap; gap: 22px; font-size: 0.875rem; font-weight: 500; color: var(--muted); }
        .nav-links a { text-decoration: none; transition: color 150ms ease; }
        .nav-links a:hover { color: var(--accent); }
        .menu-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 12px;
            border: 1px solid var(--rule);
            background: transparent;
            color: var(--ink);
            border-radius: 4px;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
        }
        @media (min-width: 768px) {
            .nav-links { display: flex; }
            .menu-btn { display: none; }
        }

        /* Scroll reading progress bar */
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
        @keyframes site-progress {
            from { transform: scaleX(0); }
            to { transform: scaleX(1); }
        }

        /* Native <dialog> mobile navigation drawer */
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
        dialog.mobile-nav::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background: rgba(20, 23, 36, 0.48);
        }
        .drawer-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--rule);
            padding-bottom: 14px;
        }
        .drawer-links { display: flex; flex-direction: column; gap: 6px; margin-top: 16px; }
        .drawer-links a {
            display: flex;
            align-items: center;
            min-height: 44px;
            padding: 0 10px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
        }
        .drawer-links a:hover { background: var(--surface-alt); }

        .section { border-bottom: 1px solid var(--rule); padding: clamp(44px, 6vw, 76px) 0; container-type: inline-size; }
        @supports (animation-timeline: view()) {
            @media (prefers-reduced-motion: no-preference) {
                .reveal-section {
                    animation: section-rise linear both;
                    animation-timeline: view();
                    animation-range: entry 0% cover 22%;
                }
            }
        }
        @keyframes section-rise {
            from { opacity: 0.35; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .eyebrow {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--accent);
            margin-bottom: 10px;
        }

        .hero-grid { display: grid; gap: clamp(24px, 4vw, 44px); align-items: center; }
        @media (min-width: 820px) {
            .hero-grid.has-image { grid-template-columns: 7fr 5fr; }
        }
        .hero-title { font-size: clamp(2rem, 1.35rem + 2.8vw, 3.6rem); line-height: 1.07; font-weight: 600; }
        .section-title { font-size: clamp(1.5rem, 1.2rem + 1.2vw, 2.15rem); line-height: 1.15; }
        .hero-sub { margin-top: 18px; font-size: clamp(0.95rem, 0.9rem + 0.3vw, 1.1rem); color: var(--muted); max-width: 58ch; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            margin-top: 24px;
            background: var(--accent);
            color: #FFFFFF;
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 600;
            border: 0;
            cursor: pointer;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-1px); }
        .hero-photo {
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid var(--rule);
        }

        .two-col { display: grid; gap: 32px; }
        @media (min-width: 760px) { .two-col { grid-template-columns: 1fr 1fr; } }

        .offerings-list { border-top: 1px solid var(--rule); margin-top: 24px; }
        .offering-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 20px;
            padding: 16px 0;
            border-bottom: 1px solid var(--rule);
        }
        .offering-name { font-weight: 600; font-size: 1rem; }
        .offering-desc { font-size: 0.875rem; color: var(--muted); margin-top: 3px; }
        .offering-price { font-family: 'JetBrains Mono', monospace; font-size: 0.875rem; font-weight: 500; white-space: nowrap; }

        .gallery-grid { display: grid; gap: 18px; margin-top: 24px; grid-template-columns: 1fr; }
        @container (min-width: 520px) {
            .gallery-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @container (min-width: 820px) {
            .gallery-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .gallery-card { margin: 0; }
        .gallery-card img {
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid var(--rule);
            display: block;
            transition: transform 220ms ease;
        }
        .gallery-card:hover img { transform: scale(1.015); }
        .gallery-card figcaption { margin-top: 8px; font-size: 0.8125rem; color: var(--muted); }

        .panel {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: 6px;
            padding: clamp(18px, 3vw, 26px);
        }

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
        .flash-ok {
            background: #EAF3EE;
            color: #245B43;
            border: 1px solid rgba(36, 91, 67, 0.3);
            padding: 12px 16px;
            border-radius: 4px;
            font-size: 0.875rem;
            margin-bottom: 16px;
        }

        .site-footer { background: var(--surface-alt); padding: 28px 0; font-size: 0.8125rem; color: var(--muted); }
        .site-footer-inner { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: center; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap topbar-inner">
            <a href="#top" class="brand">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $businessName }} logo">
                @else
                    <span class="brand-dot" aria-hidden="true"></span>
                @endif
                <span>{{ $businessName }}</span>
            </a>

            <nav class="nav-links" aria-label="Primary navigation">
                @foreach($sections as $navSec)
                    @if($navSec->section_key !== 'hero')
                        <a href="#section-{{ $navSec->section_key }}">{{ $navSec->title }}</a>
                    @endif
                @endforeach
            </nav>

            <button type="button" class="menu-btn" id="open-mobile-nav" aria-label="Open navigation menu" aria-controls="site-mobile-drawer">
                Menu
            </button>
        </div>
        <div class="progress-track" aria-hidden="true"><div class="progress-fill"></div></div>
    </header>

    <dialog id="site-mobile-drawer" class="mobile-nav" aria-label="Site navigation" closedby="any">
        <div class="drawer-head">
            <span class="display" style="font-weight: 600;">{{ $businessName }}</span>
            <button type="button" class="menu-btn" id="close-mobile-nav" autofocus aria-label="Close navigation menu">Close</button>
        </div>
        <nav class="drawer-links" aria-label="Mobile section navigation">
            <a href="#top" class="drawer-link">Top</a>
            @foreach($sections as $navSec)
                @if($navSec->section_key !== 'hero')
                    <a href="#section-{{ $navSec->section_key }}" class="drawer-link">{{ $navSec->title }}</a>
                @endif
            @endforeach
        </nav>
    </dialog>

    <main id="top">
        @foreach($sections as $section)
            @php $c = $section->content_json ?? []; @endphp

            @if($section->section_key === 'hero')
                <section id="section-hero" class="section">
                    <div class="wrap hero-grid {{ !empty($c['image_url']) ? 'has-image' : '' }}">
                        <div>
                            @if(!empty($c['eyebrow']))
                                <div class="eyebrow">{{ $c['eyebrow'] }}</div>
                            @endif
                            <h1 class="hero-title">{{ $c['heading'] ?? $businessName }}</h1>
                            @if(!empty($c['subheading']))
                                <p class="hero-sub">{{ $c['subheading'] }}</p>
                            @endif
                            @if(!empty($c['cta_label']))
                                <a href="{{ $c['cta_href'] ?? '#section-contact' }}" class="btn-primary">{{ $c['cta_label'] }}</a>
                            @endif
                        </div>
                        @if(!empty($c['image_url']))
                            <div>
                                <img src="{{ $c['image_url'] }}" alt="{{ $c['heading'] ?? $businessName }}" class="hero-photo">
                            </div>
                        @endif
                    </div>
                </section>

            @elseif($section->section_key === 'about')
                <section id="section-about" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">{{ $section->title }}</div>
                        <h2 class="section-title">{{ $c['heading'] ?? 'About ' . $businessName }}</h2>
                        <p style="margin-top: 16px; max-width: 68ch; color: var(--muted); white-space: pre-line;">{{ $c['body'] ?? '' }}</p>
                    </div>
                </section>

            @elseif($section->section_key === 'offerings' && !empty($c['items']))
                <section id="section-offerings" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">Catalog</div>
                        <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                        <div class="offerings-list">
                            @foreach($c['items'] as $item)
                                <div class="offering-row">
                                    <div>
                                        <div class="offering-name">{{ $item['name'] ?? '' }}</div>
                                        @if(!empty($item['description']))
                                            <div class="offering-desc">{{ $item['description'] }}</div>
                                        @endif
                                    </div>
                                    @if(!empty($item['price']))
                                        <div class="offering-price">{{ $item['price'] }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif($section->section_key === 'gallery' && !empty($c['photos']))
                <section id="section-gallery" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">Gallery</div>
                        <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                        <div class="gallery-grid">
                            @foreach($c['photos'] as $photo)
                                <figure class="gallery-card">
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
                            <div class="eyebrow">Location</div>
                            <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                            @if(!empty($c['address']))
                                <p style="margin-top: 14px; color: var(--muted);">{{ $c['address'] }}</p>
                            @endif
                            @if(!empty($c['maps_url']))
                                <a href="{{ $c['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-primary">
                                    Open on Google Maps
                                </a>
                            @endif
                        </div>
                        @if(!empty($c['hours']))
                            <div class="panel">
                                <div class="eyebrow" style="margin-bottom: 6px;">Opening Hours</div>
                                <p style="margin: 0; white-space: pre-line;">{{ $c['hours'] }}</p>
                            </div>
                        @endif
                    </div>
                </section>

            @elseif($section->section_key === 'faq' && !empty($c['faqs']))
                <section id="section-faq" class="section reveal-section">
                    <div class="wrap">
                        <div class="eyebrow">Questions</div>
                        <h2 class="section-title">{{ $c['heading'] ?? $section->title }}</h2>
                        <div class="offerings-list">
                            @foreach($c['faqs'] as $faq)
                                <div style="padding: 18px 0; border-bottom: 1px solid var(--rule);">
                                    <h3 style="font-size: 1.05rem; font-weight: 600;">{{ $faq['q'] ?? '' }}</h3>
                                    <p style="margin: 6px 0 0; color: var(--muted); font-size: 0.9375rem;">{{ $faq['a'] ?? '' }}</p>
                                </div>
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
                            <dl style="margin-top: 20px; display: grid; gap: 10px;">
                                @if(!empty($c['phone']))
                                    <div>
                                        <span style="color: var(--muted); font-size: 0.875rem;">Phone: </span>
                                        <a href="tel:{{ preg_replace('/\s+/', '', $c['phone']) }}" class="mono" style="font-size: 0.9rem;">{{ $c['phone'] }}</a>
                                    </div>
                                @endif
                                @if(!empty($c['whatsapp']))
                                    <div>
                                        <span style="color: var(--muted); font-size: 0.875rem;">WhatsApp: </span>
                                        <span class="mono" style="font-size: 0.9rem;">{{ $c['whatsapp'] }}</span>
                                    </div>
                                @endif
                                @if(!empty($c['email']))
                                    <div>
                                        <span style="color: var(--muted); font-size: 0.875rem;">Email: </span>
                                        <a href="mailto:{{ $c['email'] }}" class="mono" style="font-size: 0.9rem;">{{ $c['email'] }}</a>
                                    </div>
                                @endif
                            </dl>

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
                            <h3 style="font-size: 1.25rem; margin-bottom: 14px;">Send an Inquiry</h3>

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
        <div class="wrap site-footer-inner">
            <span>&copy; {{ date('Y') }} {{ $businessName }}</span>
            <span class="mono">Published with MorphWeb</span>
        </div>
    </footer>

    <script>
        (function () {
            const drawer = document.getElementById('site-mobile-drawer');
            const openBtn = document.getElementById('open-mobile-nav');
            const closeBtn = document.getElementById('close-mobile-nav');
            if (!drawer || !openBtn || !closeBtn) return;

            openBtn.addEventListener('click', () => drawer.showModal());
            closeBtn.addEventListener('click', () => drawer.close());
            drawer.querySelectorAll('.drawer-link').forEach((link) => {
                link.addEventListener('click', () => drawer.close());
            });
            drawer.addEventListener('close', () => { drawer.returnValue = ''; });

            if (!('closedBy' in HTMLDialogElement.prototype)) {
                let pressedOutside = false;
                const outside = (e) => {
                    const r = drawer.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                drawer.addEventListener('pointerdown', (e) => { pressedOutside = outside(e); });
                drawer.addEventListener('pointerup', (e) => {
                    if (pressedOutside && outside(e)) drawer.close();
                    pressedOutside = false;
                });
            }
        })();
    </script>
</body>
</html>
