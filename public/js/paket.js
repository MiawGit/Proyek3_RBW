(() => {
    const tas = document.getElementById('tas-paket');
    const headerQty = document.querySelector('[data-header-qty]');
    const toastBar = document.getElementById('toast-bar');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

    function showToast(pesan, ok = true) {
        if (!toastBar || !pesan) return;
        const el = document.createElement('div');
        el.className = 'toast-item ' + (ok ? 'ok' : 'err');
        el.textContent = pesan;
        toastBar.appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    async function kirim(url, method = 'POST', body = null) {
        const res = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: body ? JSON.stringify(body) : null,
        });
        const data = await res.json();
        return { ok: res.ok && data.ok, data };
    }

    function render(state) {
        if (headerQty) headerQty.textContent = state.total_qty || 0;
        if (!tas) return;

        const $ = (s) => tas.querySelector(s);
        const totalQty = state.total_qty || 0;

        tas.hidden = totalQty === 0;
        document.body.classList.toggle('ada-tas', totalQty > 0);
        $('[data-jumlah]').textContent = totalQty;
        $('[data-total]').textContent = rupiah(state.total || 0);
        $('[data-hemat]').textContent = state.nominal_diskon > 0
            ? `Hemat ${rupiah(state.nominal_diskon)}`
            : '';

        $('[data-ajakan]').textContent = state.jumlah_paket > 0
            ? `${state.jumlah_paket} paket hemat di keranjang`
            : 'Siap lanjut ke checkout';

        const ubahProdukTpl = tas.dataset.ubahProdukTpl;
        const hapusProdukTpl = tas.dataset.hapusProdukTpl;
        const ubahPaketTpl = tas.dataset.ubahPaketTpl;
        const hapusPaketTpl = tas.dataset.hapusPaketTpl;

        $('[data-daftar]').replaceChildren(...(state.daftar || []).map((item) => {
            const li = document.createElement('li');

            const label = document.createElement('span');
            label.textContent = item.tipe === 'paket' ? `[Paket] ${item.nama}` : item.nama;

            const ubahUrl = (item.tipe === 'paket' ? ubahPaketTpl : ubahProdukTpl).replace('__SLUG__', item.slug);
            const hapusUrl = (item.tipe === 'paket' ? hapusPaketTpl : hapusProdukTpl).replace('__SLUG__', item.slug);

            const kontrol = document.createElement('span');
            kontrol.className = 'tas-ctrl';

            const minus = document.createElement('button');
            minus.type = 'button';
            minus.textContent = '−';
            minus.onclick = () => ubahQty(ubahUrl, item.qty - 1);

            const qtyEl = document.createElement('b');
            qtyEl.textContent = item.qty;

            const plus = document.createElement('button');
            plus.type = 'button';
            plus.textContent = '+';
            plus.onclick = () => ubahQty(ubahUrl, item.qty + 1);

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'link';
            hapus.textContent = 'Hapus';
            hapus.onclick = () => hapusItem(hapusUrl);

            kontrol.append(minus, qtyEl, plus, hapus);
            li.append(label, kontrol);
            return li;
        }));
    }

    async function ubahQty(url, qty) {
        try {
            const { ok, data } = await kirim(url, 'PATCH', { qty });
            if (data.keranjang) render(data.keranjang);
            if (!ok) showToast(data.pesan, false);
        } catch (e) {
            showToast('Gagal memperbarui keranjang.', false);
        }
    }

    async function hapusItem(url) {
        try {
            const { ok, data } = await kirim(url, 'DELETE');
            if (data.keranjang) render(data.keranjang);
            showToast(data.pesan, ok);
        } catch (e) {
            showToast('Gagal menghapus item.', false);
        }
    }

    document.querySelectorAll('[data-add-cart-form]').forEach((form) => {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const qtyInput = form.querySelector('input[name="qty"]');
            const qty = qtyInput ? Number(qtyInput.value || 1) : 1;
            try {
                const { ok, data } = await kirim(form.action, 'POST', { qty });
                if (data.keranjang) render(data.keranjang);
                showToast(data.pesan, ok);
            } catch (e) {
                form.submit();
            }
        });
    });

    if (tas) {
        const kosongkanBtn = tas.querySelector('[data-kosongkan]');
        if (kosongkanBtn) {
            kosongkanBtn.addEventListener('click', async () => {
                try {
                    const { ok, data } = await kirim(tas.dataset.kosongkanUrl, 'DELETE');
                    if (data.keranjang) render(data.keranjang);
                    showToast(data.pesan, ok);
                } catch (e) {
                    showToast('Gagal mengosongkan keranjang.', false);
                }
            });
        }

        try {
            const init = JSON.parse(tas.dataset.init || '{}');
            render(init);
        } catch (e) { /* abaikan */ }
    }
})();
