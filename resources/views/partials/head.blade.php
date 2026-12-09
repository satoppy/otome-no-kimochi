@foreach ([16, 32, 48, 64, 512] as $size)
<link rel="icon" type="image/png" sizes="{{ $size }}x{{ $size }}" href="/images/{{ $size }}x{{ $size }}.png">
@endforeach
<link rel="apple-touch-icon" href="/images/512x512.png">
<link rel="stylesheet" href="/style.css?v=20261209">
