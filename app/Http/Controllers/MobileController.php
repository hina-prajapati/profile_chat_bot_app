<?php


namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Log;

// class MobileController
// {
//     public function handle($chatId, $text)
//     {
//         $text = trim(str_replace(' ', '', $text));

//         // ✅ Validate phone
//         if (!preg_match('/^[6-9]\d{9}$/', $text)) {
//             return [
//                 'text' => __('messages.invalid_mobile'),
//                 'halt_flow' => true
//             ];
//         }

//         // ✅ Fetch user from DB
//         $user = User::where('phone', $text)->first();

//         if ($user) {
//               if (!$user->chat_id) {
//                 $user->update(['chat_id' => $chatId]);
//             }

//             $message = "✅ Phone verified!\n";
//             $message .= "👤 Name: {$user->name}\n";
//             $message .= "🔑 Mem ID: {$user->mem_id}\n";
//             // $message .= "🏡 Native Place: {$user->native_place}";

//             return [
//                 'text' => $message
//             ];
//         }

//         return [
//             'text' => __('messages.not_found')
//         ];
//     }
// }
use App\Imports\MembersImport;
use Maatwebsite\Excel\Facades\Excel;

class MobileController
{
    public function handle($chatId, $text)
    {
        $text = trim(str_replace(' ', '', $text));

        // ✅ Validate phone
        if (!preg_match('/^[6-9]\d{9}$/', $text)) {
            return [
                'text' => __('messages.invalid_mobile'),
                'halt_flow' => true
            ];
        }

        // ✅ Import Excel
        $import = new MembersImport();
        $path = public_path('images/fake_members.xlsx');

        if (!file_exists($path)) {
            Log::error("Excel file not found at: " . $path);
            return ['text' => '❌ Excel file not found. Please check the path.'];
        }

        Excel::import($import, $path);

        foreach ($import->rows as $index => $row) {
            if ($index === 0) continue;

            $phoneFromExcel = preg_replace('/\D/', '', (string) $row[3]);
            $inputPhone = preg_replace('/\D/', '', (string) $text);

            Log::info("Matching phone: row={$phoneFromExcel}, input={$inputPhone}");

            if ($phoneFromExcel === $inputPhone) {
                $name = $row[0];
                $memId = $row[1];
                $nativePlace = $row[2];
                $phone = $row[3];

                // ✅ Save to DB if not already saved
                $user = User::firstOrCreate(
                    ['chat_id' => $chatId],
                    [
                        'name'         => $name,
                        'mem_id'       => $memId,
                        'native_place' => $nativePlace,
                        'phone' => $phone,
                    ]
                );

                $message = "✅ Phone verified!\n";
                $message .= "👤 Name: {$name}\n";
                $message .= "🔑 Mem ID: {$memId}\n";
                $message .= "🔑 Mem ID: {$nativePlace}\n";

                return ['text' => $message];
            }
        }
        return [
            'text' => '❌ Phone number not found in our records.'
        ];
    }
}
