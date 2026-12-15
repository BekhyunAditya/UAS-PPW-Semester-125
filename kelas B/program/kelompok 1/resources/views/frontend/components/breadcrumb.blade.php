<p class="breadcrumb">
    @foreach ($links as $link)
        <a class="breadcrumb-link" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
        <span>/</span>
    @endforeach
    <span class="current">{{ $current }}</span>
</p>
