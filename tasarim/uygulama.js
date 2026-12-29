

document.addEventListener('DOMContentLoaded', function () {
    // 1) Mobil görünümde sol menüyü aç/kapat
    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // 2) Tablo içi canlı arama kutusu (data-table-search="tabloId")
    var aramaKutulari = document.querySelectorAll('[data-table-search]');
    aramaKutulari.forEach(function (kutu) {
        kutu.addEventListener('input', function () {
            var hedefId = kutu.getAttribute('data-table-search');
            var tablo = document.getElementById(hedefId);
            if (!tablo) return;

            var aranan = kutu.value.toLocaleLowerCase('tr-TR');
            var satirlar = tablo.querySelectorAll('tbody tr');
            satirlar.forEach(function (satir) {
                var yazi = satir.innerText.toLocaleLowerCase('tr-TR');
                satir.style.display = yazi.indexOf(aranan) > -1 ? '' : 'none';
            });
        });
    });

    // 3) Silme/onay işlemleri için onay penceresi
    var onayElemanlari = document.querySelectorAll('[data-onay]');
    onayElemanlari.forEach(function (eleman) {
        eleman.addEventListener('click', function (olay) {
            var mesaj = eleman.getAttribute('data-onay') || 'Bu işlemi yapmak istediğinize emin misiniz?';
            if (!window.confirm(mesaj)) {
                olay.preventDefault();
            }
        });
    });

    // 4) Not hesaplama ekranında canlı önizleme 
    var notFormu = document.getElementById('notHesapForm');
    if (notFormu) {
        var alanlar = ['isyeri_notu', 'danisman_notu', 'dosya_notu', 'sunum_notu', 'isg_notu'];
        function canliHesapla() {
            var isyeri = parseFloat(document.getElementById('isyeri_notu')?.value) || 0;
            var danisman = parseFloat(document.getElementById('danisman_notu')?.value) || 0;
            var dosya = parseFloat(document.getElementById('dosya_notu')?.value) || 0;
            var sunum = parseFloat(document.getElementById('sunum_notu')?.value) || 0;
            var isg = parseFloat(document.getElementById('isg_notu')?.value) || 0;

            var toplam = (isyeri * 0.40) + (danisman * 0.30) + (dosya * 0.20) + (sunum * 0.10);
            var puanAlani = document.getElementById('canliPuan');
            var durumAlani = document.getElementById('canliDurum');

            if (puanAlani) {
                puanAlani.textContent = toplam.toFixed(2) + ' / 100';
            }
            if (durumAlani) {
                if (isg < 60) {
                    durumAlani.textContent = 'İSG notu 60 altında olduğu için Başarısız olur';
                } else if (toplam >= 60) {
                    durumAlani.textContent = 'Önizleme: Başarılı (devamsızlık sınırı ayrıca kontrol edilir)';
                } else {
                    durumAlani.textContent = 'Önizleme: 60 altında — Başarısız';
                }
            }
        }
        alanlar.forEach(function (id) {
            var input = document.getElementById(id);
            if (input) input.addEventListener('input', canliHesapla);
        });
        canliHesapla();
    }

    // 5) Tercih formunda aynı işletmenin iki kez seçilmesini engelleme
    var tercihSelectleri = document.querySelectorAll('.tercih-select');
    if (tercihSelectleri.length > 0) {
        var tercihFormu = tercihSelectleri[0].closest('form');
        if (tercihFormu) {
            tercihFormu.addEventListener('submit', function (e) {
                var secilenler = [];
                for (var i = 0; i < tercihSelectleri.length; i++) {
                    var deger = tercihSelectleri[i].value;
                    if (deger !== '') {
                        if (secilenler.indexOf(deger) !== -1) {
                            e.preventDefault();
                            alert('Aynı işletmeyi birden fazla tercih sırasında seçemezsiniz!');
                            return;
                        }
                        secilenler.push(deger);
                    }
                }
                if (secilenler.length === 0) {
                    e.preventDefault();
                    alert('En az 1 adet işletme tercihi seçmelisiniz.');
                }
            });
        }
    }
});


function demoDoldur(kullaniciAdi) {
    var kInput = document.getElementById('kullanici_adi');
    var sInput = document.getElementById('sifre');
    if (kInput && sInput) {
        kInput.value = kullaniciAdi;
        sInput.value = '123456';
        kInput.focus();
    }
}
