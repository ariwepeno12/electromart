<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ChatbotController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);
        $apiKey = config('services.gemini.api_key');
        abort_if(blank($apiKey), 503, 'Chatbot belum dikonfigurasi. Tambahkan GEMINI_API_KEY ke file .env.');

        $sessionId = $request->session()->get('chat_session_id');
        if (! $sessionId) {
            $sessionId = (string) Str::uuid();
            $request->session()->put('chat_session_id', $sessionId);
        }

        $recent = ChatMessage::where('session_id', $sessionId)
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();
        $products = Product::with('category')
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->latest()
            ->limit(20)
            ->get(['id', 'name', 'brand', 'condition', 'price', 'stock', 'category_id']);
        $catalog = $products->map(fn (Product $product) => sprintf(
            '%s | %s | %s | Rp %s | stok %d | %s',
            $product->name,
            $product->brand ?? 'Tanpa merek',
            $product->condition === 'new' ? 'Baru' : 'Bekas',
            number_format((float) $product->price, 0, ',', '.'),
            $product->stock,
            $product->category?->name ?? 'Elektronik',
        ))->implode("\n");

        $contents = $recent->map(fn (ChatMessage $message) => [
            'role' => $message->role,
            'parts' => [['text' => $message->message]],
        ])->all();
        $contents[] = ['role' => 'user', 'parts' => [['text' => $data['message']]]];

        $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
        $model = rawurlencode((string) config('services.gemini.model', 'gemini-3.5-flash'));
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout(20)
                ->post("{$baseUrl}/models/{$model}:generateContent", [
                    'system_instruction' => [
                        'parts' => [[
                            'text' => "Anda adalah asisten belanja ElectroMart. Jawab dalam Bahasa Indonesia dengan sopan dan ringkas. Rekomendasikan hanya barang dari katalog berikut dan jangan mengarang stok, harga, garansi, atau spesifikasi. Jika tidak ada produk yang cocok, katakan dengan jujur.\n\nKatalog:\n".$catalog,
                        ]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => ['temperature' => 0.5, 'maxOutputTokens' => 512],
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json(['message' => 'Koneksi ke layanan AI terputus atau terlalu lama. Silakan coba kembali.'], 503);
        }

        if (! $response->successful()) {
            $status = $response->status();
            $apiStatus = $response->json('error.status');
            report(new RuntimeException('Gemini API gagal merespons: HTTP '.$status.($apiStatus ? ' ('.$apiStatus.')' : '')));

            if (in_array($status, [429, 503], true)) {
                return response()->json(['message' => 'Layanan AI sedang ramai. Silakan coba kembali beberapa saat lagi.'], 503);
            }

            return response()->json(['message' => 'Asisten AI sedang mengalami gangguan. Silakan coba beberapa saat lagi.'], 502);
        }

        $answer = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($answer) || trim($answer) === '') {
            report(new RuntimeException('Gemini API mengembalikan jawaban kosong.'));

            return response()->json(['message' => 'Asisten AI belum dapat menjawab. Silakan coba kembali.'], 502);
        }

        ChatMessage::create([
            'user_id' => $request->user()?->id,
            'session_id' => $sessionId,
            'role' => 'user',
            'message' => $data['message'],
        ]);
        ChatMessage::create([
            'user_id' => $request->user()?->id,
            'session_id' => $sessionId,
            'role' => 'model',
            'message' => $answer,
        ]);

        return response()->json(['message' => $answer]);
    }
}
