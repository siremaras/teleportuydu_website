<?php
/**
 * TeleportUydu — teklif formu
 *
 * index.html ve en/index.html içindeki #teklif formu bu dosyaya POST eder ve JSON yanıt bekler:
 *   { "success": true,  "code": "ok" }
 *   { "success": false, "code": "invalid" | "rate" | "mail" | "method" }
 * Mesaj metinleri (TR/EN) sayfadaki JavaScript tarafında gösterilir.
 */

// ---- Ayarlar -------------------------------------------------------------
$TO        = 'noc@teleportuydu.com.tr';       // Teklif taleplerinin gideceği adres (satış adresi açılırsa değiştirin)
$FROM      = 'noreply@teleportuydu.com.tr';   // Alan adınıza ait bir gönderen adresi olmalı
$FROM_NAME = 'TeleportUydu Web Sitesi';
$COOLDOWN  = 30;                          // Aynı ziyaretçi için iki gönderim arası (saniye)
$MAX_PER_HOUR = 5;                        // Aynı IP adresinden saatte en fazla gönderim
// -------------------------------------------------------------------------

// mail-test.php bu dosyayı yalnızca fonksiyonları için yükler
if (defined('TELEPORTUYDU_MAIL_TEST')) {
    return;
}

// mbstring eklentisi kapalı olan sunucular için UTF-8 uyumlu yedek fonksiyonlar
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = null) { return (int) preg_match_all('/./us', (string) $s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $length = null, $enc = null)
    {
        preg_match_all('/./us', (string) $s, $m);
        return implode('', array_slice($m[0], $start, $length));
    }
}

// Sunucu uyarılarının cevabı bozmaması için: hata metni ekrana basılmaz, yalnızca log'a yazılır
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond($success, $code, $status = 200)
{
    // daha önce basılmış olabilecek uyarıları temizle; yalnızca JSON gönder
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (function_exists('http_response_code')) {
        http_response_code($status);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('success' => $success, 'code' => $code));
    exit;
}

// Tek satırlık alanlar: satır sonlarını kaldır (e-posta başlık enjeksiyonunu önler) ve uzunluğu sınırla
function field($key, $max)
{
    $value = isset($_POST[$key]) ? (string) $_POST[$key] : '';
    $value = preg_replace('/[\r\n\t]+/', ' ', $value);
    return trim(mb_substr($value, 0, $max, 'UTF-8'));
}

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'method', 405);
}

// Başka sitelerden gönderilen istekleri reddet (tarayıcı Origin bildiriyorsa)
if (!empty($_SERVER['HTTP_ORIGIN']) && !empty($_SERVER['HTTP_HOST'])) {
    $originHost = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $selfHost   = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']);
    if (!$originHost || strcasecmp(preg_replace('/^www\./i', '', $originHost), preg_replace('/^www\./i', '', $selfHost)) !== 0) {
        respond(false, 'method', 403);
    }
}

// Bal küpü (honeypot): gerçek kullanıcılar bu gizli alanı boş bırakır
if (!empty($_POST['website'])) {
    respond(true, 'ok');
}

// Basit hız sınırı
// Oturum açılamazsa (ör. sunucuda oturum klasörü sorunu) form yine çalışır, yalnızca bu koruma atlanır
$sessionOk = (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) || @session_start();
if ($sessionOk && isset($_SESSION['contact_last']) && time() - $_SESSION['contact_last'] < $COOLDOWN) {
    respond(false, 'rate', 429);
}
// Çerez kullanmayan botlara karşı IP başına sınır: 1 saatte en fazla $MAX_PER_HOUR gönderim
$ipFile = null;
$ipHits = array();
if (!empty($_SERVER['REMOTE_ADDR'])) {
    $ipFile = rtrim(sys_get_temp_dir(), '/\\') . '/tu_contact_' . md5($_SERVER['REMOTE_ADDR']);
    $raw = @file_get_contents($ipFile);
    $ipHits = $raw ? array_filter(array_map('intval', explode(',', $raw)), function ($t) { return $t > time() - 3600; }) : array();
    if (count($ipHits) >= $MAX_PER_HOUR) {
        respond(false, 'rate', 429);
    }
}

$name     = field('name', 100);
$company  = field('company', 150);
$email    = field('email', 254);
$phone    = field('phone', 30);
$sector   = field('sector', 80);
$location = field('location', 150);
$lang     = field('lang', 2) === 'en' ? 'EN' : 'TR';
$message  = isset($_POST['message']) ? trim(mb_substr((string) $_POST['message'], 0, 5000, 'UTF-8')) : '';
$subject  = 'Teklif talebi - ' . ($company !== '' ? $company : $name);

if (
    mb_strlen($name, 'UTF-8') < 2 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    mb_strlen($message, 'UTF-8') < 5 ||
    empty($_POST['consent']) ||
    ($phone !== '' && !preg_match('/^[0-9+()\s.-]{6,30}$/', $phone))
) {
    respond(false, 'invalid', 422);
}

$body = "Web sitesi teklif formundan yeni talep\n"
      . "----------------------------------------\n"
      . "Ad Soyad : {$name}\n"
      . "Firma    : " . ($company !== '' ? $company : '-') . "\n"
      . "E-posta  : {$email}\n"
      . "Telefon  : " . ($phone !== '' ? $phone : '-') . "\n"
      . "Sektör   : " . ($sector !== '' ? $sector : '-') . "\n"
      . "Lokasyon : " . ($location !== '' ? $location : '-') . "\n"
      . "Sayfa    : {$lang}\n"
      . "Tarih    : " . date('d.m.Y H:i') . "\n"
      . "IP       : " . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '-') . "\n"
      . "----------------------------------------\n\n"
      . $message . "\n";

$encodedSubject = '=?UTF-8?B?' . base64_encode('[teleportuydu.com.tr] ' . $subject) . '?=';

// ---- Gönderim -------------------------------------------------------------
// contact-config.php varsa e-posta, oradaki e-posta hesabı üzerinden SMTP ile
// gönderilir (önerilen). Yoksa sunucunun mail() fonksiyonu denenir.
$smtp = null;
if (is_file(__DIR__ . '/contact-config.php')) {
    $smtp = include __DIR__ . '/contact-config.php';
}

if (is_array($smtp) && !empty($smtp['host'])) {
    $from   = !empty($smtp['from']) ? $smtp['from'] : $smtp['user'];
    $sent   = false;
    $errors = array();
    // Önce dosyadaki ayar, olmazsa sunucularda sık görülen diğer ayarlar sırayla denenir
    foreach (smtp_candidates($smtp) as $try) {
        $error = '';
        if (smtp_send($try, $from, $FROM_NAME, $TO, $email, $encodedSubject, $body, $error)) {
            $sent = true;
            break;
        }
        $errors[] = smtp_label($try) . ' -> ' . $error;
    }
    if (!$sent) {
        error_log('[contact.php] SMTP gönderimi başarısız: ' . implode(' | ', $errors));
    }
} else {
    $encodedFrom = '=?UTF-8?B?' . base64_encode($FROM_NAME) . '?=';
    $headers = implode("\r\n", array(
        "From: {$encodedFrom} <{$FROM}>",
        "Reply-To: {$email}",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ));
    // Bazı sunucular gönderen adresinin ayrıca bildirilmesini (-f) ister, bazıları bunu yasaklar: ikisini de dene
    $sent = @mail($TO, $encodedSubject, $body, $headers, '-f' . $FROM)
         || @mail($TO, $encodedSubject, $body, $headers);
    if (!$sent) {
        error_log('[contact.php] mail() başarısız. contact-config.php ile SMTP gönderimi önerilir.');
    }
}

if (!$sent) {
    respond(false, 'mail', 500);
}

if ($sessionOk) {
    $_SESSION['contact_last'] = time();
}
if ($ipFile) {
    $ipHits[] = time();
    @file_put_contents($ipFile, implode(',', $ipHits), LOCK_EX);
}
respond(true, 'ok');

/**
 * Denenecek SMTP ayarları: önce dosyadaki, sonra yaygın alternatifler (tekrarsız).
 */
function smtp_candidates($c)
{
    $host   = $c['host'];
    $port   = isset($c['port']) ? (int) $c['port'] : 587;
    $secure = isset($c['secure']) ? strtolower($c['secure']) : 'tls';
    $verify = !isset($c['verify_ssl']) || $c['verify_ssl'];
    $list = array(array($host, $port, $secure, $verify));
    // Dosyadaki sunucu ve e-postanın gerçekte tutulduğu sunucular (MX kaydından)
    $hosts = array($host);
    foreach (smtp_hosts_from_mx($c['user']) as $h) {
        $hosts[] = $h;
    }
    // Sertifikası doğrulanamayan uzak sunuculara şifre gönderilmez; yalnızca
    // contact-config.php içinde 'verify_ssl' => false açıkça yazıldıysa denenir.
    $modes = $verify ? array(true) : array(true, false);
    foreach ($modes as $v) {
        foreach (array_unique($hosts) as $h) {
            $list[] = array($h, 587, 'tls', $v);
            $list[] = array($h, 465, 'ssl', $v);
            $list[] = array($h, 25, 'tls', $v);
        }
    }
    $list[] = array('localhost', 587, 'tls', false); // sunucunun kendi posta servisi
    $list[] = array('localhost', 25, 'none', false);
    $list[] = array('localhost', 587, 'none', false);

    $out = array();
    $seen = array();
    foreach ($list as $t) {
        $key = implode('|', array($t[0], $t[1], $t[2], $t[3] ? 1 : 0));
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $out[] = array_merge($c, array('host' => $t[0], 'port' => $t[1], 'secure' => $t[2], 'verify_ssl' => $t[3]));
    }
    return $out;
}

/**
 * E-posta adresinin alan adının MX kayıtlarından olası SMTP sunucularını çıkarır.
 */
function smtp_hosts_from_mx($email)
{
    $domain = substr(strrchr((string) $email, '@'), 1);
    $mx = array();
    $prio = array();
    if ($domain && function_exists('getmxrr') && @getmxrr($domain, $mx, $prio)) {
        array_multisort($prio, $mx);
    }
    $hosts = array();
    foreach ($mx as $m) {
        $m = strtolower(rtrim($m, '.'));
        if (strpos($m, 'google') !== false) {
            $hosts[] = 'smtp.gmail.com';
        } elseif (strpos($m, 'yandex') !== false) {
            $hosts[] = 'smtp.yandex.com';
        } elseif (strpos($m, 'outlook') !== false || strpos($m, 'office365') !== false) {
            $hosts[] = 'smtp.office365.com';
        } else {
            // Gelen posta sunucusu (mx-01.ornek.com) genelde gönderim kabul etmez;
            // gönderim sunucusu çoğunlukla aynı firmada mail./smtp. adıyla durur
            $parts = explode('.', $m);
            if (count($parts) > 2) {
                $base = implode('.', array_slice($parts, 1));
                $hosts[] = 'mail.' . $base;
                $hosts[] = 'smtp.' . $base;
            }
            $hosts[] = $m;
        }
    }
    return array_values(array_unique($hosts));
}

function smtp_tls_method()
{
    // PHP 5.6'da TLS_CLIENT yalnızca eski TLS 1.0 demektir; 1.1 ve 1.2'yi de açıkça iste
    $m = STREAM_CRYPTO_METHOD_TLS_CLIENT;
    if (defined('STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT')) {
        $m |= STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
    }
    if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
        $m |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
    }
    return $m;
}

function smtp_label($c)
{
    return $c['host'] . ':' . $c['port'] . ' ' . strtoupper($c['secure'])
         . (empty($c['verify_ssl']) ? ' (sertifika kontrolsüz)' : '');
}

/**
 * Basit SMTP istemcisi (AUTH LOGIN; SSL/465, STARTTLS/587 veya şifresiz). Ek kütüphane gerektirmez.
 * $authOnly = true ise yalnızca giriş denenir, e-posta gönderilmez.
 */
function smtp_send($c, $from, $fromName, $to, $replyTo, $encodedSubject, $body, &$error, $authOnly = false)
{
    $error  = '';
    $host   = $c['host'];
    $port   = isset($c['port']) ? (int) $c['port'] : 587;
    $secure = isset($c['secure']) ? strtolower($c['secure']) : 'tls';
    $verify = !isset($c['verify_ssl']) || $c['verify_ssl'];
    $ctx = stream_context_create(array('ssl' => array(
        'verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify,
        'crypto_method' => smtp_tls_method())));

    if (!function_exists('stream_socket_client')) {
        $error = 'sunucuda stream_socket_client kapalı';
        return false;
    }
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        $error = 'bağlantı kurulamadı: ' . ($errstr !== '' ? $errstr : 'port kapalı veya sertifika hatası');
        return false;
    }
    stream_set_timeout($fp, 15);

    $last = '';
    $read = function () use ($fp, &$last) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $last = trim($data);
        return (int) substr($data, 0, 3);
    };
    $cmd = function ($line, $expect) use ($fp, $read, &$error, &$last) {
        if ($line !== null) {
            fwrite($fp, $line . "\r\n");
        }
        $code = $read();
        if (!in_array($code, (array) $expect, true)) {
            $error = $last !== '' ? 'sunucu cevabı: ' . $last : 'sunucu cevap vermedi';
            return false;
        }
        return true;
    };

    $me = 'teleportuydu.com.tr';
    $ok = $cmd(null, 220) && $cmd('EHLO ' . $me, 250);
    if ($ok && $secure === 'tls') {
        $ok = $cmd('STARTTLS', 220);
        if ($ok && !@stream_socket_enable_crypto($fp, true, smtp_tls_method())) {
            $ok = false;
            $error = 'TLS başlatılamadı (sertifika hatası olabilir)';
        }
        $ok = $ok && $cmd('EHLO ' . $me, 250);
    }
    // Sunucu giriş istiyorsa (AUTH) giriş yap; yerel posta servisi bazen istemez
    if ($ok && stripos($last, 'AUTH') !== false) {
        $ok = $cmd('AUTH LOGIN', 334)
           && $cmd(base64_encode($c['user']), 334)
           && $cmd(base64_encode($c['pass']), 235);
        if (!$ok && strpos($error, '535') !== false) {
            $error = 'kullanıcı adı veya şifre kabul edilmedi (535)';
        }
    }
    if ($ok && $authOnly) {
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    }
    $ok = $ok
       && $cmd('MAIL FROM:<' . $from . '>', 250)
       && $cmd('RCPT TO:<' . $to . '>', array(250, 251))
       && $cmd('DATA', 354);

    if ($ok) {
        $headers = array(
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'To: <' . $to . '>',
            'Reply-To: <' . $replyTo . '>',
            'Subject: ' . $encodedSubject,
            'Message-ID: <' . md5(uniqid('', true)) . '@teleportuydu.com.tr>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        );
        $data = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
        fwrite($fp, $data . ".\r\n");
        $ok = $cmd(null, 250);
    }
    @fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return $ok;
}
