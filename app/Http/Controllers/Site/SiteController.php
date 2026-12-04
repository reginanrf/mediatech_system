<?php

namespace App\Http\Controllers\Site;

use App\Models\CMS\ContactMessage;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Website company profile (publik). Seluruh konten disediakan oleh View composer
 * (AppServiceProvider -> CmsContentService), jadi controller ini tipis.
 */
class SiteController
{
    public function home()
    {
        return view('public.home');
    }

    /**
     * Formulir "Hubungi kami": simpan ke database (agar tidak ada pesan hilang),
     * lalu teruskan ke email kantor yang diatur di CMS (Kontak & footer).
     */
    public function sendMessage(Request $request, CmsContentService $cms)
    {
        // Honeypot: kolom ini tersembunyi bagi manusia. Bot yang mengisinya
        // diberi respons "berhasil" tanpa menyimpan apa pun.
        if (filled($request->input('company_website'))) {
            return back()->with('contact_status', 'Terima kasih, pesan Anda sudah kami terima.')->withFragment('kontak');
        }

        $validator = Validator::make($request->all(), [
            'name'    => ['required', 'string', 'max:120'],
            'email'   => ['required', 'email:rfc', 'max:191'],
            'phone'   => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-.\s]*$/'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'name.required'    => 'Nama wajib diisi.',
            'name.max'         => 'Nama maksimal 120 karakter.',
            'email.required'   => 'Email wajib diisi.',
            'email.email'      => 'Format email tidak valid. Contoh: nama@perusahaan.com.',
            'email.max'        => 'Email maksimal 191 karakter.',
            'phone.regex'      => 'Nomor telepon hanya boleh berisi angka dan tanda + - ( ).',
            'message.required' => 'Pesan wajib diisi.',
            'message.min'      => 'Pesan terlalu singkat (minimal 10 karakter).',
            'message.max'      => 'Pesan maksimal 3000 karakter.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator, 'contact')->withInput()->withFragment('kontak');
        }

        $data = $validator->validated();

        $message = ContactMessage::create([
            'name'       => trim(strip_tags($data['name'])),
            'email'      => trim($data['email']),
            'phone'      => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'message'    => trim(strip_tags($data['message'])),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'is_read'    => false,
            'created_at' => now(),
        ]);

        $this->notifyOffice($message, $cms);

        return back()->with('contact_status', 'Terima kasih, pesan Anda sudah kami terima. Tim kami akan segera menghubungi Anda.')
            ->withFragment('kontak');
    }

    /** Kirim salinan ke email kantor; kegagalan email tidak boleh menggagalkan pengiriman pesan. */
    private function notifyOffice(ContactMessage $message, CmsContentService $cms): void
    {
        $to = $cms->all()['contact']['email'] ?? null;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $to = config('mail.from.address');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $body = "Pesan baru dari website\n\n"
            . 'Nama    : ' . $message->name . "\n"
            . 'Email   : ' . $message->email . "\n"
            . 'Telepon : ' . ($message->phone ?: '-') . "\n\n"
            . $message->message . "\n";

        try {
            Mail::raw($body, function ($mail) use ($to, $message) {
                $mail->to($to)
                    ->replyTo($message->email, $message->name)
                    ->subject('Pesan website dari ' . Str::limit(preg_replace('/\s+/', ' ', $message->name), 60, ''));
            });
        } catch (\Throwable $e) {
            Log::warning('Email notifikasi pesan website gagal dikirim.', [
                'message_id' => $message->message_id,
                'error'      => $e->getMessage(),
            ]);
        }
    }
}
