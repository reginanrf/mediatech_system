<section class="summary">
    <div class="notes"><h3>{{ $noteTitle }}</h3><p>{{ $note ?: '—' }}</p></div>
    <div class="totals">
        @foreach($totals as $label => $value)<div><span>{{ $label }}</span><b>{{ $value }}</b></div>@endforeach
        <div class="total-final"><strong>{{ $totalTitle }}</strong><b>{{ $total }}</b></div>
    </div>
</section>
