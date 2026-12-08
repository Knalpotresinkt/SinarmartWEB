@extends('layouts.app')
@section('title', 'Kasir POS - Sinar Mart')

@section('content')
@if(!$shiftAktif)
    <div class="saweria-card p-8 bg-[#FBBF24] text-zinc-900 text-center max-w-xl mx-auto my-8">
        <h2 class="text-2xl font-extrabold">Shift Kasir Belum Dibuka!</h2>
        <p class="font-semibold mt-2 mb-5">Buka shift dengan modal awal terlebih dahulu sebelum melayani pembeli.</p>
        <a href="{{ route('shift.index') }}" class="saweria-btn inline-block px-6 py-3 bg-white">Buka Shift Sekarang →</a>
    </div>
@else
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 space-y-5">
        <div class="saweria-card p-5 bg-[#38BDF8] text-zinc-900">
            <div class="flex justify-between items-center mb-1">
                <label class="block text-xs font-extrabold uppercase">Scan Kode Barcode / Cari Barang</label>
                <span class="text-[11px] font-mono-code font-bold">[F2] Scan • [F4] Bayar • [Esc] Reset</span>
            </div>
            <input type="text" id="scanInput" class="saweria-input w-full font-mono-code font-bold text-base" placeholder="Ketik kode atau nama barang lalu tekan Enter..." autofocus>
        </div>

        <div class="saweria-card p-5">
            <h2 class="text-lg font-extrabold mb-3">Daftar Barang Tersedia</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[500px] overflow-y-auto pr-1">
                @foreach($barangs as $b)
                <button type="button"
                    onclick="tambahItem('{{ $b->kode }}', '{{ addslashes($b->nama) }}', {{ (int)$b->harga_jual }}, {{ $b->stok }})"
                    class="saweria-btn p-3.5 bg-white text-left flex flex-col justify-between">
                    <div>
                        <span class="font-mono-code text-[11px] text-zinc-500">{{ $b->kode }}</span>
                        <p class="font-extrabold text-sm mt-0.5">{{ $b->nama }}</p>
                    </div>
                    <div class="flex justify-between items-center mt-3 pt-2 border-t border-zinc-200">
                        <span class="font-mono-code font-extrabold text-emerald-700">Rp{{ number_format($b->harga_jual, 0, ',', '.') }}</span>
                        <span class="text-xs font-bold px-2 py-0.5 rounded bg-[#FAF7F2] border border-zinc-900">Stok: {{ $b->stok }}</span>
                    </div>
                </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="lg:col-span-5 space-y-4">
        <!-- Daftar Antrean Hold -->
        <div id="heldBox" class="hidden saweria-card p-4 bg-[#A78BFA] text-zinc-900">
            <p class="text-xs font-extrabold uppercase mb-2">Antrean Keranjang Ditahan (Hold)</p>
            <div id="heldList" class="space-y-1.5 text-xs"></div>
        </div>

        <div class="saweria-card p-5 sticky top-4">
            <div class="flex justify-between items-center border-b-2 border-zinc-900 pb-3 mb-3">
                <h2 class="text-xl font-extrabold">Keranjang Belanja</h2>
                <div class="flex gap-2">
                    <button type="button" onclick="tahanKeranjang()" class="saweria-btn px-2.5 py-1 bg-[#FBBF24] text-zinc-900 text-xs">Hold</button>
                    <button type="button" onclick="resetKeranjang()" class="saweria-btn px-2.5 py-1 bg-[#FB7185] text-zinc-900 text-xs">Kosongkan</button>
                </div>
            </div>

            <div id="cartList" class="space-y-2.5 max-h-56 overflow-y-auto mb-4 text-sm">
                <p class="text-zinc-400 text-center py-6 font-semibold">Belum ada barang dipindai.</p>
            </div>

            <form action="{{ route('pos.store') }}" method="POST" class="space-y-3 border-t-2 border-zinc-900 pt-3 text-sm">
                @csrf
                <input type="hidden" name="items_json" id="itemsJson">
                <input type="hidden" name="kunci_idempoten" value="{{ $kunciIdempoten }}">

                <div class="space-y-1 font-mono-code text-xs bg-[#FAF7F2] p-3 rounded-xl border-2 border-zinc-900">
                    <div class="flex justify-between"><span>Subtotal</span><span id="txtSubtotal">Rp0</span></div>
                    <div class="flex justify-between text-emerald-700 font-bold"><span>Diskon Otomatis 5% (>100rb)</span><span id="txtDiskonAuto">-Rp0</span></div>
                    <div class="flex justify-between text-base font-extrabold pt-1.5 border-t border-zinc-400"><span>TOTAL</span><span id="txtTotalAkhir">Rp0</span></div>
                </div>

                <div class="p-3 rounded-xl border-2 border-dashed border-zinc-900 bg-[#FBBF24]/20 space-y-2">
                    <p class="text-xs font-extrabold">Diskon Tambahan (Wajib Password Pemilik)</p>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="diskon_tambahan" id="diskonTambahan" value="0" min="0" oninput="renderCart()" class="saweria-input w-full text-xs font-mono-code" placeholder="Nominal Diskon">
                        <input type="password" name="password_pemilik" class="saweria-input w-full text-xs" placeholder="Password Pemilik">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold text-xs block mb-1">Metode Bayar</label>
                        <select name="metode_bayar" class="saweria-input w-full font-bold">
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-xs block mb-1">Nominal Bayar (Rp)</label>
                        <input type="number" name="nominal_bayar" id="nominalBayar" oninput="hitungKembalian()" class="saweria-input w-full font-mono-code font-bold" required>
                    </div>
                </div>

                <!-- Tombol Pecahan Uang Cepat -->
                <div class="flex flex-wrap gap-1.5 text-xs font-mono-code">
                    <button type="button" onclick="setUangPas()" class="saweria-btn px-2.5 py-1 bg-[#38BDF8] text-zinc-900">Uang Pas</button>
                    <button type="button" onclick="setNominal(10000)" class="saweria-btn px-2.5 py-1 bg-white">10rb</button>
                    <button type="button" onclick="setNominal(20000)" class="saweria-btn px-2.5 py-1 bg-white">20rb</button>
                    <button type="button" onclick="setNominal(50000)" class="saweria-btn px-2.5 py-1 bg-white">50rb</button>
                    <button type="button" onclick="setNominal(100000)" class="saweria-btn px-2.5 py-1 bg-white">100rb</button>
                </div>

                <div class="flex justify-between items-center font-mono-code text-sm font-extrabold px-2">
                    <span>Kembalian:</span>
                    <span id="txtKembalian" class="text-emerald-700">Rp0</span>
                </div>

                <button type="submit" class="saweria-btn w-full py-3 bg-[#34D399] text-zinc-900 text-base">
                    Bayar & Cetak Struk
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const katalog = @json($barangs);
    let cart = [];
    let totalAkhirGlobal = 0;

    // Shortcut keyboard kasir
    document.addEventListener('keydown', function(e) {
        if (e.key === 'F2') {
            e.preventDefault();
            document.getElementById('scanInput').focus();
        } else if (e.key === 'F4') {
            e.preventDefault();
            const bayarInput = document.getElementById('nominalBayar');
            bayarInput.focus();
            bayarInput.select();
        } else if (e.key === 'Escape') {
            const scan = document.getElementById('scanInput');
            scan.value = '';
            scan.focus();
        }
    });

    document.getElementById('scanInput').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const q = this.value.trim().toLowerCase();
            if (!q) return;
            const found = katalog.find(b => b.kode.toLowerCase() === q || b.nama.toLowerCase().includes(q));
            if (found) {
                tambahItem(found.kode, found.nama, parseInt(found.harga_jual), found.stok);
                this.value = '';
            } else {
                alert('Barang tidak ditemukan atau sudah nonaktif!');
            }
        }
    });

    function tambahItem(kode, nama, harga, stok) {
        const existing = cart.find(i => i.kode === kode);
        if (existing) {
            if (existing.qty + 1 > stok) { alert('Stok tidak mencukupi! (Sisa: ' + stok + ')'); return; }
            existing.qty += 1;
        } else {
            cart.push({ kode: kode, nama: nama, harga: harga, qty: 1, stok: stok });
        }
        renderCart();
    }

    function ubahQty(kode, delta) {
        const item = cart.find(i => i.kode === kode);
        if (!item) return;
        if (item.qty + delta > item.stok) { alert('Stok tidak mencukupi!'); return; }
        item.qty += delta;
        if (item.qty <= 0) cart = cart.filter(i => i.kode !== kode);
        renderCart();
    }

    function resetKeranjang() { cart = []; renderCart(); }
    function formatRp(num) { return 'Rp' + new Intl.NumberFormat('id-ID').format(num); }

    function setUangPas() {
        document.getElementById('nominalBayar').value = totalAkhirGlobal;
        hitungKembalian();
    }

    function setNominal(nominal) {
        document.getElementById('nominalBayar').value = nominal;
        hitungKembalian();
    }

    function renderCart() {
        const container = document.getElementById('cartList');
        if (cart.length === 0) {
            container.innerHTML = '<p class="text-zinc-400 text-center py-6 font-semibold">Belum ada barang dipindai.</p>';
        } else {
            container.innerHTML = cart.map(item => `
                <div class="p-2.5 rounded-xl border-2 border-zinc-900 bg-white flex justify-between items-center">
                    <div>
                        <p class="font-bold text-xs">${item.nama}</p>
                        <p class="font-mono-code text-xs text-zinc-500">${formatRp(item.harga)} x ${item.qty}</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="ubahQty('${item.kode}', -1)" class="w-7 h-7 rounded-lg border-2 border-zinc-900 font-bold bg-[#FB7185] text-zinc-900">-</button>
                        <span class="font-mono-code font-bold w-6 text-center">${item.qty}</span>
                        <button type="button" onclick="ubahQty('${item.kode}', 1)" class="w-7 h-7 rounded-lg border-2 border-zinc-900 font-bold bg-[#34D399] text-zinc-900">+</button>
                    </div>
                </div>
            `).join('');
        }

        const subtotal = cart.reduce((acc, i) => acc + (i.harga * i.qty), 0);
        const diskonAuto = subtotal > 100000 ? Math.round(subtotal * 0.05) : 0;
        const diskonExtra = parseInt(document.getElementById('diskonTambahan').value || 0);
        totalAkhirGlobal = Math.max(0, subtotal - diskonAuto - diskonExtra);

        document.getElementById('txtSubtotal').innerText = formatRp(subtotal);
        document.getElementById('txtDiskonAuto').innerText = '-' + formatRp(diskonAuto);
        document.getElementById('txtTotalAkhir').innerText = formatRp(totalAkhirGlobal);
        document.getElementById('itemsJson').value = JSON.stringify(cart);
        document.getElementById('nominalBayar').value = totalAkhirGlobal;
        hitungKembalian();
    }

    function hitungKembalian() {
        const bayar = parseInt(document.getElementById('nominalBayar').value || 0);
        document.getElementById('txtKembalian').innerText = formatRp(Math.max(0, bayar - totalAkhirGlobal));
    }

    // Fitur Hold / Antrean Sementara
    function getHeld() {
        return JSON.parse(localStorage.getItem('sinarmart_held_carts') || '[]');
    }

    function renderHeld() {
        const list = getHeld();
        const box = document.getElementById('heldBox');
        const container = document.getElementById('heldList');
        if (list.length === 0) {
            box.classList.add('hidden');
            return;
        }
        box.classList.remove('hidden');
        container.innerHTML = list.map((h, i) => `
            <div class="p-2 rounded-lg bg-white border border-zinc-900 flex justify-between items-center">
                <span><b>#${i + 1}</b> (${h.jam}) • ${h.items.length} item</span>
                <div class="flex gap-1">
                    <button type="button" onclick="ambilHeld(${i})" class="px-2 py-0.5 rounded bg-[#34D399] text-zinc-900 font-bold border border-zinc-900">Panggil</button>
                    <button type="button" onclick="hapusHeld(${i})" class="px-2 py-0.5 rounded bg-[#FB7185] text-zinc-900 font-bold border border-zinc-900">×</button>
                </div>
            </div>
        `).join('');
    }

    function tahanKeranjang() {
        if (cart.length === 0) { alert('Keranjang masih kosong!'); return; }
        const list = getHeld();
        const now = new Date();
        const jam = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
        list.push({ jam: jam, items: cart });
        localStorage.setItem('sinarmart_held_carts', JSON.stringify(list));
        resetKeranjang();
        renderHeld();
    }

    function ambilHeld(idx) {
        if (cart.length > 0 && !confirm('Keranjang aktif akan diganti dengan antrean yang dipanggil. Lanjutkan?')) return;
        const list = getHeld();
        cart = list[idx].items;
        list.splice(idx, 1);
        localStorage.setItem('sinarmart_held_carts', JSON.stringify(list));
        renderCart();
        renderHeld();
    }

    function hapusHeld(idx) {
        const list = getHeld();
        list.splice(idx, 1);
        localStorage.setItem('sinarmart_held_carts', JSON.stringify(list));
        renderHeld();
    }

    renderHeld();
</script>
@endif
@endsection