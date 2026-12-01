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
| `en/privacy.html` | KVKK metninin İngilizcesi |
| `404.html` | Bulunamayan sayfa |
| `style.css` | Tüm stiller; renkler en üstte `:root` içinde |
| `main.js` | Mobil menü, kaydırma efekti, teklif formu |
| `contact.php` | Teklif formunu e-posta olarak gönderir (Natro'da çalışır) |
| `contact-config.example.php` | SMTP ayar örneği |
| `.htaccess` | https/www yönlendirmesi, temiz adresler, güvenlik ve önbellek |
| `assets/` | Logo ve paylaşım görseli |

## İngilizce sayfayı güncellemek

Türkçe `index.html`'de bir metni değiştirdiyseniz `tools/build-en.py` içindeki listeye İngilizcesini ekleyip şunu çalıştırın:

```
python3 tools/build-en.py
```

## Yayına almadan önce yapılacaklar

- [ ] Teklif talepleri için `satis@` veya `info@` adresi açılırsa formdaki `data-to` ve iletişim bilgileri güncellenmeli (şu an `noc@`).
- [ ] Hakkımızda bölümündeki görsel, kendi tesis/anten/NOC fotoğrafımızla değiştirilmeli (şu an stok fotoğraf).
- [x] Gerçek logo eklendi (`assets/logo-mark.svg` beyaz, `assets/favicon.svg` koyu zeminli).
- [ ] Referans müşteri logoları ve rakamlar (izinli olanlar) eklenmeli.
- [ ] KVKK metni hukukçuya kontrol ettirilmeli.
- [x] LinkedIn eklendi.

## Görseller

Sektör kartları ve Hakkımızda görseli Unsplash'ten, [Unsplash Lisansı](https://unsplash.com/license) ile (ticari kullanım ücretsiz, atıf zorunlu değil) kullanılıyor ve doğrudan images.unsplash.com'dan yükleniyor. Fotoğrafçılar: Natalia Grela (sondaj kulesi), Adem Percem (telekom kulesi), Hector Elizalde (yolcu gemisi), Gabriel Xavier (offshore platform), Prahlad Inala (maden), Igor Saikin ve Albert Sukhanov (kontrol odaları), Andrew A (çadır kampı), Pawel Czerwinski (uydu antenleri).

## Natro'ya yükleme

1. Depodaki dosyaların hepsini (`tools/` ve `README.md` hariç) Natro'da `public_html` klasörüne yükleyin. `.htaccess` gizli dosyadır, dosya yöneticisinde "gizli dosyaları göster" açık olsun.
2. Natro panelinden bir e-posta hesabı açın (örn. `noreply@teleportuydu.com.tr`).
3. Sunucuda `contact-config.example.php` dosyasını kopyalayıp adını `contact-config.php` yapın, içine bu hesabın şifresini yazın. Bu dosya GitHub'a yüklenmez.
4. Talepler `contact.php` içindeki `$TO` adresine gider (şu an `noc@`). Satış adresi açılırsa orayı değiştirin.
5. Siteden kendinize bir deneme talebi gönderin.

Not: GitHub Pages PHP çalıştırmaz. Önizlemede form, ziyaretçinin e-posta uygulamasını açarak çalışır. 404 sayfası canlı alan adına göre ayarlıdır, önizlemede stilsiz görünebilir.

## Güvenlik

- `.htaccess` güvenlik başlıklarını (CSP, HSTS, X-Frame-Options vb.) ekler, klasör listelemeyi kapatır, şifre ve geliştirme dosyalarını dışarıya kapatır.
- Siteye yeni bir dış kaynak (ör. başka bir görsel sitesi, analiz aracı) eklenirse `.htaccess` içindeki `Content-Security-Policy` satırına o adres eklenmelidir, yoksa tarayıcı onu engeller.
- `contact.php`: başka sitelerden gönderimi reddeder, gizli tuzak alanı, oturum ve IP başına gönderim sınırı (saatte 5) vardır, e-posta başlıklarına satır sonu eklenemez, sertifikası doğrulanamayan sunuculara şifre gönderilmez.
- `contact-config.php` (e-posta şifresi) GitHub'a hiç yüklenmez, sadece sunucuda durur.
