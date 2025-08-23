<?php

namespace App\Http\Controllers;

use App\Models\BotUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\MobileController;
use App\Http\Controllers\ProfileController;

class BotController extends Controller
{
    private $token;

    public function __construct()
    {
        $this->token = env('TELEGRAM_BOT_TOKEN'); // put in .env
    }

    // public function webhook(Request $request)
    // {
    //     try {
    //         $data = $request->all();
    //         Log::info('Webhook hit:', $data);

    //         $chatId = $data['message']['chat']['id'] ?? null;
    //         $text = $data['message']['text'] ?? null;

    //         if (!$chatId) {
    //             Log::warning('No chat_id in payload', $data);
    //             return response()->json(['status' => 'no chat_id']);
    //         }

    //         // Step 1: If user sends "/start" → send welcome message + ask phone
    //         if ($text === "/start") {
    //             $this->sendMessage($chatId, "👋 Welcome! Please enter your phone number to continue.");
    //             return response()->json(['status' => 'ok']);
    //         }

    //          // ❌ If user types anything else BEFORE /start
    //         if (!preg_match('/^\d{10}$/', $text)) {
    //             $this->sendMessage($chatId, "⚠️ Please type /start to begin.");
    //             return response()->json(['status' => 'ok']);
    //         }

    //         // Step 2: Validate phone (only digits, 10 numbers example)
    //         if (preg_match('/^\d{10}$/', $text)) {
    //             $user = DB::table('users')->where('phone', $text)->first();

    //             if ($user) {
    //                 $message = "✅ Phone verified!\n";
    //                 $message .= "👤 Name: {$user->name}\n";
    //                 $message .= "🔑 Mem ID: {$user->mem_id}\n"; // <-- new field
    //                 $message .= "🏡 Native Place: {$user->native_place}"; // <-- new field

    //                 $this->sendMessage($chatId, $message);
    //             } else {
    //                 $this->sendMessage($chatId, "❌ Phone number not found in our records.");
    //             }
    //         } else {
    //             // Any random text (not phone) after start
    //             $this->sendMessage($chatId, "📞 Please enter a valid 10-digit phone number.");
    //         }
    //     } catch (\Exception $e) {
    //         Log::error('Webhook Exception: ' . $e->getMessage(), [
    //             'trace' => $e->getTraceAsString()
    //         ]);
    //         return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
    //     }

    //     return response()->json(['status' => 'ok']);
    // }
    // public function webhook(Request $request)
    // {
    //     try {
    //         $data = $request->all();
    //         Log::info('Webhook hit:', $data);

    //         $chatId = $data['message']['chat']['id'] ?? null;
    //         $text = $data['message']['text'] ?? null;

    //         if (!$chatId) {
    //             return response()->json(['status' => 'no chat_id']);
    //         }

    //         // ✅ Step 1: /start → welcome message
    //         if ($text === "/start") {
    //             $this->sendMessage($chatId, __('messages.registration_welcome'));
    //             return response()->json(['status' => 'ok']);
    //         }

    //         // ✅ Step 2: Handle mobile number
    //         $mobileController = new MobileController();
    //         $result = $mobileController->handle($chatId, $text);

    //         if (isset($result['text'])) {
    //             $this->sendMessage($chatId, $result['text']);
    //         }

    //         return response()->json(['status' => 'ok']);
    //     } catch (\Exception $e) {
    //         Log::error('Webhook Exception: ' . $e->getMessage(), [
    //             'trace' => $e->getTraceAsString()
    //         ]);
    //         return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
    //     }
    // }

    public function webhook(Request $request)
    {
        try {
            $data = $request->all();
            $chatId = $data['message']['chat']['id'] ?? null;
            $text   = $data['message']['text'] ?? null;

            if (!$chatId) {
                return response()->json(['status' => 'no chat_id']);
            }

            // Step 1: /start → welcome + ask phone
            if ($text === "/start") {
                $welcomeMessage = "💖 *Welcome to App!* 💖\n\nLet's get started with your registration!";
                $phoneQuestion = "📞 Please enter your 10-digit phone number to continue.";

                $this->sendMessage($chatId, $welcomeMessage);
                $this->sendMessage($chatId, $phoneQuestion);
                return response()->json(['status' => 'ok']);
            }

            // Step 2: If user sends phone (only if not already registered)
            if ($text) {
                // ✅ check if chat_id is already linked → skip phone validation
                $existingUser = \App\Models\User::where('chat_id', $chatId)->first();
                if ($existingUser) {
                    // Already registered → ignore phone check
                    $this->sendMessage($chatId, "✅ You are already registered. Type /start to restart.");
                    return response()->json(['status' => 'ok']);
                }

                // ❌ Not a valid phone → force retry
                if (!preg_match('/^[6-9]\d{9}$/', $text)) {
                    $this->sendMessage(
                        $chatId,
                        "❌ Invalid phone number. Please enter a *valid 10-digit mobile number* starting with 6-9."
                    );
                    return response()->json(['status' => 'ok']);
                }

                // ✅ If valid → check DB
                $mobileController = new \App\Http\Controllers\MobileController();
                $result = $mobileController->handle($chatId, $text);

                if (isset($result['text'])) {
                    $this->sendMessage($chatId, $result['text']);

                    // Ask for profile picture if phone verified
                    if (strpos($result['text'], 'Phone verified') !== false) {
                        $askProfilePic = "🖼️ Please upload your *profile picture*.";
                        $this->sendMessage($chatId, $askProfilePic);
                    }
                }
                return response()->json(['status' => 'ok']);
            }

            // Step 3: If user uploads profile photo
            $photoFileId = $data['message']['photo'][0]['file_id'] ?? null;
            if ($photoFileId) {
                $profileController = new \App\Http\Controllers\ProfileController();
                $result = $profileController->handle($chatId, $photoFileId);

                if (isset($result['text'])) {
                    $this->sendMessage($chatId, $result['text']);
                }

                $completionMessage = "🎉 Registration complete!";
                $this->sendMessage($chatId, $completionMessage);

                return response()->json(['status' => 'ok']);
            }

            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            Log::error('Webhook Exception: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }




    private function sendMessage($chatId, $text)
    {
        try {
            $url = "https://api.telegram.org/bot{$this->token}/sendMessage";
            $response = Http::post($url, [
                'chat_id' => $chatId,
                'text' => $text
            ]);

            Log::info('Send message response', ['body' => $response->body()]);
        } catch (\Exception $e) {
            Log::error('SendMessage Exception: ' . $e->getMessage());
        }
    }
}
