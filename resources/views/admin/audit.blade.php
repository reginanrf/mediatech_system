@extends('admin.layouts.layout')

@section('title', 'Audit Log')
@section('page_title', 'Audit Log')
@section('page_breadcrumb', 'Governance')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="mb-2 text-xs font-bold text-primary-600">Governance</p>
        <h1 class="ui-page-title">Audit Log</h1>
            <p class="mt-1.5 max-w-3xl text-xs leading-relaxed text-neutral-500">Jejak aktivitas penting untuk transparansi dan penelusuran perubahan data.</p>
    </header>
<form class="flex flex-wrap items-end gap-2" method="get">
    <label class="text-[11px] font-bold text-neutral-600">Aksi
        <select name="action" class="mt-1 block h-9 rounded-lg border border-neutral-200 bg-white px-3 text-[12px] font-normal">
            <option value="">Semua aktivitas</option>
            @foreach($actions as $action)<option @selected(request('action') === $action)>{{ $action }}</option>@endforeach
        </select>
    </label>
    <button class="h-9 rounded-lg bg-[#0d21a1] px-3 text-[12px] font-semibold text-white hover:bg-[#091772]">Terapkan</button>
    @can('audit.export')<button name="export" value="1" class="h-9 rounded-lg border border-neutral-200 bg-white px-3 text-[12px] font-semibold text-neutral-700">Export log</button>@endcan
</form>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white">
    <table class="w-full min-w-[880px] border-collapse text-left text-[12px]">
        <thead><tr class="bg-neutral-50">
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">Waktu</th>
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">Pengguna</th>
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">Aktivitas</th>
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">Entitas</th>
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">ID</th>
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">Deskripsi</th>
            <th class="border-b border-neutral-200 px-4 py-3 text-[11px] font-bold text-neutral-500">Aksi</th>
        </tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr class="hover:bg-neutral-50">
                <td class="border-b border-neutral-100 px-4 py-3 whitespace-nowrap">{{ $log->created_at }}</td>
                <td class="border-b border-neutral-100 px-4 py-3">{{ $log->name ?? 'Sistem' }}</td>
                <td class="border-b border-neutral-100 px-4 py-3">{{ $log->action }}</td>
                <td class="border-b border-neutral-100 px-4 py-3">{{ $log->entity_name }}</td>
                <td class="border-b border-neutral-100 px-4 py-3">{{ $log->entity_id }}</td>
                <td class="border-b border-neutral-100 px-4 py-3 max-w-[280px] truncate">{{ $log->description }}</td>
                <td class="border-b border-neutral-100 px-4 py-3">
                    <button type="button" class="text-[12px] font-semibold text-primary-600 hover:underline" data-audit-open><svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>Lihat detail</button>
                    <div hidden data-audit-body>
                        <p class="text-[11px] font-bold text-neutral-500">Sebelum</p>
                        <pre class="mt-1 max-h-48 overflow-auto rounded-lg bg-neutral-50 p-3 text-[11px] whitespace-pre-wrap">{{ $log->old_values }}</pre>
                        <p class="mt-3 text-[11px] font-bold text-neutral-500">Sesudah</p>
                        <pre class="mt-1 max-h-48 overflow-auto rounded-lg bg-neutral-50 p-3 text-[11px] whitespace-pre-wrap">{{ $log->new_values }}</pre>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-10 text-center text-neutral-500">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links() }}
<dialog id="audit-detail-dialog" class="ui-dialog">
    <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
        <h2 class="text-[15px] font-bold">Detail audit log</h2>
        <button type="button" class="rounded-lg bg-neutral-100 px-3 py-1.5 text-[12px] font-semibold" data-audit-close>Tutup</button>
    </div>
    <div id="audit-detail-body" class="max-h-[70vh] overflow-auto px-5 py-4"></div>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('audit-detail-dialog');
        const body = document.getElementById('audit-detail-body');
        document.querySelectorAll('[data-audit-open]').forEach((button) => button.addEventListener('click', () => {
            body.innerHTML = button.parentElement.querySelector('[data-audit-body]')?.innerHTML || '';
            dialog.showModal();
        }));
        dialog.querySelector('[data-audit-close]')?.addEventListener('click', () => dialog.close());
    })();
</script>
</div>
@endsection
