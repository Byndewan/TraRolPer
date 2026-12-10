<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\MessageComment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Bentuk data pesan obrolan untuk tampilan & respons JSON (polling).
 * Teks pesan di-escape di server; klien hanya menyisipkan HTML hasil escape ini.
 */
class ChatPresenter
{
    /**
     * @param Collection<int, MessageComment> $comments
     * @param string $viewer 'User' atau 'Admin' (sisi yang sedang membuka obrolan)
     */
    public static function many(Collection $comments, string $viewer): array
    {
        $users = User::whereIn('id', $comments->where('type', 'User')->pluck('sender_id')->unique())->get(['id', 'name', 'photo'])->keyBy('id');
        $admins = Admin::whereIn('id', $comments->where('type', 'Admin')->pluck('sender_id')->unique())->get(['id', 'name', 'photo'])->keyBy('id');

        return $comments->map(function (MessageComment $c) use ($users, $admins, $viewer) {
            $sender = $c->type === 'User' ? $users->get($c->sender_id) : $admins->get($c->sender_id);
            $mine = $c->type === $viewer;
            $name = $sender->name ?? ($c->type === 'User' ? __('Pelanggan') : __('Admin'));

            return [
                'id' => $c->id,
                'mine' => $mine,
                'label' => $mine ? __('Anda') : ($c->type === 'Admin' ? $name . ' · ' . __('Admin') : $name),
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'avatar' => $sender && $sender->photo && is_file(public_path('uploads/' . $sender->photo)) ? asset('uploads/' . $sender->photo) : null,
                'html' => nl2br(e($c->comment)),
                'time' => $c->created_at?->translatedFormat('d M Y, H:i'),
            ];
        })->values()->all();
    }

    /** Kirim email notifikasi hanya bila sisi yang sama tidak mengirim pesan dalam 15 menit terakhir. */
    public static function shouldNotify(MessageComment $new): bool
    {
        return !MessageComment::where('message_id', $new->message_id)
            ->where('id', '<', $new->id)
            ->where('type', $new->type)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->exists();
    }
}
