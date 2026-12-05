<section class="ag-block ag-panel ag-row ag-row--apart">
    <div>
        <p class="ag-label">{{ __('Vote points') }}</p>
        <p class="ag-big">{{ number_format(\Modules\VoteShop\Points::balance($user)) }}</p>
    </div>
    <div class="ag-row">
        <a class="ag-btn" href="{{ route('vote.index') }}">{{ __('Vote') }}</a>
        <a class="ag-btn ag-btn--quiet" href="{{ route('shop.index') }}">{{ __('Shop') }}</a>
    </div>
</section>
