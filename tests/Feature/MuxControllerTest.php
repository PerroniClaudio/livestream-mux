<?php

use Illuminate\Support\Facades\Http;

it('renders the livestream home page', function () {
    $response = $this->get(route('home'));

    $response->assertSuccessful();
    $response->assertSee('Avvia live');
});

it('shows the public playback url copy action when a live stream exists', function () {
    $response = $this
        ->withSession([
            'mux.live_stream' => [
                'id' => 'live-stream-id',
                'playback_id' => 'abc123PLAYBACK',
                'stream_key' => 'stream-key-123',
                'stream_url' => 'rtmp://global-live.mux.com:5222/app',
                'status' => 'active',
            ],
        ])
        ->get(route('home'));

    $response->assertSuccessful();
    $response->assertSee('Copia URL live');
    $response->assertSee(route('mux.playback.show', ['playbackId' => 'abc123PLAYBACK']), false);
});

it('renders a public playback page from the playback id in the url', function () {
    $response = $this->get(route('mux.playback.show', ['playbackId' => 'abc123PLAYBACK']));

    $response->assertSuccessful();
    $response->assertSee('abc123PLAYBACK');
    $response->assertDontSee('Credenziali stream');
    $response->assertDontSee('Avvia live');
});

it('creates a mux live stream and stores its credentials', function () {
    config()->set('services.mux.token_id', 'token-id');
    config()->set('services.mux.token_secret', 'token-secret');
    config()->set('services.mux.ingest_url', 'rtmp://global-live.mux.com:5222/app');
    config()->set('services.mux.latency_mode', 'low');

    Http::fake([
        'https://api.mux.com/video/v1/live-streams' => Http::response([
            'data' => [
                'id' => 'live-stream-id',
                'status' => 'idle',
                'stream_key' => 'stream-key-123',
                'playback_ids' => [
                    ['id' => 'playback-id-123'],
                ],
            ],
        ]),
    ]);

    $response = $this->post(route('mux.live-streams.start'));

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('status');
    $response->assertSessionHas('mux.live_stream.id', 'live-stream-id');
    $response->assertSessionHas('mux.live_stream.latency_mode', 'low');
    $response->assertSessionHas('mux.live_stream.playback_id', 'playback-id-123');
    $response->assertSessionHas('mux.live_stream.status', 'idle');
    $response->assertSessionHas('mux.live_stream.stream_key', 'stream-key-123');
    $response->assertSessionHas('mux.live_stream.stream_url', 'rtmp://global-live.mux.com:5222/app');

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        return $request['latency_mode'] === 'low';
    });

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('stream-key-123')
        ->assertSee('rtmp://global-live.mux.com:5222/app')
        ->assertSee('playback-id-123');
});

it('shows an error when mux credentials are missing', function () {
    config()->set('services.mux.token_id', null);
    config()->set('services.mux.token_secret', null);

    Http::fake();

    $response = $this->post(route('mux.live-streams.start'));

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('error');
    Http::assertNothingSent();
});

it('terminates the current live stream and clears cached credentials', function () {
    config()->set('services.mux.token_id', 'token-id');
    config()->set('services.mux.token_secret', 'token-secret');

    Http::fake([
        'https://api.mux.com/video/v1/live-streams/live-stream-id/disable' => Http::response([
            'data' => [],
        ]),
    ]);

    $response = $this
        ->withSession([
            'mux.live_stream' => [
                'id' => 'live-stream-id',
                'playback_id' => 'playback-id-123',
                'stream_key' => 'stream-key-123',
                'stream_url' => 'rtmp://global-live.mux.com:5222/app',
                'status' => 'active',
            ],
        ])
        ->post(route('mux.live-streams.stop'));

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('status');
    $response->assertSessionMissing('mux.live_stream');

    Http::assertSentCount(1);
});

it('shows an error when trying to stop a missing live stream', function () {
    config()->set('services.mux.token_id', 'token-id');
    config()->set('services.mux.token_secret', 'token-secret');

    Http::fake();

    $response = $this->post(route('mux.live-streams.stop'));

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('error');
    Http::assertNothingSent();
});
