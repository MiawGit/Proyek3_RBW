<div class="band">
    <h2>Paket Sale</h2>
    <p>Pilih sendiri item berlabel Paket Sale. Semakin banyak dalam satu pesanan, semakin besar potongannya.</p>
    <div class="tiers">
        @foreach($tiers as $tier)
            <span>{{ $tier->min_item }}{{ $loop->last ? '+' : '' }} item · hemat {{ (int) $tier->persen_diskon }}%</span>
        @endforeach
    </div>
    <p class="note">Potongan hanya untuk item Paket Sale. Item lain dibayar harga normal.</p>
</div>
