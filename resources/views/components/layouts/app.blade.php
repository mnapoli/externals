@php($defaultTitle = "#externals - Opening PHP's #internals to the outside")
{{-- Pages can override the canonical URL, e.g. RFCs whose original is on wiki.php.net --}}
@php($canonicalUrl = $canonical ?? rtrim(config('app.url'), '/') . '/' . ltrim(request()->path(), '/') . (request()->integer('page') > 1 ? '?page=' . request()->integer('page') : ''))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- The color of the browser bar on mobile: the header's (--color-surface), in the system theme until one is picked in the footer --}}
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#1a1a21" media="(prefers-color-scheme: dark)">
    {{-- The theme picked in the footer, applied before the first paint so the page doesn't flash in the other one --}}
    <script>
        window.applyTheme = (theme) => {
            const colors = { light: '#ffffff', dark: '#1a1a21' };
            if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
            else delete document.documentElement.dataset.theme;
            // A picked theme wins over the system one in both tags
            for (const meta of document.querySelectorAll('meta[name="theme-color"]')) {
                meta.content = colors[theme] ?? (meta.media.includes('dark') ? colors.dark : colors.light);
            }
        };
        try { applyTheme(localStorage.getItem('theme')) } catch {}
    </script>
    <link rel="alternate" type="application/rss+xml" href="/rss" title="Latest emails"/>
    <link rel="alternate" type="application/rss+xml" href="/rss-rfc" title="Latest RFC Threads"/>

    <title>{{ $title ?? $defaultTitle }}</title>
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta name="google-site-verification" content="hTdWskuVWUMoQAWfM3WcbBH16xhAxqzOyjfJbQmRor0" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
    <link rel="preconnect" href="https://www.google-analytics.com">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Livewire only injects its assets into pages that render a component, and the theme switch needs Alpine on every page --}}
    @livewireStyles

    <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/assets/images/favicon-32x32.png" sizes="32x32" />
    <link rel="icon" type="image/png" href="/assets/images/favicon-16x16.png" sizes="16x16" />

    <meta name="og:title" content="{{ $title ?? $defaultTitle }}">
    <meta name="og:type" content="website">
    <meta name="og:url" content="{{ $ogUrl ?? $canonicalUrl }}">
    <meta name="og:image" content="/assets/images/apple-touch-icon.png">
    <meta name="og:description" content="#externals - Opening PHP's #internals to the outside">

    <meta name="twitter:card" content="summary">
    <meta name="twitter:site" content="@phpexternals">

    @if(config('externals.no_index'))
        <meta name="robots" content="noindex">
    @endif

    <script async defer data-domain="externals.io" src="https://plausible.io/js/plausible.js"></script>
    @stack('head')
</head>
<body class="min-h-dvh flex flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-surface focus:px-3 focus:py-2">Skip to content</a>

    <header class="sticky top-0 z-30 bg-surface border-b border-line"
            x-data
            @keydown.window="if ($event.key === '/' && ! ['INPUT', 'TEXTAREA'].includes($event.target.tagName) && $refs.search.offsetParent !== null) { $event.preventDefault(); $refs.search.focus() }">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 h-14 flex items-center gap-2 sm:gap-6">
            <a href="/" class="font-mono font-semibold text-base shrink-0" aria-label="externals, home"><span class="text-accent">#</span>externals</a>
            @php($section = request()->is('rfc', 'rfc/*') ? 'rfcs' : (request()->is('top') ? 'top' : (request()->is('/') ? 'latest' : null)))
            <nav aria-label="Main" class="flex gap-0.5 sm:gap-1 text-sm sm:text-[15px]">
                @foreach(['latest' => ['/', 'Latest'], 'top' => ['/top', 'Top'], 'rfcs' => ['/rfc', 'RFCs']] as $key => [$href, $label])
                    <a href="{{ $href }}" @if($section === $key) aria-current="page" @endif
                       class="px-2 sm:px-2.5 py-1.5 rounded-md {{ $section === $key ? 'bg-subtle text-ink font-semibold' : 'text-ink-soft hover:text-ink hover:bg-subtle' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form action="/search" method="get" role="search" class="hidden md:flex flex-1 max-w-sm items-center gap-2 h-9 px-2.5 rounded-md border border-line-strong bg-ground focus-within:border-accent-line focus-within:bg-surface">
                <svg class="w-3.5 h-3.5 shrink-0 text-faint" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input x-ref="search" type="search" name="q" value="{{ request()->is('search') ? request()->query('q') : '' }}" placeholder="Search threads"
                       aria-label="Search" class="flex-1 min-w-0 bg-transparent text-sm outline-none placeholder:text-faint">
                <span class="kbd" aria-hidden="true">/</span>
            </form>
            <div class="ml-auto flex items-center gap-1 sm:gap-2 text-sm">
                <a href="/search" class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-md text-ink hover:bg-subtle" aria-label="Search">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </a>
                @auth
                    {{-- Account menu: profile, settings, log out --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }" @click.outside="open = false">
                        <button type="button" x-ref="trigger" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" aria-controls="account-menu"
                                class="inline-flex items-center gap-2 h-9 px-1.5 sm:px-2 rounded-md hover:bg-subtle cursor-pointer" :class="open && 'bg-subtle'">
                            <img class="w-6 h-6 rounded-full bg-subtle" src="https://github.com/{{ auth()->user()->name }}.png?size=48" alt="">
                            <span class="hidden sm:inline font-mono text-xs text-ink-soft">{{ auth()->user()->name }}</span>
                            <span class="sr-only">Account</span>
                            <x-chevron :disclosure="false" class="w-3 h-3 text-faint" />
                        </button>
                        <div id="account-menu" x-show="open" x-cloak x-transition.opacity.duration.100ms
                             class="absolute right-0 top-full mt-1.5 w-52 py-1 card shadow-lg text-sm">
                            <a href="{{ auth()->user()->profileUrl() }}" class="flex items-center gap-2.5 px-3 py-2 text-ink hover:bg-subtle">
                                <svg class="w-4 h-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                Your profile
                            </a>
                            <a href="{{ route('settings') }}" class="flex items-center gap-2.5 px-3 py-2 text-ink hover:bg-subtle">
                                <svg class="w-4 h-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/></svg>
                                Settings
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 pt-1 border-t border-line">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-ink hover:bg-subtle cursor-pointer">
                                    <svg class="w-4 h-4 text-muted" viewBox="0 0 512 512" aria-hidden="true"><path d="M304 336v40a40 40 0 01-40 40H104a40 40 0 01-40-40V136a40 40 0 0140-40h152c22.09 0 48 17.91 48 40v40M368 336l80-80-80-80M176 256h256" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/></svg>
                                    Log out
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" rel="nofollow" title="Log in to track unread emails, vote and react"
                       class="inline-flex items-center gap-2 h-9 px-2.5 sm:px-3 rounded-md border border-line-strong bg-surface text-ink hover:border-accent-line whitespace-nowrap">
                        <svg class="hidden sm:block w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.6 2 12.2c0 4.5 2.9 8.3 6.8 9.7.5.1.7-.2.7-.5v-1.8c-2.8.6-3.4-1.2-3.4-1.2-.5-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.6 2.4 1.1 2.9.8.1-.7.4-1.1.6-1.3-2.2-.3-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .8-.3 2.8 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.8-1 2.8-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.9-2.4 4.7-4.6 5 .4.3.7.9.7 1.9v2.8c0 .3.2.6.7.5A10.1 10.1 0 0 0 22 12.2C22 6.6 17.5 2 12 2Z"/></svg>
                        <span>Log in<span class="hidden lg:inline"> with GitHub</span></span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main" class="flex-1 w-full mx-auto max-w-7xl px-4 sm:px-6 py-6 sm:py-8">
        @if(session()->has('status'))
            <p role="status" class="mb-6 px-4 py-3 rounded-lg border border-accent-line bg-accent-soft text-sm text-ink-soft">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-surface text-sm text-muted">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 py-8 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-x-5 gap-y-3">
                <p class="flex flex-wrap gap-x-5 gap-y-2">
                    <span class="text-ink">Opening PHP's <a class="underline decoration-line-strong underline-offset-2 hover:text-accent" href="https://news-web.php.net/php.internals">#internals</a> mailing list to the outside.</span>
                    <a class="hover:text-ink" href="https://github.com/mnapoli/externals">GitHub</a>
                    <a class="hover:text-ink" href="/rss">RSS</a>
                    <a class="hover:text-ink" href="/rss-rfc">RSS (RFCs)</a>
                </p>
                {{-- Light, dark, or auto (the system setting): stored in the browser. Hidden without JavaScript, as it couldn't work --}}
                <div class="flex items-center gap-2.5" x-cloak
                     x-data="{
                         theme: 'auto',
                         init() { this.load() },
                         load() {
                             let stored = null;
                             try { stored = localStorage.getItem('theme') } catch {}
                             this.apply(stored === 'light' || stored === 'dark' ? stored : 'auto');
                         },
                         apply(theme) {
                             this.theme = theme;
                             applyTheme(theme);
                         },
                         pick(theme) {
                             this.apply(theme);
                             try { theme === 'auto' ? localStorage.removeItem('theme') : localStorage.setItem('theme', theme) } catch {}
                         },
                     }"
                     @storage.window="load()" @pageshow.window="load()">
                    <span id="theme-label">Theme</span>
                    <div role="radiogroup" aria-labelledby="theme-label" class="flex rounded-md bg-subtle p-0.5 text-xs">
                        @foreach(['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Auto'] as $value => $label)
                            <label @if($value === 'auto') title="Follow the system setting" @endif
                                   class="px-2.5 py-1.5 lg:py-1 rounded cursor-pointer text-ink-soft hover:text-ink has-checked:bg-raised has-checked:text-ink has-checked:font-semibold has-checked:shadow-sm has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-accent">
                                <input type="radio" name="theme" value="{{ $value }}" autocomplete="off" :checked="theme === '{{ $value }}'" @change="pick('{{ $value }}')" class="sr-only">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <p>
                Created by <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="https://mnapoli.fr">@mnapoli</a>, serverless with <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="https://bref.sh/" title="Serverless PHP applications">Bref</a>.
                Search by <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="https://www.algolia.com">Algolia</a>, avatars by GitHub and <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="https://gravatar.com">Gravatar</a>.
            </p>
            <p>
                <strong class="font-semibold text-ink-soft">About data:</strong> if you log in with GitHub, we store your GitHub ID, username, public profile (name, bio, company, location, website), the verified email addresses of your GitHub account, and which threads you have already read. No GitHub token is stored.
                Your addresses are used to show your GitHub avatar next to the emails you send to the mailing list and to list them on your public profile, which you can turn off in the settings. Your addresses are never shown, shared or sold.
            </p>
            <p>
                <strong class="font-semibold text-ink-soft">For AI agents:</strong> add <code class="font-mono text-xs">.md</code> to any thread URL to read it as Markdown (or send <code class="font-mono text-xs">Accept: text/markdown</code>),
                search with <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="/search.md?q=enum">/search.md?q=…</a>, list RFCs with <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="/rfc.md">/rfc.md</a>, or use the read-only <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="/api">JSON API</a>.
                Details in <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="/llms.txt">/llms.txt</a>.
            </p>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
