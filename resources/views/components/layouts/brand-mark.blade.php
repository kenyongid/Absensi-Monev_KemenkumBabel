@props(['size' => 72, 'alt' => ''])

<img src="{{ asset('parai-pengayoman.svg') }}?v={{ filemtime(public_path('parai-pengayoman.svg')) }}"
    width="{{ $size }}" height="{{ $size }}" alt="{{ $alt }}" {{ $attributes }}>
