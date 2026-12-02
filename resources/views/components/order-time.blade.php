@props(['value'])

<time datetime="{{ $value->toIso8601String() }}">{{ $value->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>
