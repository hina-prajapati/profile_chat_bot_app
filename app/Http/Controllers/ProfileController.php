<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProfileController
{
    public function handle($chatId, $fileId)
    {
        $filename = $this->downloadAndSaveProfilePhoto($chatId, $fileId);

        if (!$filename) {
            return [
                'text' => "❌ Failed to save profile picture. Please try again."
            ];
        }

        // Update user record
        $user = User::where('chat_id', $chatId)->first();
        if ($user) {
            $user->update(['profile_pic' => $filename]);
        }

        // return [
        //     'text' => __('messages.thanks_profile_pic')
        // ];
    }

    private function downloadAndSaveProfilePhoto($chatId, $fileId)
    {
        $token = env('TELEGRAM_BOT_TOKEN');

        // Get file info from Telegram
        $fileInfoUrl = "https://api.telegram.org/bot{$token}/getFile?file_id={$fileId}";
        $fileResponse = Http::get($fileInfoUrl);

        if (!$fileResponse->ok()) {
            Log::error("❌ Failed to get file info", ['response' => $fileResponse->body()]);
            return null;
        }

        $filePath = $fileResponse->json()['result']['file_path'];
        $fileUrl  = "https://api.telegram.org/file/bot{$token}/{$filePath}";

        $fileContent = file_get_contents($fileUrl);
        if (!$fileContent) {
            Log::error("❌ Failed to download file", ['url' => $fileUrl]);
            return null;
        }

        // Save in public/uploads/profiles
        $destination = public_path('uploads/profiles');
        if (!file_exists($destination)) {
            mkdir($destination, 0755, true);
        }

        $filename = 'profile_' . $chatId . '_' . time() . '.jpg';
        file_put_contents("{$destination}/{$filename}", $fileContent);

        return $filename;
    }
}
