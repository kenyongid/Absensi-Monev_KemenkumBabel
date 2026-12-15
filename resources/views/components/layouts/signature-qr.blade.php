@props(['url', 'svg'])

@if($url && $svg)
    <a href="{{ $url }}" class="document-signature-link">
        <span aria-hidden="true">{!! $svg !!}</span>
        <span>Pindai QR tanda tangan</span>
    </a>
@endif
