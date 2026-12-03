<?php

namespace App\Http\Controllers\Admin;

use App\Models\CMS\ContactMessage;
use Illuminate\Http\Request;

/** Kotak masuk pesan dari formulir "Hubungi kami" pada website. */
class CmsMessageController
{
    public function index(Request $request)
    {
        $filter = $request->query('status') === 'unread' ? 'unread' : 'all';

        $messages = ContactMessage::query()
            ->when($filter === 'unread', fn ($query) => $query->unread())
            ->orderByDesc('created_at')
            ->orderByDesc('message_id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.cms.messages', [
            'messages'    => $messages,
            'filter'      => $filter,
            'unreadCount' => ContactMessage::unread()->count(),
            'totalCount'  => ContactMessage::count(),
        ]);
    }

    /** Tandai sudah dibaca / belum dibaca. */
    public function toggleRead(int $id)
    {
        $message = ContactMessage::findOrFail($id);
        $nowRead = !$message->is_read;

        $message->update([
            'is_read' => $nowRead,
            'read_at' => $nowRead ? now() : null,
            'read_by' => $nowRead ? auth()->id() : null,
        ]);

        return back()->with('success', $nowRead ? 'Pesan ditandai sudah dibaca.' : 'Pesan ditandai belum dibaca.');
    }

    public function destroy(int $id)
    {
        ContactMessage::findOrFail($id)->delete();

        return back()->with('success', 'Pesan berhasil dihapus.');
    }
}
