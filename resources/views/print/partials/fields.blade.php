@foreach($fields as $label => $value)
    <div class="pair"><span>{{ $label }}</span><b>{{ $value ?? '—' }}</b></div>
@endforeach
