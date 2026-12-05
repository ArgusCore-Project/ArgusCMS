{{-- The realms with their state. $realms: App\Models\Realm[] --}}
<section class="ag-panel ag-realms" aria-labelledby="realms-title">
    <h2 id="realms-title" class="ag-label">{{ __('Realms') }}</h2>
    @forelse ($realms as $realm)
        @php($online = $realm->isOnline())
        <div class="ag-realm">
            <span @class(['ag-dot', 'is-on' => $online]) aria-hidden="true"></span>
            <div>
                <p class="ag-realm__name">{{ $realm->name }} <span class="ag-tag">{{ __($realm->kind) }}</span></p>
                <p class="ag-dim">
                    @if ($online)
                        {{ __('Online') }}@if (($players = $realm->playersOnline()) !== null) · {{ trans_choice(':n player in the world|:n players in the world', $players, ['n' => $players]) }}@endif
                    @else
                        {{ __('Offline') }}
                    @endif
                </p>
            </div>
        </div>
    @empty
        <p class="ag-dim">{{ __('No realm is set up yet.') }}</p>
    @endforelse
    @if (setting('site.realmlist'))
        <p class="ag-realms__list"><span class="ag-dim">{{ __('Portal') }}</span> <code>{{ setting('site.realmlist') }}</code></p>
    @endif
</section>
