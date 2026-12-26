<!-- MajamaMeet Cookie Consent Banner & Preferences Modal -->
<div class="mm-cookie-legal-bar" role="contentinfo">
    <div class="mm-cookie-legal-inner">
        <span>&copy; <?php echo date('Y'); ?> MajamaMeet. All rights reserved.</span>
        <button type="button" class="mm-cookie-settings-link" id="mmCookieOpenSettings">
            <i class="fa-solid fa-cookie-bite" aria-hidden="true"></i> Cookie Settings
        </button>
    </div>
</div>

<div class="mm-cookie-banner" id="mmCookieBanner" role="region" aria-label="Cookie consent">
    <div class="mm-cookie-banner-main">
        <span class="mm-cookie-badge" aria-hidden="true">
            <i class="fa-solid fa-cookie-bite"></i>
        </span>
        <div class="mm-cookie-copy">
            <h2>We value your privacy</h2>
            <p>MajamaMeet uses essential cookies to keep sign-in and security working. Choose whether to allow optional cookies.</p>
        </div>
    </div>
    <div class="mm-cookie-actions">
        <button type="button" class="mm-ck-btn mm-ck-btn-primary" id="mmCookieAcceptAll">Accept All</button>
        <button type="button" class="mm-ck-btn mm-ck-btn-outline" id="mmCookieRejectOpt">Reject Optional</button>
        <button type="button" class="mm-ck-btn mm-ck-btn-ghost" id="mmCookieManage">Manage Preferences</button>
    </div>
</div>

<div class="mm-cookie-backdrop" id="mmCookieModalBackdrop" role="dialog" aria-modal="true" aria-labelledby="mmCookieModalTitle" aria-hidden="true">
    <div class="mm-cookie-modal">
        <div class="mm-cookie-modal-head">
            <div>
                <h3 id="mmCookieModalTitle">Cookie Preferences</h3>
                <p>Manage which cookie categories MajamaMeet may use.</p>
            </div>
            <button type="button" class="mm-cookie-close" id="mmCookieModalClose" aria-label="Close cookie preferences">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="mm-cookie-modal-body">
            <div class="mm-cookie-cat">
                <div class="mm-cookie-cat-top">
                    <h4 class="mm-cookie-cat-title">Strictly Necessary Cookies</h4>
                    <span class="mm-cookie-always">Always Active</span>
                </div>
                <p>Required for sign-in sessions, CSRF protection, and core platform security. These cannot be disabled.</p>
            </div>

            <div class="mm-cookie-cat">
                <div class="mm-cookie-cat-top">
                    <h4 class="mm-cookie-cat-title">Functional Cookies</h4>
                    <label class="mm-ck-switch" aria-label="Enable functional cookies">
                        <input type="checkbox" id="mmCkFunctional">
                        <span class="mm-ck-slider"></span>
                    </label>
                </div>
                <p>Remembers optional UI selections and convenience preferences across visits.</p>
            </div>

            <div class="mm-cookie-cat">
                <div class="mm-cookie-cat-top">
                    <h4 class="mm-cookie-cat-title">Analytics Cookies</h4>
                    <label class="mm-ck-switch" aria-label="Enable analytics cookies">
                        <input type="checkbox" id="mmCkAnalytics">
                        <span class="mm-ck-slider"></span>
                    </label>
                </div>
                <p>Helps us understand page usage and improve performance and reliability.</p>
            </div>

            <div class="mm-cookie-cat">
                <div class="mm-cookie-cat-top">
                    <h4 class="mm-cookie-cat-title">Marketing Cookies</h4>
                    <label class="mm-ck-switch" aria-label="Enable marketing cookies">
                        <input type="checkbox" id="mmCkMarketing">
                        <span class="mm-ck-slider"></span>
                    </label>
                </div>
                <p>Supports promotional communications or campaign attribution when enabled.</p>
            </div>
        </div>

        <div class="mm-cookie-modal-foot">
            <button type="button" class="mm-ck-btn mm-ck-btn-outline" id="mmCookieModalReject">Reject Optional</button>
            <div class="mm-cookie-foot-right">
                <button type="button" class="mm-ck-btn mm-ck-btn-dark" id="mmCookieSavePrefs">Save My Preferences</button>
                <button type="button" class="mm-ck-btn mm-ck-btn-primary" id="mmCookieModalAccept">Accept All</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const COOKIE_NAME = 'mm_cookie_consent';
    const MAX_AGE_SECONDS = 180 * 24 * 60 * 60; // 180 days

    const banner = document.getElementById('mmCookieBanner');
    const backdrop = document.getElementById('mmCookieModalBackdrop');
    const openSettingsBtn = document.getElementById('mmCookieOpenSettings');
    const manageBtn = document.getElementById('mmCookieManage');
    const closeBtn = document.getElementById('mmCookieModalClose');

    const acceptAllBtn = document.getElementById('mmCookieAcceptAll');
    const rejectOptBtn = document.getElementById('mmCookieRejectOpt');
    const modalAcceptBtn = document.getElementById('mmCookieModalAccept');
    const modalRejectBtn = document.getElementById('mmCookieModalReject');
    const savePrefsBtn = document.getElementById('mmCookieSavePrefs');

    const chkFunctional = document.getElementById('mmCkFunctional');
    const chkAnalytics = document.getElementById('mmCkAnalytics');
    const chkMarketing = document.getElementById('mmCkMarketing');

    function readConsent() {
        try {
            const match = document.cookie.split('; ').find(row => row.startsWith(COOKIE_NAME + '='));
            if (!match) return null;
            const parsed = JSON.parse(decodeURIComponent(match.substring(COOKIE_NAME.length + 1)));
            if (!parsed || typeof parsed !== 'object') return null;
            return {
                necessary: true,
                functional: Boolean(parsed.functional),
                analytics: Boolean(parsed.analytics),
                marketing: Boolean(parsed.marketing),
                ts: parsed.ts || null
            };
        } catch (_) {
            return null;
        }
    }

    function writeConsent(prefs) {
        const record = {
            necessary: true,
            functional: Boolean(prefs.functional),
            analytics: Boolean(prefs.analytics),
            marketing: Boolean(prefs.marketing),
            ts: new Date().toISOString()
        };
        try {
            let cookie = COOKIE_NAME + '=' + encodeURIComponent(JSON.stringify(record)) +
                '; path=/; max-age=' + MAX_AGE_SECONDS + '; SameSite=Lax';
            if (window.location.protocol === 'https:') {
                cookie += '; Secure';
            }
            document.cookie = cookie;
        } catch (_) {
            // Keep UI functional even if browser blocks cookies
        }
        window.mmCookieConsent = record;
        hideBanner();
        closeModal();
        try {
            window.dispatchEvent(new CustomEvent('mm:cookie-consent-updated', { detail: record }));
        } catch (_) {}
    }

    function syncToggles(prefs) {
        const p = prefs || { functional: false, analytics: false, marketing: false };
        if (chkFunctional) chkFunctional.checked = Boolean(p.functional);
        if (chkAnalytics) chkAnalytics.checked = Boolean(p.analytics);
        if (chkMarketing) chkMarketing.checked = Boolean(p.marketing);
    }

    function showBanner() {
        if (banner) banner.classList.add('is-open');
    }

    function hideBanner() {
        if (banner) banner.classList.remove('is-open');
    }

    function openModal() {
        syncToggles(readConsent());
        if (backdrop) {
            backdrop.classList.add('is-open');
            backdrop.setAttribute('aria-hidden', 'false');
        }
        if (closeBtn) closeBtn.focus();
    }

    function closeModal() {
        if (backdrop) {
            backdrop.classList.remove('is-open');
            backdrop.setAttribute('aria-hidden', 'true');
        }
    }

    const existing = readConsent();
    window.mmCookieConsent = existing;
    if (!existing) {
        showBanner();
    }

    if (openSettingsBtn) openSettingsBtn.addEventListener('click', openModal);
    if (manageBtn) manageBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    if (backdrop) {
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && backdrop && backdrop.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (acceptAllBtn) {
        acceptAllBtn.addEventListener('click', function () {
            writeConsent({ functional: true, analytics: true, marketing: true });
        });
    }
    if (modalAcceptBtn) {
        modalAcceptBtn.addEventListener('click', function () {
            writeConsent({ functional: true, analytics: true, marketing: true });
        });
    }
    if (rejectOptBtn) {
        rejectOptBtn.addEventListener('click', function () {
            writeConsent({ functional: false, analytics: false, marketing: false });
        });
    }
    if (modalRejectBtn) {
        modalRejectBtn.addEventListener('click', function () {
            writeConsent({ functional: false, analytics: false, marketing: false });
        });
    }
    if (savePrefsBtn) {
        savePrefsBtn.addEventListener('click', function () {
            writeConsent({
                functional: chkFunctional ? chkFunctional.checked : false,
                analytics: chkAnalytics ? chkAnalytics.checked : false,
                marketing: chkMarketing ? chkMarketing.checked : false
            });
        });
    }
})();
</script>
