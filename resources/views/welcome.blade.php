@extends('layouts.app')

@section('title', 'آکادمی نان و کیک طوبا | با عشق یاد بگیر')

@section('content')
<section class="overflow-hidden">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 md:grid-cols-[1.05fr_.95fr] md:py-24 lg:px-8">
        <div class="relative z-10">
            <span class="inline-flex items-center gap-2 rounded-full border border-honey/30 bg-white/70 px-4 py-2 text-xs font-semibold text-cocoa"><span class="size-2 rounded-full bg-honey"></span> آکادمی تخصصی نان و شیرینی</span>
            <h1 class="mt-6 max-w-2xl text-4xl leading-[1.45] font-bold tracking-tight text-cocoa sm:text-5xl lg:text-6xl">عطرِ یادگیری،<br><span class="text-honey">شیرینیِ مهارت</span></h1>
            <p class="mt-5 max-w-xl text-base leading-8 text-ink/70 sm:text-lg">قدم‌به‌قدم کنار هم نان و شیرینی می‌پزیم؛ با آموزش‌های روشن، تمرین‌های واقعی و حوصله‌ای به اندازهٔ یک خمیرِ خوب.</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row"><x-button-link href="#courses">دیدن دوره‌ها</x-button-link><x-button-link href="#story" variant="secondary">با طوبا آشنا شو</x-button-link></div>
            <div class="mt-10 flex items-center gap-4 border-t border-cocoa/10 pt-6 text-sm text-cocoa/70"><div class="flex -space-x-2 space-x-reverse"><span class="grid size-9 place-items-center rounded-full border-2 border-cream bg-rose">🍞</span><span class="grid size-9 place-items-center rounded-full border-2 border-cream bg-[#ead8b8]">🥐</span><span class="grid size-9 place-items-center rounded-full border-2 border-cream bg-[#e7c7bd]">🧁</span></div><p>برای هر کسی که دوست دارد<br class="sm:hidden"> چیزی خوشمزه خلق کند</p></div>
        </div>
        <div class="relative mx-auto w-full max-w-xl">
            <div class="absolute -inset-4 rotate-3 rounded-[2rem] bg-rose/70 sm:-inset-6"></div>
            <div class="relative grid aspect-[4/3] place-items-center overflow-hidden rounded-[1.6rem] border border-white/80 bg-gradient-to-br from-[#f3dfc5] via-[#f7e9d8] to-[#e9c8b7] shadow-xl shadow-cocoa/10">
                <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(#8c6247 1px, transparent 1px); background-size: 22px 22px"></div>
                <div class="relative text-center"><div class="text-8xl drop-shadow-sm sm:text-9xl" aria-hidden="true">🥐</div><p class="mt-4 rounded-full bg-white/75 px-5 py-2 text-sm font-semibold text-cocoa shadow-sm">از آشپزخانهٔ طوبا، با عشق</p></div>
                <span class="absolute right-4 top-4 rounded-2xl bg-white/85 px-4 py-3 text-xs font-bold text-cocoa shadow-sm sm:right-6 sm:top-6">تازه از فر بیرون آمده ✨</span>
                <span class="absolute bottom-4 left-4 rounded-2xl bg-cocoa px-4 py-3 text-xs font-bold text-white shadow-sm sm:bottom-6 sm:left-6">یادگیری، لقمه‌لقمه</span>
            </div>
        </div>
    </div>
</section>

<section id="courses" class="bg-white/65 py-14 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-sm font-bold text-honey">از کجا شروع کنیم؟</p><h2 class="mt-2 text-2xl font-bold text-cocoa sm:text-3xl">یک مسیر خوش‌عطر برای تو</h2></div><p class="max-w-md text-sm leading-7 text-ink/65">چه اولین بارت باشد و چه بخواهی فوت‌وفن‌های تازه یاد بگیری، اینجا جای تجربه‌کردن است.</p></div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([['🍞', 'نان‌های خانگی', 'از خمیر ساده تا نان‌های خوش‌عطرِ سفره'], ['🍰', 'شیرینی و کیک', 'بافت لطیف، طعم متعادل و تزیین دوست‌داشتنی'], ['🥧', 'دستورهای فصل', 'با مواد در دسترس، برای روزهای معمولی و جشن‌ها']] as [$icon, $title, $description])
                <article class="rounded-3xl border border-cocoa/10 bg-cream p-6 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-cocoa/5"><span class="grid size-12 place-items-center rounded-2xl bg-rose/60 text-2xl">{{ $icon }}</span><h3 class="mt-5 text-lg font-bold text-cocoa">{{ $title }}</h3><p class="mt-2 text-sm leading-7 text-ink/65">{{ $description }}</p><a href="#newsletter" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-cocoa">به‌زودی در آکادمی <span aria-hidden="true">←</span></a></article>
            @endforeach
        </div>
    </div>
</section>

<section id="story" class="mx-auto grid max-w-7xl gap-6 px-4 py-14 sm:px-6 sm:py-20 md:grid-cols-2 lg:px-8">
    <div class="rounded-3xl bg-cocoa p-7 text-cream sm:p-10"><p class="text-sm font-semibold text-[#e5c28d]">قصهٔ یک آشپزخانه</p><h2 class="mt-3 text-2xl leading-relaxed font-bold sm:text-3xl">هر دستور خوب، با یک سؤال شروع می‌شود.</h2><p class="mt-4 leading-8 text-white/75">چرا این خمیر ور نیامد؟ چطور می‌شود با خیال راحت دوباره امتحان کرد؟ در طوبا، یادگیری از همین کنجکاوی‌های کوچک جان می‌گیرد.</p></div>
    <div id="newsletter" class="rounded-3xl border border-honey/20 bg-[#f7ead7] p-7 sm:p-10"><span class="text-3xl" aria-hidden="true">✉️</span><h2 class="mt-4 text-xl font-bold text-cocoa">یادداشت‌های شیرین در راه‌اند</h2><p class="mt-3 leading-7 text-ink/70">به‌زودی دستورها و نکته‌های تازهٔ آشپزخانه را همین‌جا با هم می‌خوانیم.</p><span class="mt-5 inline-flex rounded-full bg-white/70 px-4 py-2 text-xs font-semibold text-cocoa">مجلهٔ طوبا به‌زودی</span></div>
</section>
@endsection
