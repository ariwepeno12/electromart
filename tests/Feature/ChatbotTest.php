<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_the_gemini_key_in_a_header_and_returns_the_answer(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'gemini-3.8-flash',
        ]);
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Coba lihat katalog kami.']]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('chatbot'), ['message' => 'Cari ponsel']);

        $response->assertOk()->assertJson(['message' => 'Coba lihat katalog kami.']);
        Http::assertSent(fn (ClientRequest $request) =>
            $request->hasHeader('x-goog-api-key', 'test-api-key')
            && str_contains($request->url(), '/models/gemini-3.8-flash:generateContent')
            && ! str_contains($request->url(), 'key=')
        );
    }

    public function test_it_returns_a_clear_error_when_gemini_connection_times_out(): void
    {
        config(['services.gemini.api_key' => 'test-api-key']);
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->postJson(route('chatbot'), ['message' => 'Cari ponsel'])
            ->assertStatus(503)
            ->assertJson(['message' => 'Koneksi ke layanan AI terputus atau terlalu lama. Silakan coba kembali.']);
    }

    public function test_it_returns_a_retry_message_when_gemini_is_overloaded(): void
    {
        config(['services.gemini.api_key' => 'test-api-key']);
        Http::fake(['*' => Http::response([
            'error' => ['status' => 'UNAVAILABLE'],
        ], 503)]);

        $this->postJson(route('chatbot'), ['message' => 'Cari ponsel'])
            ->assertStatus(503)
            ->assertJson(['message' => 'Layanan AI sedang ramai. Silakan coba kembali beberapa saat lagi.']);
    }

    public function test_chat_history_is_sent_as_an_ordered_json_list(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'gemini-3.5-flash',
        ]);
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Jawaban chatbot']]],
                ]],
            ]),
        ]);
        $sessionId = 'chatbot-history-session';
        ChatMessage::create(['session_id' => $sessionId, 'role' => 'user', 'message' => 'Pesan awal']);
        ChatMessage::create(['session_id' => $sessionId, 'role' => 'model', 'message' => 'Jawaban awal']);

        $this->withSession(['chat_session_id' => $sessionId])
            ->postJson(route('chatbot'), ['message' => 'Pesan berikutnya'])
            ->assertOk();

        Http::assertSent(function (ClientRequest $request) {
            $contents = $request->data()['contents'];

            return array_is_list($contents)
                && array_column($contents, 'role') === ['user', 'model', 'user']
                && $contents[0]['parts'][0]['text'] === 'Pesan awal'
                && $contents[1]['parts'][0]['text'] === 'Jawaban awal'
                && $contents[2]['parts'][0]['text'] === 'Pesan berikutnya';
        });
    }
}
