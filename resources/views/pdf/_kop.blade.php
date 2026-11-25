<div class="kop">
    <div class="store">{{ $store->store_name }}</div>
    <div class="addr">{{ $store->address }}</div>
</div>
<div class="footer">Dicetak {{ now()->format('d/m/Y H:i') }} · StockLedger {{ $store->store_name }}</div>
