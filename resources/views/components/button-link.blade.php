@props(['href' => '#', 'variant' => 'primary'])
<a href="{{ $href }}" {{ $attributes->class([
    'inline-flex min-h-12 items-center justify-center rounded-full px-6 py-3 text-sm font-bold transition focus-visible:outline-offset-4',
    'bg-cocoa text-white hover:bg-cocoa/90' => $variant === 'primary',
    'border border-cocoa/20 bg-white/70 text-cocoa hover:bg-white' => $variant === 'secondary',
]) }}>{{ $slot }}</a>
