@props(['href', 'icon', 'active' => false, 'count' => 0])
<a href="{{ $href }}" @if($active) aria-current="page" @endif class="side-link">
    <x-icon :name="$icon" />
    <span>{{ $slot }}</span>
    @if($count > 0)<span class="count" aria-label="{{ $count }} non lues">{{ $count }}</span>@endif
</a>
