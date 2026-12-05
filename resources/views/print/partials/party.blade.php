<section class="info">
    <h3>{{ $heading }}</h3>
    <strong>{{ $name ?: '—' }}</strong>
    @foreach(array_filter($details) as $detail)<div class="address">{{ $detail }}</div>@endforeach
</section>
