<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim pesan ke grup Telegram tim IT lewat Bot API.
 * Tidak melakukan apa-apa jika TELEGRAM_BOT_TOKEN atau TELEGRAM_CHAT_ID kosong.
 */
class TelegramNotifier
{
    public function isConfigured(): bool
    {
        return filled(config('services.telegram.bot_token')) && filled(config('services.telegram.chat_id'));
    }

    public function send(string $html): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->asForm()
                ->post(sprintf('https://api.telegram.org/bot%s/sendMessage', config('services.telegram.bot_token')), [
                    'chat_id' => config('services.telegram.chat_id'),
                    'text' => $html,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Telegram', ['error' => $e->getMessage()]);

            return false;
        }

        if ($response->failed()) {
            Log::warning('Telegram menolak notifikasi', ['status' => $response->status(), 'body' => $response->body()]);

            return false;
        }

        return true;
    }
}
