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
<form class="op-form" method="get"><label>Aksi<select name="action"><option value="">Semua aktivitas</option>@foreach($actions as $action)<option @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select></label><div><button>Terapkan</button> @can('audit.export')<button name="export" value="1">Export log</button>@endcan</div></form>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Entitas</th><th scope="col">ID</th><th scope="col">Deskripsi</th><th scope="col">Detail</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td>{{ $log->created_at }}</td>
            <td>{{ $log->name ?? 'Sistem' }}</td>
            <td>{{ $log->action }}</td>
            <td>{{ $log->entity_name }}</td>
            <td>{{ $log->entity_id }}</td>
            <td>{{ $log->description }}</td>
            <td><details><summary>Lihat</summary><strong>Sebelum</strong><pre>{{ $log->old_values }}</pre><strong>Sesudah</strong><pre>{{ $log->new_values }}</pre></details></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $logs->links() }}
</div>
@endsection
