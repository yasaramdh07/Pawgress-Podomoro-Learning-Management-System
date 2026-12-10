<x-layouts.app title="Game">
    <div class="d-flex flex-column gap-4">
        <x-px.dialog name="Wabul" mood="happy">
            Lagi jeda belajar? Yuk rehat sebentar! Catatan: game tidak menambah XP atau streak.
        </x-px.dialog>

        <div class="row g-3">
            @foreach ($games as $game)
                <div class="col-12 col-md-6">
                    <x-px.card :title="$game['title']" class="h-100">
                        <div class="px-game-card">
                            <div class="px-game-thumb" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="96" height="96" shape-rendering="crispEdges">
                                    <rect width="24" height="24" fill="#1a0f30"/>
                                    <rect x="4" y="18" width="16" height="3" fill="#ff6ec7"/>
                                    <rect x="6" y="14" width="12" height="3" fill="#c9a7ff"/>
                                    <rect x="8" y="10" width="8" height="3" fill="#7af0c4"/>
                                    <rect x="9" y="4" width="1" height="2" fill="#c9a7ff"/>
                                    <rect x="14" y="4" width="1" height="2" fill="#c9a7ff"/>
                                    <rect x="9" y="6" width="6" height="3" fill="#c9a7ff"/>
                                    <rect x="10" y="7" width="1" height="1" fill="#1a0f30"/>
                                    <rect x="13" y="7" width="1" height="1" fill="#1a0f30"/>
                                    <rect x="11" y="8" width="2" height="1" fill="#ff6ec7"/>
                                </svg>
                            </div>

                            <div class="px-game-card__info">
                                <p class="px-prose m-0">{{ $game['description'] }}</p>

                                <div class="d-flex flex-wrap gap-2">
                                    <x-px.badge variant="new" icon="tower">
                                        Rekormu: {{ $game['own_best'] }}
                                    </x-px.badge>
                                    <x-px.badge variant="info" icon="star">
                                        Rekor {{ $game['partner_name'] }}: {{ $game['partner_best'] }}
                                    </x-px.badge>
                                </div>

                                <div class="pt-1">
                                    <x-px.button :href="route($game['route'])" icon="play">
                                        Main
                                    </x-px.button>
                                </div>
                            </div>
                        </div>
                    </x-px.card>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>
