// TeleportUydu — menü, kaydırma efekti, form
(function () {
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

    // Teklif formu: sunucu gerektirmeden e-posta uygulamasını hazır mesajla açar
    var form = document.querySelector('form[data-to]');
    if (form) {
        var en = form.dataset.lang === 'en';
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var note = form.querySelector('.form-note');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            var f = form.elements;
            var labels = en
                ? ['Name', 'Company', 'Email', 'Phone', 'Sector', 'Location', 'Requirements']
                : ['Ad soyad', 'Firma', 'E-posta', 'Telefon', 'Sektör', 'Lokasyon', 'İhtiyaç'];
            var vals = [f.name.value, f.company.value, f.email.value, f.phone.value, f.sector.value, f.location.value, f.message.value];
            var body = labels.map(function (l, i) { return l + ': ' + (vals[i] || '-'); }).join('\n');
            var subject = (en ? 'Quote request - ' : 'Teklif talebi - ') + (f.company.value || f.name.value);
            window.location.href = 'mailto:' + form.dataset.to + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
            if (note) note.textContent = en ? 'Your email app should open now. If it does not, write to ' + form.dataset.to + '.' : 'E-posta uygulamanız açılıyor. Açılmazsa ' + form.dataset.to + ' adresine yazabilirsiniz.';
        });
    }
})();
