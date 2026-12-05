@extends('admin.layouts.layout')

@section('title', 'Registrasi Customer PO')
@section('page_title', 'Registrasi Customer PO')
@section('page_breadcrumb', 'Sales')

@section('content')
<div class="operations-page mx-auto max-w-3xl space-y-5">
    <a class="text-sm font-semibold text-primary-600" href="{{ route('customer-pos.index') }}">← Customer PO</a>
    <form method="post" action="{{ route('customer-pos.store') }}" enctype="multipart/form-data" class="op-form">
            @csrf
            <h2 class="text-lg font-bold text-neutral-900">Registrasi Customer PO</h2>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-quotation">Quotation (Approved) *</label>
                <select id="cpo-quotation" name="quotation_id" required class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
                    <option value="">— Pilih quotation —</option>
                    @foreach($eligible as $q)
                        <option value="{{ $q->quotation_id }}" @selected(old('quotation_id') == $q->quotation_id)>{{ $q->quotation_number }} — {{ $q->bill_to_name_snapshot }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-number">No. Customer PO *</label>
                <input id="cpo-number" name="po_number" required maxlength="120" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" value="{{ old('po_number') }}">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-date">Tanggal diterima *</label>
                <input id="cpo-date" name="received_date" type="date" required  class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" value="{{ old('received_date', now()->toDateString()) }}">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-file">Lampiran dokumen PO * (PDF/JPG/PNG, maks 5 MB)</label>
                <input id="cpo-file" name="attachment" type="file" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-notes">Catatan</label>
                <textarea id="cpo-notes" name="notes" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('customer-pos.index') }}" class="rounded-lg bg-neutral-100 px-4 py-2 text-sm font-semibold">Batal</a>
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">Simpan</button>
            </div>
        </form>
</div>
@endsection
