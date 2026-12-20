<div id="cookie-consent-banner" role="dialog" aria-modal="true" aria-label="{{ __('messages.cookie_consent_title') }}" style="position:fixed; inset:auto 0 0 0; z-index:50; width:100%; background:#111827; color:#fff; padding:12px 16px; font-size:14px; line-height:1.5; box-sizing:border-box; display:none; flex-direction:column; gap:10px; align-items:center; text-align:center;">
    <div style="max-width:720px; margin:0 auto; width:100%;">
        <p style="margin:0; font-size:14px;">{{ __('messages.cookie_consent_body') }}</p>
        <div style="display:flex; gap:8px; justify-content:center; flex-wrap:wrap;">
            <a href="{{ route('lang.switch', app()->getLocale()) }}" style="color:#93c5fd; text-decoration:underline; font-size:13px;">{{ __('messages.cookie_consent_learn') }}</a>
            <button id="cookie-consent-accept" class="btn lp-btn lp-btn-primary" style="padding:6px 14px; font-size:13px; background:#4f46e5; border-color:#4f46e5; color:#fff;">{{ __('messages.cookie_consent_accept') }}</button>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var NAME = 'cookie_consent';
    var DAYS = 10;
    function setCookie(name, value, days) {
        var d = new Date();
        d.setTime(d.getTime() + days * 24 * 60 * 60 * 1000);
        document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + d.toUTCString() + '; path=/';
    }
    var banner = document.getElementById('cookie-consent-banner');
    var btn = document.getElementById('cookie-consent-accept');
    var has = document.cookie.split('; ').some(function (c) { return c.indexOf(NAME + '=') === 0; });
    if (!has && banner) {
        banner.style.display = 'flex';
    }
    if (btn) {
        btn.addEventListener('click', function () {
            setCookie(NAME, 'true', DAYS);
            if (banner) { banner.style.display = 'none'; }
        });
    }
});
</script>
