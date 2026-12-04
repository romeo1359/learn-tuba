<header class="sticky top-0 z-40 border-b border-cocoa/10 bg-cream/95 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ url('/') }}" class="flex items-center gap-3" aria-label="آکادمی نان و کیک طوبا، صفحهٔ اصلی">
            <span class="grid size-11 place-items-center rounded-2xl bg-cocoa text-xl text-cream">ط</span>
            <span class="leading-tight"><strong class="block text-base font-bold text-cocoa">آکادمی طوبا</strong><small class="text-xs text-cocoa/70">هنرِ پختن با عشق</small></span>
        </a>
        <nav class="hidden items-center gap-8 text-sm font-medium text-ink/80 md:flex" aria-label="ناوبری اصلی">
            <a class="transition hover:text-cocoa" href="#courses">دوره‌ها</a><a class="transition hover:text-cocoa" href="#story">داستان طوبا</a><a class="transition hover:text-cocoa" href="#newsletter">مجلهٔ شیرین</a>
        </nav>
        <div class="hidden items-center gap-3 md:flex">
            <a href="#courses" class="rounded-full bg-cocoa px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-cocoa/90">شروع یادگیری</a>
        </div>
        <button type="button" class="grid size-11 place-items-center rounded-xl border border-cocoa/15 text-cocoa md:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-label="باز کردن فهرست">
            <svg x-show="!open" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg x-show="open" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <nav x-show="open" x-cloak x-transition class="border-t border-cocoa/10 bg-cream px-4 py-3 md:hidden" aria-label="ناوبری موبایل">
        <a @click="open = false" class="block rounded-xl px-3 py-3" href="#courses">دوره‌ها</a><a @click="open = false" class="block rounded-xl px-3 py-3" href="#story">داستان طوبا</a><a @click="open = false" class="block rounded-xl px-3 py-3" href="#newsletter">مجلهٔ شیرین</a>
    </nav>
</header>
