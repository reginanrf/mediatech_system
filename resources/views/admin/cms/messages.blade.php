@extends('admin.layouts.layout')

@section('title', 'Pesan Masuk')

@php
    $canWriteCms = (bool) (auth()->user()?->can('cms.update'));
@endphp

@push('styles')
<style>
.cms-msg{--p:#0d21a1;color:#171717;font-family:Inter,ui-sans-serif,system-ui,sans-serif}
.cms-msg *{box-sizing:border-box}
.cms-msg .head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:20px}
.cms-msg h1{font-size:28px;font-weight:700;margin:0}
.cms-msg .sub{font-size:14px;color:#737373;margin:6px 0 0}
.cms-msg .btn{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border:1px solid #d4d4d4;border-radius:8px;background:#fff;color:#262626;text-decoration:none;font-size:13px;font-weight:600;cursor:pointer}
.cms-msg .btn.on{background:var(--p);border-color:var(--p);color:#fff}
.cms-msg .btn.danger{border-color:#fecdd3;background:#fff1f2;color:#be123c}
.cms-msg .tabs{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
.cms-msg .card{background:#fff;border:1px solid #e5e5e5;border-radius:12px;padding:18px 20px;margin-bottom:12px}
.cms-msg .card.unread{border-left:4px solid #eec643}
.cms-msg .row{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.cms-msg .name{font-weight:700}
.cms-msg .meta{font-size:12px;color:#737373;margin-top:2px}
.cms-msg .body{margin:12px 0;white-space:pre-wrap;overflow-wrap:anywhere;font-size:14px;line-height:1.6}
.cms-msg .acts{display:flex;gap:8px;flex-wrap:wrap}
.cms-msg .acts form{margin:0}
.cms-msg .pill{display:inline-block;padding:2px 8px;border-radius:999px;background:#fefce8;color:#a65f00;font-size:11px;font-weight:600;margin-left:8px}
.cms-msg .empty{padding:48px 20px;text-align:center;color:#737373;background:#fff;border:1px dashed #d4d4d4;border-radius:12px}
.cms-msg .flash{margin-bottom:16px;padding:12px 14px;border-radius:8px;font-size:13px}
.cms-msg .ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
</style>
@endpush

@section('content')
<div class="cms-msg">
    <div class="head">
        <div>
            <h1>Pesan Masuk</h1>
            <p class="sub">Pesan dari formulir “Hubungi kami” pada website. {{ $unreadCount }} belum dibaca dari {{ $totalCount }} pesan.</p>
        </div>
        <a href="{{ route('cms.pages.index') }}" class="btn">← Kembali ke CMS</a>
    </div>

    @if(session('success'))<div class="flash ok" role="status">{{ session('success') }}</div>@endif

    <div class="tabs">
        <a href="{{ route('cms.messages.index') }}" class="btn {{ $filter === 'all' ? 'on' : '' }}">Semua</a>
        <a href="{{ route('cms.messages.index', ['status' => 'unread']) }}" class="btn {{ $filter === 'unread' ? 'on' : '' }}">Belum dibaca</a>
    </div>

    @forelse($messages as $message)
        <article class="card {{ $message->is_read ? '' : 'unread' }}">
            <div class="row">
                <div>
                    <span class="name">{{ $message->name }}</span>@if(!$message->is_read)<span class="pill">Baru</span>@endif
                    <div class="meta">
                        <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
                        @if($message->phone) · {{ $message->phone }} @endif
                    </div>
                </div>
                <div class="meta">{{ $message->created_at?->format('d M Y, H:i') }}</div>
            </div>
            <div class="body">{{ $message->message }}</div>
            <div class="acts">
                <a class="btn" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: pesan website Anda') }}">Balas lewat email</a>
                @if($canWriteCms)
                    <form method="POST" action="{{ route('cms.messages.read', $message->message_id) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn">{{ $message->is_read ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' }}</button>
                    </form>
                    <form method="POST" action="{{ route('cms.messages.destroy', $message->message_id) }}" onsubmit="return confirm('Hapus pesan ini secara permanen?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn danger">Hapus</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="empty">{{ $filter === 'unread' ? 'Tidak ada pesan yang belum dibaca.' : 'Belum ada pesan masuk.' }}</div>
    @endforelse

    <div style="margin-top:16px">{{ $messages->links() }}</div>
</div>
@endsection
