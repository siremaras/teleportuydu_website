// TeleportUydu — menü, kaydırma efekti, form
(function () {
    document.documentElement.classList.remove('no-js');
    var header = document.querySelector('.site-header');
    var toggle = document.querySelector('.menu-toggle');
    var links = document.querySelectorAll('.nav-links a');

    function onScroll() { header.classList.toggle('scrolled', window.scrollY > 20); }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (toggle) {
        toggle.addEventListener('click', function () {
            var open = header.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        links.forEach(function (a) {
            a.addEventListener('click', function () {
                header.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Görünür olunca belirme
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -60px 0px' });
        items.forEach(function (el) { io.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('in'); });
    }

    // Yüklenemeyen görselleri gizle (arkadaki lacivert zemin görünsün)
    document.querySelectorAll('.sector-img img, .about-visual img').forEach(function (img) {
        function hide() { img.style.visibility = 'hidden'; }
        if (img.complete && img.naturalWidth === 0) hide();
        img.addEventListener('error', hide);
    });

    // Telif yılı otomatik
    document.querySelectorAll('.year').forEach(function (el) { el.textContent = new Date().getFullYear(); });

    // Teklif formu: contact.php'ye gönderir. Sunucu PHP çalıştırmıyorsa (ör. GitHub Pages önizlemesi)
    // e-posta uygulamasını hazır mesajla açar.
    var form = document.querySelector('form#teklif');
    if (form) {
        var en = form.dataset.lang === 'en';
        var note = form.querySelector('.form-note');
        var btn = form.querySelector('button[type="submit"]');
        var btnText = btn ? btn.textContent : '';
        var T = en ? {
            sending: 'Sending…',
            ok: 'Thank you! Your request has reached us. We will get back to you shortly.',
            invalid: 'Please check the fields: name, a valid email, your requirements and the consent box are required.',
            rate: 'You have just sent a request. Please wait a moment before sending another.',
            fail: 'Your request could not be sent. Please email ' + form.dataset.to + ' or call +90 800 606 10 69.',
            mailto: 'Your email app should open now. If it does not, write to ' + form.dataset.to + '.'
        } : {
            sending: 'Gönderiliyor…',
            ok: 'Teşekkürler! Talebiniz bize ulaştı, en kısa sürede size dönüş yapacağız.',
            invalid: 'Lütfen alanları kontrol edin: ad soyad, geçerli bir e-posta, ihtiyacınız ve onay kutusu zorunludur.',
            rate: 'Az önce bir talep gönderdiniz. Lütfen biraz bekleyip tekrar deneyin.',
            fail: 'Talebiniz gönderilemedi. Lütfen ' + form.dataset.to + ' adresine yazın ya da 0800 606 10 69\'u arayın.',
            mailto: 'E-posta uygulamanız açılıyor. Açılmazsa ' + form.dataset.to + ' adresine yazabilirsiniz.'
        };

        function setNote(msg, kind) {
            if (!note) return;
            note.textContent = msg;
            note.className = 'form-note' + (kind ? ' is-' + kind : '');
        }

        function openMailto() {
            var f = form.elements;
            var labels = en
                ? ['Name', 'Company', 'Email', 'Phone', 'Industry', 'Location', 'Requirements']
                : ['Ad soyad', 'Firma', 'E-posta', 'Telefon', 'Sektör', 'Lokasyon', 'İhtiyaç'];
            var vals = [f.name.value, f.company.value, f.email.value, f.phone.value, f.sector.value, f.location.value, f.message.value];
            var body = labels.map(function (l, i) { return l + ': ' + (vals[i] || '-'); }).join('\n');
            var subject = (en ? 'Quote request - ' : 'Teklif talebi - ') + (f.company.value || f.name.value);
            window.location.href = 'mailto:' + form.dataset.to + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
            setNote(T.mailto);
        }

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (!form.checkValidity()) { form.reportValidity(); return; }
            if (!window.fetch || !window.FormData) { openMailto(); return; }
            if (btn) { btn.disabled = true; btn.textContent = T.sending; }
            setNote('');
            fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
                .then(function (res) {
                    return res.json().catch(function () { return { noPhp: true }; });
                })
                .then(function (data) {
                    if (data.noPhp) { openMailto(); return; }
                    if (data.success) { form.reset(); setNote(T.ok, 'ok'); return; }
                    setNote(T[data.code] || T.fail, 'error');
                })
                .catch(function () { openMailto(); })
                .then(function () { if (btn) { btn.disabled = false; btn.textContent = btnText; } });
        });
    }
})();
