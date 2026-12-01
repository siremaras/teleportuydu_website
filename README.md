# TeleportUydu web sitesi

TeleportUydu (www.teleportuydu.com.tr) kurumsal sitesinin yeniden tasarımı. Sade HTML, CSS ve biraz JavaScript; derleme gerekmez.

## Önizleme

GitHub Pages: https://siremaras.github.io/teleportuydu_website/

Bilgisayarda açmak için klasörde `python3 -m http.server` çalıştırıp http://localhost:8000 adresine gidin.

## Dosyalar

| Dosya | Ne işe yarar |
|---|---|
| `index.html` | Türkçe ana sayfa |
| `en/index.html` | İngilizce sayfa (`tools/build-en.py` ile üretilir, elle düzenlemeyin) |
| `kvkk.html` | KVKK aydınlatma metni (taslak, hukukçu kontrolü gerekir) |
| `404.html` | Bulunamayan sayfa |
| `style.css` | Tüm stiller; renkler en üstte `:root` içinde |
| `main.js` | Mobil menü, kaydırma efekti, teklif formu |
| `assets/` | Logo ve paylaşım görseli |

## İngilizce sayfayı güncellemek

Türkçe `index.html`'de bir metni değiştirdiyseniz `tools/build-en.py` içindeki listeye İngilizcesini ekleyip şunu çalıştırın:

```
python3 tools/build-en.py
```

## Yayına almadan önce yapılacaklar

- [ ] Teklif formu şu an ziyaretçinin e-posta uygulamasını açıyor. Formun doğrudan gelen kutusuna düşmesi için Formspree, Web3Forms gibi bir servis ya da sunucuda PHP gerekir.
- [ ] Teklif talepleri için `satis@` veya `info@` adresi açılırsa formdaki `data-to` ve iletişim bilgileri güncellenmeli (şu an `noc@`).
- [ ] Hakkımızda bölümündeki görsel, kendi tesis/anten/NOC fotoğrafımızla değiştirilmeli (şu an stok fotoğraf).
- [x] Gerçek logo eklendi (`assets/logo-mark.svg` beyaz, `assets/favicon.svg` koyu zeminli).
- [ ] Referans müşteri logoları ve rakamlar (izinli olanlar) eklenmeli.
- [ ] KVKK metni hukukçuya kontrol ettirilmeli.
- [ ] Gerçek alan adına taşınınca `404.html` içindeki `/teleportuydu_website/` yolları `/` yapılmalı.
- [x] LinkedIn eklendi.

## Görseller

Sektör kartları ve Hakkımızda görseli Unsplash'ten, [Unsplash Lisansı](https://unsplash.com/license) ile (ticari kullanım ücretsiz, atıf zorunlu değil) kullanılıyor ve doğrudan images.unsplash.com'dan yükleniyor. Fotoğrafçılar: Natalia Grela (sondaj kulesi), Adem Percem (telekom kulesi), Hector Elizalde (yolcu gemisi), Gabriel Xavier (offshore platform), Prahlad Inala (maden), Igor Saikin ve Albert Sukhanov (kontrol odaları), Andrew A (çadır kampı), Pawel Czerwinski (uydu antenleri).
