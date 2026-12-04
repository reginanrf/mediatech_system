@if($quotation->trashed() && $quotation->status === 'Draft')
    @can('quotations.restore')
        <form method="POST" action="{{ route('quotations.restore', $quotation) }}">
            @csrf
            <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Recover</button>
        </form>
    @endcan
@endif
