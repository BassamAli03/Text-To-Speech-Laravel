<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\TTSHistory;

class TTSController extends Controller
{
    public function translateAndSpeak(Request $request)
    {
        $text = $request->input('text');
        $languages = $request->input('languages', []);

        if (!$text || empty($languages)) {
            return response()->json(['error' => 'Please provide text and language.'], 400);
        }

        $translated = [];

        // Translate using MyMemory API
        foreach ($languages as $lang) {
            try {
                $translationResponse = Http::withoutVerifying()->get('https://api.mymemory.translated.net/get', [
                    'q' => $text,
                    'langpair' => "en|$lang",
                ]);

                $translatedText = $translationResponse['responseData']['translatedText'] ?? $text;
                $translated[$lang] = $translatedText;
            } catch (\Exception $e) {
                return response()->json(['error' => 'Translation failed.'], 500);
            }
        }

        // Generate speech for the first selected language
        $lang = $languages[0];
        $ttsResponse = Http::withoutVerifying()->get("https://translate.google.com/translate_tts", [
            'ie' => 'UTF-8',
            'q' => $translated[$lang],
            'tl' => $lang,
            'client' => 'tw-ob',
        ]);

        // Save MP3 locally
        $dir = public_path('tts');
        if (!file_exists($dir)) mkdir($dir, 0777, true);

        $fileName = 'tts_' . Str::random(10) . '.mp3';
        $filePath = $dir . '/' . $fileName;
        file_put_contents($filePath, $ttsResponse->body());
        $audioUrl = url('tts/' . $fileName);

        // Store in database
        TTSHistory::create([
            'input_text' => $text,
            'translated_text' => $translated[$lang],
            'language' => $lang,
            'audio_url' => $audioUrl,
        ]);

        return response()->json([
            'translated' => $translated,
            'audio_url' => $audioUrl,
        ]);
    }

    // Fetch translation history
    public function getHistory()
    {
        $history = TTSHistory::latest()->take(10)->get();
        return response()->json($history);
    }
}
