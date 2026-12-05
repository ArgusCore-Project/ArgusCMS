@extends('layouts.site')
@section('title', __('Shop'))

@section('content')
    <div class="ag-wrap">
        <div class="ag-row ag-row--apart">
            <h1 class="ag-title">{{ __('Shop') }}</h1>
            @if ($balance !== null) <p class="ag-big">{{ number_format($balance) }} <span class="ag-dim ag-small">{{ __('points') }}</span></p> @endif
        </div>
        <p class="ag-lead">{{ __('Spend the points from your votes. What you choose is sent to your character by in-game mail.') }} <a href="{{ route('vote.index') }}">{{ __('Get points by voting') }}</a></p>
        @error('shop') <p class="ag-error ag-error--box" role="alert">{{ $message }}</p> @enderror

        @if ($items->isEmpty())
            <p class="ag-empty">{{ __('The shop is empty for now.') }}</p>
        @else
            <div class="ag-grid ag-block">
                @foreach ($items as $item)
                    <div class="ag-panel">
                        <h2>{{ $item->name }}@if ($item->count > 1) <span class="ag-dim">× {{ $item->count }}</span>@endif</h2>
                        @if ($item->description) <p class="ag-dim">{{ $item->description }}</p> @endif
                        <p><strong>{{ trans_choice(':n point|:n points', $item->cost, ['n' => number_format($item->cost)]) }}</strong></p>
                        @guest
                            <a class="ag-btn ag-btn--quiet" href="{{ route('login') }}">{{ __('Sign in') }}</a>
                        @else
                            @if (! $characters)
                                <p class="ag-hint">{{ __('You need a character to send it to.') }}</p>
                            @else
                                <form class="ag-form" method="post" action="{{ route('shop.buy', $item) }}">
                                    @csrf
                                    <label for="character-{{ $item->id }}">{{ __('Send to') }}</label>
                                    <select id="character-{{ $item->id }}" name="character" required>
                                        @foreach ($characters as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                    </select>
                                    <p><button class="ag-btn" type="submit" @disabled($balance < $item->cost)>{{ $balance < $item->cost ? __('Not enough points') : __('Get it') }}</button></p>
                                </form>
                            @endif
                        @endguest
                    </div>
                @endforeach
            </div>
        @endif

        @if ($orders->isNotEmpty())
            <section class="ag-block">
                <h2>{{ __('Your last orders') }}</h2>
                <div class="ag-scroll"><table class="ag-table">
                    <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Character') }}</th><th class="ag-num">{{ __('Points') }}</th><th>{{ __('State') }}</th><th>{{ __('When') }}</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr><td>{{ $order->item_name }}</td><td>{{ $order->character }}</td><td class="ag-num">{{ number_format($order->cost) }}</td>
                                <td>{{ match ($order->status) { 'delivered' => __('Delivered'), 'unclear' => __('Not confirmed by the game server: order :order', ['order' => $order->id]), default => __('Not delivered, points given back') } }}</td><td class="ag-dim">{{ $order->created_at->diffForHumans() }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            </section>
        @endif
    </div>
@endsection
