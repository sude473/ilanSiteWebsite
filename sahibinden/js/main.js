// js/main.js

document.addEventListener('DOMContentLoaded', function () {

    // Hamburger menü
    const hamburger = document.getElementById('hamburger');
    const catMenuBar = document.querySelector('.cat-menu-bar');
    if (hamburger && catMenuBar) {
        hamburger.addEventListener('click', () => {
            catMenuBar.classList.toggle('open');
        });
    }

    // Flash mesaj otomatik kapat
    const flashes = document.querySelectorAll('.flash');
    flashes.forEach(f => {
        setTimeout(() => {
            f.style.transition = 'opacity .4s';
            f.style.opacity = '0';
            setTimeout(() => f.remove(), 400);
        }, 4000);
    });

    // Favori butonu AJAX
    document.querySelectorAll('.fav-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const ilanId = this.dataset.id;
            fetch(`/ilansite/php/favori_toggle.php?id=${ilanId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.durum === 'eklendi') {
                        this.classList.add('active');
                        this.title = 'Favorilerden Çıkar';
                        this.querySelector('i').className = 'fa fa-heart';
                    } else if (data.durum === 'cikarildi') {
                        this.classList.remove('active');
                        this.title = 'Favorilere Ekle';
                        this.querySelector('i').className = 'far fa-heart';
                    } else if (data.durum === 'giris_gerekli') {
                        window.location.href = '/ilansite/giris.php';
                    }
                });
        });
    });

    // Foto galerisi detay sayfası
    const thumbler = document.querySelectorAll('.foto-thumb');
    const anaFoto = document.getElementById('anaFoto');
    if (thumbler.length && anaFoto) {
        thumbler.forEach(thumb => {
            thumb.addEventListener('click', function () {
                document.querySelectorAll('.foto-thumb').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                anaFoto.src = this.dataset.src;
            });
        });
    }

    // Foto yükleme önizleme
    const fotoInput = document.getElementById('fotoInput');
    const previewGrid = document.getElementById('fotoPreviewGrid');
    if (fotoInput && previewGrid) {
        fotoInput.addEventListener('change', function () {
            previewGrid.innerHTML = '';
            const files = Array.from(this.files).slice(0, 10);
            files.forEach((file, idx) => {
                const reader = new FileReader();
                reader.onload = e => {
                    const div = document.createElement('div');
                    div.className = 'foto-preview-item';
                    div.innerHTML = `<img src="${e.target.result}" alt="Foto ${idx+1}">
                        <button class="sil-btn" type="button" data-idx="${idx}"><i class="fa fa-times"></i></button>`;
                    previewGrid.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        });
        previewGrid.addEventListener('click', function(e) {
            const btn = e.target.closest('.sil-btn');
            if (btn) btn.closest('.foto-preview-item').remove();
        });
    }

    // Foto upload sürükle-bırak
    const uploadAlan = document.querySelector('.upload-alan');
    if (uploadAlan && fotoInput) {
        uploadAlan.addEventListener('click', () => fotoInput.click());
        uploadAlan.addEventListener('dragover', e => { e.preventDefault(); uploadAlan.style.borderColor = 'var(--primary)'; });
        uploadAlan.addEventListener('dragleave', () => { uploadAlan.style.borderColor = ''; });
        uploadAlan.addEventListener('drop', e => {
            e.preventDefault();
            uploadAlan.style.borderColor = '';
            fotoInput.files = e.dataTransfer.files;
            fotoInput.dispatchEvent(new Event('change'));
        });
    }

    // Fiyat formatla
    const fiyatInput = document.getElementById('fiyatInput');
    if (fiyatInput) {
        fiyatInput.addEventListener('input', function() {
            let v = this.value.replace(/\D/g, '');
            this.value = v ? parseInt(v).toLocaleString('tr-TR') : '';
        });
    }

    // Tablo sıralama
    document.querySelectorAll('th[data-sort]').forEach(th => {
        th.style.cursor = 'pointer';
        th.addEventListener('click', function() {
            const tablo = this.closest('table');
            const col = Array.from(this.parentElement.children).indexOf(this);
            const rows = Array.from(tablo.querySelectorAll('tbody tr'));
            const asc = this.dataset.dir !== 'asc';
            this.dataset.dir = asc ? 'asc' : 'desc';
            rows.sort((a, b) => {
                const av = a.cells[col].textContent.trim();
                const bv = b.cells[col].textContent.trim();
                return asc ? av.localeCompare(bv, 'tr') : bv.localeCompare(av, 'tr');
            });
            const tbody = tablo.querySelector('tbody');
            rows.forEach(r => tbody.appendChild(r));
        });
    });

    // Silme onayı
    document.querySelectorAll('.btn-sil-onay').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Bu işlemi geri alamazsınız. Silmek istediğinize emin misiniz?')) {
                e.preventDefault();
            }
        });
    });

    // Karakter sayacı
    document.querySelectorAll('[data-maxlen]').forEach(el => {
        const max = parseInt(el.dataset.maxlen);
        const sayac = document.createElement('small');
        sayac.style.cssText = 'display:block;text-align:right;color:var(--text-muted);margin-top:4px';
        el.parentNode.appendChild(sayac);
        const guncelle = () => sayac.textContent = `${el.value.length} / ${max}`;
        el.addEventListener('input', guncelle);
        guncelle();
    });
});
