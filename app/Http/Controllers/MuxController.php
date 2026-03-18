<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class MuxController extends Controller
{
    public function index(): View
    {
        return $this->renderControlPanel();
    }

    public function showPlayback(string $playbackId): View
    {
        return $this->renderControlPanel([
            'playback_id' => $playbackId,
            'status' => 'public',
        ], true);
    }

    public function startLive(Request $request): RedirectResponse
    {
        $tokenId = config('services.mux.token_id');
        $tokenSecret = config('services.mux.token_secret');
        $latencyMode = config('services.mux.latency_mode', 'low');

        if (! is_string($tokenId) || ! is_string($tokenSecret) || $tokenId === '' || $tokenSecret === '') {
            return to_route('home')->with('error', 'Configura MUX_TOKEN_ID e MUX_TOKEN_SECRET nel file .env prima di avviare la live.');
        }

        if (! is_string($latencyMode) || $latencyMode === '') {
            $latencyMode = 'low';
        }

        try {
            $response = Http::baseUrl('https://api.mux.com')
                ->acceptJson()
                ->asJson()
                ->withBasicAuth($tokenId, $tokenSecret)
                ->post('/video/v1/live-streams', [
                    'latency_mode' => $latencyMode,
                    'new_asset_settings' => [
                        'playback_policies' => ['public'],
                    ],
                    'playback_policy' => ['public'],
                    'reconnect_window' => 30,
                ])
                ->throw()
                ->json('data');

            $playbackId = data_get($response, 'playback_ids.0.id');
            $streamKey = data_get($response, 'stream_key');
            $liveStreamId = data_get($response, 'id');

            if (! is_string($playbackId) || ! is_string($streamKey) || ! is_string($liveStreamId)) {
                return to_route('home')->with('error', 'Mux ha risposto senza i dati minimi richiesti per iniziare la trasmissione.');
            }

            $liveStream = [
                'created_at' => now()->toIso8601String(),
                'id' => $liveStreamId,
                'latency_mode' => $latencyMode,
                'playback_id' => $playbackId,
                'status' => (string) data_get($response, 'status', 'idle'),
                'stream_key' => $streamKey,
                'stream_url' => (string) config('services.mux.ingest_url'),
            ];

            $request->session()->put('mux.live_stream', $liveStream);

            return to_route('home')->with('status', 'Live stream creata. Usa le credenziali qui sotto per collegare il software di broadcasting.');
        } catch (\Throwable $throwable) {
            report($throwable);

            return to_route('home')->with('error', 'Non sono riuscito a creare la live su Mux. Controlla token, permessi e stato del servizio.');
        }
    }

    public function stopLive(Request $request): RedirectResponse
    {
        $tokenId = config('services.mux.token_id');
        $tokenSecret = config('services.mux.token_secret');

        /** @var array{id?: string}|null $liveStream */
        $liveStream = $request->session()->get('mux.live_stream');
        $liveStreamId = $liveStream['id'] ?? null;

        if (! is_string($tokenId) || ! is_string($tokenSecret) || $tokenId === '' || $tokenSecret === '') {
            return to_route('home')->with('error', 'Configura MUX_TOKEN_ID e MUX_TOKEN_SECRET nel file .env prima di terminare la live.');
        }

        if (! is_string($liveStreamId) || $liveStreamId === '') {
            return to_route('home')->with('error', 'Non c\'è una live attiva da terminare.');
        }

        try {
            Http::baseUrl('https://api.mux.com')
                ->acceptJson()
                ->asJson()
                ->withBasicAuth($tokenId, $tokenSecret)
                ->put("/video/v1/live-streams/{$liveStreamId}/disable")
                ->throw();

            $request->session()->forget('mux.live_stream');

            return to_route('home')->with('status', 'Diretta terminata. Per ripartire, crea una nuova live stream.');
        } catch (\Throwable $throwable) {
            report($throwable);

            return to_route('home')->with('error', 'Non sono riuscito a terminare la diretta su Mux.');
        }
    }

    /**
     * @param  array{id?: string, playback_id?: string, status?: string, stream_key?: string, stream_url?: string, created_at?: string}|null  $liveStream
     */
    private function renderControlPanel(?array $liveStream = null, bool $isPublicPlaybackPage = false): View
    {
        /** @var array{id?: string, playback_id?: string, status?: string, stream_key?: string, stream_url?: string, created_at?: string}|null $sessionLiveStream */
        $sessionLiveStream = session('mux.live_stream');

        return view('welcome', [
            'isPublicPlaybackPage' => $isPublicPlaybackPage,
            'liveStream' => $liveStream ?? $sessionLiveStream,
        ]);
    }
}
