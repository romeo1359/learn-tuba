@extends('layouts.admin')

@section('title', 'کدهای بازیابی | آکادمی طوبا')

@section('content')
<section class="mx-auto max-w-2xl rounded-3xl border border-amber-300 bg-white p-6 sm:p-9">
    <p class="text-sm font-bold text-honey">این کدها فقط یک‌بار نمایش داده می‌شوند</p><h1 class="mt-2 text-2xl font-bold text-cocoa">کدهای بازیابی را امن نگه دارید</h1>
    <p class="mt-3 text-sm leading-7 text-ink/70">هر کد فقط یک‌بار قابل استفاده است. آن‌ها را در محل امنی نگه دارید؛ صفحه را ببندید تا دیگر نمایش داده نشوند.</p>
    <ul class="mt-6 grid grid-cols-2 gap-3 rounded-2xl bg-cream p-4 sm:grid-cols-3">@foreach($codes as $code)<li><code class="block rounded-lg bg-white px-3 py-2 text-center font-bold tracking-wider" dir="ltr">{{ $code }}</code></li>@endforeach</ul>
    <a href="{{ route('admin.dashboard') }}" class="mt-6 inline-flex min-h-12 items-center rounded-xl bg-cocoa px-5 font-bold text-white">رفتن به پیشخوان</a>
</section>
@endsection
