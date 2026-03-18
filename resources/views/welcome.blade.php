<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="lm-mux">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name', 'Laravel') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script type="module" src="https://cdn.jsdelivr.net/npm/@mux/mux-player"></script>
</head>
<body class="min-h-screen bg-base-100 text-base-content antialiased">
    @php
        $isPublicPlaybackPage = $isPublicPlaybackPage ?? false;
        $resolvedPlaybackId = $liveStream['playback_id'] ?? config('services.mux.playback_id');
        $hasLiveStream = filled($liveStream['id'] ?? null);
        $publicPlaybackUrl = $resolvedPlaybackId ? route('mux.playback.show', ['playbackId' => $resolvedPlaybackId]) : null;
    @endphp

    <main class="mx-auto flex min-h-screen w-full max-w-5xl items-center px-4 py-10 sm:px-6 lg:px-8">
        <section class="grid w-full gap-6">
            @if (! $isPublicPlaybackPage && session('status'))
                <div class="alert alert-success">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (! $isPublicPlaybackPage && session('error'))
                <div class="alert alert-error">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <div class="card border border-base-300 bg-base-200/60 shadow-sm">
                <div class="card-body gap-4 p-4 sm:p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold">Player Mux</h2>
                            <p class="text-sm text-base-content/70">
                                {{ $isPublicPlaybackPage ? 'Riproduzione pubblica della live tramite playback ID.' : 'Riproduzione della live e azione per creare le credenziali di ingest.' }}
                            </p>
                        </div>
                        <div class="badge badge-primary badge-outline">{{ $liveStream['status'] ?? 'ready' }}</div>
                    </div>

                    @if ($resolvedPlaybackId)
                        <mux-player
                            playback-id="{{ $resolvedPlaybackId }}"
                            stream-type="live"
                            metadata-video-title="{{ config('app.name', 'Laravel') }}"
                            primary-color="#467FBF"
                            accent-color="#467FBF"
                            class="mux-shell overflow-hidden rounded-box"
                        ></mux-player>
                    @else
                        <div class="mux-shell flex items-center justify-center rounded-box border border-dashed border-base-300 bg-neutral text-neutral-content">
                            <div class="max-w-md space-y-3 px-6 text-center">
                                <p class="text-lg font-semibold">Player pronto</p>
                                <p class="text-sm text-neutral-content/75">
                                    Clicca <span class="font-semibold">Avvia live</span> per creare una live stream su Mux.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if (! $isPublicPlaybackPage)
                        <div class="flex flex-col gap-3 border-t border-base-300 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <p class="text-sm font-medium">Crea una nuova sessione live</p>
                                <p class="text-sm text-base-content/65">
                                    Avvia una nuova live o termina quella corrente direttamente da questa pagina.
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-3">
                                <form method="POST" action="{{ route('mux.live-streams.start') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary">
                                        {{ $hasLiveStream ? 'Rigenera live' : 'Avvia live' }}
                                    </button>
                                </form>

                                @if ($publicPlaybackUrl)
                                    <input id="public-playback-url" type="hidden" value="{{ $publicPlaybackUrl }}">
                                    <button type="button" class="btn btn-outline" data-copy-target="public-playback-url">
                                        Copia URL live
                                    </button>
                                @endif

                                @if ($hasLiveStream)
                                    <form method="POST" action="{{ route('mux.live-streams.stop') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-error btn-outline">
                                            Termina diretta
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if (! $isPublicPlaybackPage)
                <div class="card border border-dashed border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body p-4 sm:p-6">
                        <h2 class="text-lg font-semibold">Credenziali stream</h2>
                        @if ($hasLiveStream)
                            <div class="grid gap-4 md:grid-cols-2">
                                <label class="form-control gap-2">
                                    <span class="label-text font-medium">Server URL</span>
                                    <div class="join">
                                        <input
                                            id="stream-url"
                                            type="text"
                                            readonly
                                            value="{{ $liveStream['stream_url'] }}"
                                            class="input input-bordered join-item w-full"
                                        >
                                        <button type="button" class="btn join-item" data-copy-target="stream-url">Copia</button>
                                    </div>
                                </label>

                                <label class="form-control gap-2">
                                    <span class="label-text font-medium">Stream Key</span>
                                    <div class="join">
                                        <input
                                            id="stream-key"
                                            type="text"
                                            readonly
                                            value="{{ $liveStream['stream_key'] }}"
                                            class="input input-bordered join-item w-full"
                                        >
                                        <button type="button" class="btn join-item" data-copy-target="stream-key">Copia</button>
                                    </div>
                                </label>

                                <label class="form-control gap-2">
                                    <span class="label-text font-medium">Playback ID</span>
                                    <div class="join">
                                        <input
                                            id="playback-id"
                                            type="text"
                                            readonly
                                            value="{{ $liveStream['playback_id'] }}"
                                            class="input input-bordered join-item w-full"
                                        >
                                        <button type="button" class="btn join-item" data-copy-target="playback-id">Copia</button>
                                    </div>
                                </label>

                                <label class="form-control gap-2">
                                    <span class="label-text font-medium">Live Stream ID</span>
                                    <input
                                        type="text"
                                        readonly
                                        value="{{ $liveStream['id'] }}"
                                        class="input input-bordered w-full"
                                    >
                                </label>
                            </div>

                            <div class="mt-4 rounded-box bg-base-200 p-4 text-sm text-base-content/70">
                                Inserisci <span class="font-semibold">Server URL</span> e <span class="font-semibold">Stream Key</span> nel tuo encoder
                                (OBS, vMix, Streamlabs). Il player sopra userà il playback ID della live appena creata.
                            </div>
                        @else
                            <p class="text-sm text-base-content/60">
                                Nessuna live stream creata. Premi <span class="font-semibold">Avvia live</span> per generare le credenziali di connessione.
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
