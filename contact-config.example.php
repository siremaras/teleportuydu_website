<?php
/**
 * SMTP ayarları — ÖRNEK DOSYA
 *
 * 1. Bu dosyanın bir kopyasını sunucuda "contact-config.php" adıyla oluşturun.
 * 2. Natro panelinde açtığınız e-posta hesabının bilgilerini yazın.
 * 3. contact-config.php asla GitHub'a yüklenmez (.gitignore) ve .htaccess ile tarayıcıdan açılamaz.
 *
 * Bu dosya yoksa contact.php sunucunun mail() fonksiyonunu dener. SMTP daha güvenilirdir.
 */
return array(
    'host'       => 'mail.teleportuydu.com.tr',   // Natro'da genelde mail.alanadiniz
    'port'       => 587,                          // 587 (TLS) veya 465 (SSL)
    'secure'     => 'tls',                        // 'tls', 'ssl' veya 'none'
    'user'       => 'noreply@teleportuydu.com.tr',// E-posta hesabının tam adresi
    'pass'       => 'BURAYA-SIFRE',               // E-posta hesabının şifresi
    'from'       => 'noreply@teleportuydu.com.tr',
    'verify_ssl' => true,
);
