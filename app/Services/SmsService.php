<?php

namespace App\Services;

use Twilio\Rest\Client as TwilioClient;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private ?TwilioClient $client = null;
    private string $fromNumber;

    public function __construct()
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $this->fromNumber = config('services.twilio.from_number');

        if ($sid && $token) {
            $this->client = new TwilioClient($sid, $token);
        }
    }

    public function send(string $to, string $message): bool
    {
        $to = $this->formatNumber($to);

        Log::info("[Twilio WHATSAPP] Sending to: $to, From: $this->fromNumber");

        if (!$this->client) {
            Log::info("[WHATSAPP SIMULATION] To: $to | Message: $message");
            return true;
        }

        try {
            $result = $this->client->messages->create('whatsapp:'.$to, [
                'from' => 'whatsapp:'.$this->fromNumber,
                'body' => $message,
            ]);
            Log::info("[Twilio WHATSAPP] Success - SID: " . $result->sid . " | Status: " . $result->status);
            return true;
        } catch (\Exception $e) {
            Log::error("Twilio WHATSAPP failed: " . $e->getMessage() . " | Code: " . ($e->getCode() ?? 'no code'));
            return false;
        }
    }

    public function sendOtp(string $phone, string $code): bool
    {
        $message = "Kode verifikasi LibraSix: $code. Berlaku 10 menit. Jangan bagikan kode ini.";
        return $this->send($phone, $message);
    }

    private function formatNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        if (!str_starts_with($phone, '62')) {
            $phone = '62' . $phone;
        }

        $formatted = '+' . $phone;
        Log::info("[Twilio WHATSAPP] Formatted number: $formatted");
        return $formatted;
    }
}
