<?php
require_once __DIR__ . '/../inc/customer_auth.php';
customerStartSession();
if (empty($customerModalEmbed) && customerUser($pdo)) {
    header('Location: ' . URLBASE . '/customer-dashboard');
    exit;
}
$page_title = 'Acceso de cliente | ' . NOMBRE_TIENDA;
?>
<div id="customer-login-modal" class="customer-auth-page<?= !empty($customerModalEmbed) ? ' customer-auth-global is-hidden' : '' ?>">
    <div class="customer-auth-card" style="font-size:18px">
        <a class="customer-auth-close" href="<?= !empty($customerModalEmbed) ? '#' : URLBASE . '/' ?>" aria-label="Cerrar" data-customer-login-close>&times;</a>
        <div class="customer-auth-brand"><img src="<?= URLBASE . SITE_LOGO ?>" alt="<?= htmlspecialchars(NOMBRE_TIENDA, ENT_QUOTES, 'UTF-8') ?>"></div>
        <div id="customerAuthNotice" class="customer-auth-notice" hidden></div>
        <div class="customer-auth-slides">
        <section id="customerPhoneStep" class="customer-auth-step">
            <span class="customer-auth-kicker" style="font-size:18px!important">Mi cuenta</span>
            <h1 style="font-size:32px!important;line-height:1.2!important">Accede a tus pedidos</h1>
            <p style="font-size:18px!important;line-height:1.55!important">Escribe el correo de tu cuenta. Te enviaremos un código de 6 dígitos por WhatsApp, sin contraseña.</p>
            <form id="customerPhoneForm" class="customer-auth-form">
                <label for="customerEmail" style="font-size:18px!important">Correo electrónico</label>
                <input id="customerEmail" name="email" type="email" placeholder="tu@correo.com" autocomplete="email" required style="font-size:18px!important;height:56px!important">
                <button class="btn btn-customer-auth" type="submit" style="font-size:20px!important;min-height:60px!important">Siguiente <i class="fa-solid fa-arrow-right"></i></button>
            </form>
        </section>
        <section id="customerCodeStep" class="customer-auth-step" hidden>
            <span class="customer-auth-kicker" style="font-size:18px!important">Verificación segura</span>
            <h1 style="font-size:32px!important;line-height:1.2!important">Confirma tu número</h1>
            <p id="customerSentMessage" style="font-size:18px!important;line-height:1.55!important">Te enviamos un código a tu WhatsApp.</p>
            <div id="customerSentPhone" class="customer-sent-phone" aria-live="polite"></div>
            <form id="customerCodeForm" class="customer-auth-form">
                <label for="customerCode" style="font-size:18px!important">Código de 6 dígitos</label>
                <div class="customer-otp-boxes" aria-label="Código de 6 dígitos">
                    <?php for ($i = 0; $i < 6; $i++): ?><input class="customer-otp-box" type="text" inputmode="numeric" maxlength="1" pattern="[0-9]" aria-label="Dígito <?= $i + 1 ?>" required><?php endfor; ?>
                <?php /* El valor se arma en JavaScript antes de enviar. */ ?><input id="customerCode" name="code" type="hidden">
                </div>
                <button class="btn btn-customer-auth" type="submit" style="font-size:20px!important;min-height:60px!important">Entrar a mi cuenta <i class="fa-solid fa-arrow-right"></i></button>
            </form>
      <button type="button" id="customerChangePhone" class="customer-auth-link" style="font-size:18px!important">Usar otro número</button>
            <button type="button" id="customerResend" class="customer-auth-link" style="font-size:18px!important" disabled>Solicitar un nuevo código</button>
            <small id="customerResendHint" class="customer-resend-hint" style="font-size:17px!important"></small>
        </section>
        </div>
    </div>
</div>
<style>
.customer-auth-page{position:fixed;inset:0;z-index:99999;display:grid;place-items:center;padding:24px 15px;background:rgba(31,40,35,.63);backdrop-filter:blur(7px);overflow-y:auto}.customer-auth-card{position:relative;width:min(100%,480px);padding:38px;background:#fff;border:1px solid #eee9df;border-radius:24px;box-shadow:0 24px 75px rgba(15,20,17,.3);overflow:hidden}.customer-auth-close{position:absolute;right:17px;top:13px;width:32px;height:32px;display:grid;place-items:center;border-radius:50%;color:#7e887f;background:#f4f6f2;text-decoration:none;font-size:1.45rem;line-height:1}.customer-auth-close:hover{background:#28362e;color:#fff}.customer-auth-brand{text-align:center;margin-bottom:25px}.customer-auth-brand img{width:125px;max-height:85px;object-fit:contain}.customer-auth-kicker{color:#ad8d45;font-size:.7rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}.customer-auth-card h1{margin:10px 0;color:#28342d;font-size:2rem;font-weight:800;letter-spacing:-.05em}.customer-auth-card p{color:#7d867f;line-height:1.55}.customer-auth-slides{position:relative;min-height:360px}.customer-auth-step{position:absolute;inset:0;width:100%;transition:transform .42s ease,opacity .32s ease}.customer-auth-step[hidden]{display:block;opacity:0;pointer-events:none;transform:translateX(105%)}.customer-auth-step:not([hidden]){opacity:1;transform:translateX(0)}.customer-auth-form{display:grid;gap:10px;margin-top:24px}.customer-auth-form label{color:#49544c;font-size:.78rem;font-weight:700}.customer-auth-form input{min-height:46px;border:1px solid #e3e6df;border-radius:11px;padding:10px 13px}.customer-auth-form input[type=hidden]{display:none}.customer-otp-boxes{display:flex;justify-content:center;gap:9px;margin:7px 0}.customer-otp-boxes .customer-otp-box{width:52px;height:60px;min-height:60px;padding:0;text-align:center;font-size:1.55rem;font-weight:800;color:#28362e;border:1px solid #dfe5dc;border-radius:13px;background:#fbfcfa;box-shadow:inset 0 1px 2px rgba(0,0,0,.03);transition:border-color .2s,box-shadow .2s,transform .2s}.customer-otp-boxes .customer-otp-box:focus{outline:0;border-color:#c7a957;box-shadow:0 0 0 4px rgba(199,169,87,.18);transform:translateY(-2px)}.btn-customer-auth{width:100%;margin-top:8px!important;padding:13px!important;border:0!important;border-radius:11px!important;background:#28362e!important;color:#fff!important;font-weight:700!important}.btn-customer-auth:hover{background:#3e5547!important}.customer-auth-link{display:block;margin:18px auto 0;border:0;background:none;color:#8c7138;font-weight:700}.customer-auth-notice{padding:12px 14px;margin-bottom:18px;border-radius:11px;background:#fff4d6;color:#715c29;font-size:.85rem}.customer-auth-notice.is-error{background:#fae7e8;color:#984f56}.customer-resend-hint{display:block;text-align:center;margin-top:12px;color:#929a93}.customer-auth-link:disabled{color:#aeb5ae;cursor:not-allowed}@media(max-width:575px){.customer-auth-page{padding:15px 10px}.customer-auth-card{padding:30px 22px 24px}.customer-auth-card h1{font-size:1.7rem}.customer-auth-slides{min-height:355px}.customer-otp-boxes{gap:5px}.customer-otp-boxes .customer-otp-box{width:42px;height:53px;min-height:53px}}
</style>
<style>
@keyframes customerModalBackdrop{from{opacity:0}to{opacity:1}}
@keyframes customerModalCard{0%{opacity:0;transform:translateY(22px) scale(.94)}70%{transform:translateY(-3px) scale(1.01)}100%{opacity:1;transform:translateY(0) scale(1)}}
.customer-auth-page{animation:customerModalBackdrop .3s ease both}.customer-auth-page.is-hidden{display:none!important}
.customer-auth-card{animation:customerModalCard .52s cubic-bezier(.2,.8,.2,1) both}
.customer-auth-card:before{content:'';position:absolute;inset:-2px;border-radius:26px;padding:2px;background:linear-gradient(135deg,rgba(221,198,134,.75),rgba(255,255,255,0),rgba(200,138,170,.4));-webkit-mask:linear-gradient(#fff 0 0) content-box,linear-gradient(#fff 0 0);-webkit-mask-composite:xor;mask-composite:exclude;pointer-events:none}
.customer-auth-card p{font-size:1rem;line-height:1.7}
.customer-auth-form label{font-size:.95rem}
.customer-auth-form input:not([type=hidden]){font-size:1rem;min-height:52px}
.btn-customer-auth{font-size:1rem!important;min-height:52px}
.customer-auth-link{font-size:.92rem}
.customer-auth-notice{font-size:.95rem;line-height:1.5}
.customer-resend-hint{font-size:.9rem}
@media(max-width:575px){.customer-auth-card p{font-size:.95rem}.customer-auth-form label{font-size:.9rem}.customer-auth-form input:not([type=hidden]){font-size:.95rem}.btn-customer-auth{font-size:.95rem!important}}
</style>
<style>.customer-login-modal-holder{display:contents!important}</style>
<style>
#customer-login-modal .customer-auth-kicker{display:block!important;font-size:1rem!important;line-height:1.4!important;letter-spacing:.12em!important}
#customer-login-modal.code-active .customer-auth-slides{min-height:500px!important}
#customer-login-modal .customer-auth-step:not([hidden]){z-index:3!important;visibility:visible!important}
#customer-login-modal .customer-auth-step[hidden]{visibility:hidden!important}
#customer-login-modal .customer-auth-card h1{font-size:2.65rem!important;line-height:1.12!important;margin:14px 0!important}
#customer-login-modal .customer-auth-card p{font-size:1.22rem!important;line-height:1.65!important}
#customer-login-modal .customer-auth-form label{font-size:1.12rem!important;line-height:1.4!important}
#customer-login-modal .customer-auth-form input[type=email],#customer-login-modal .customer-otp-box{font-size:1.2rem!important}
#customer-login-modal .customer-auth-form input[type=email]{height:58px!important;padding:14px 16px!important}
#customer-login-modal .btn-customer-auth{font-size:1.08rem!important;line-height:1.3!important}
#customer-login-modal .btn-customer-auth{min-height:60px!important;padding:16px 20px!important}
#customer-login-modal #customerPhoneForm .btn-customer-auth{font-size:1.4rem!important;font-weight:800!important;letter-spacing:.01em!important;min-height:64px!important}
#customer-login-modal .customer-auth-link{font-size:1.12rem!important;line-height:1.4!important;min-height:44px!important;padding:8px 12px!important}
#customer-login-modal .customer-auth-notice{font-size:1rem!important}
#customer-login-modal .customer-resend-hint{font-size:.98rem!important}
.customer-sent-phone{margin:12px 0 20px;padding:13px 15px;border-radius:11px;background:#f5f8f2;color:#405448;font-size:1rem;font-weight:800;text-align:center}
@media(max-width:575px){#customer-login-modal .customer-auth-kicker{font-size:.9rem!important}#customer-login-modal .customer-auth-card h1{font-size:2.05rem!important}#customer-login-modal .customer-auth-card p{font-size:1.08rem!important}#customer-login-modal .customer-auth-form label{font-size:1rem!important}#customer-login-modal .btn-customer-auth{font-size:1.12rem!important;min-height:58px!important}#customer-login-modal #customerPhoneForm .btn-customer-auth{font-size:1.28rem!important;min-height:62px!important}#customer-login-modal .customer-auth-link{font-size:1.05rem!important}#customer-login-modal.code-active .customer-auth-slides{min-height:520px!important}}
</style>
<script>
(() => {
    const base = '<?= URLBASE ?>';
    const phoneStep = document.getElementById('customerPhoneStep');
    const codeStep = document.getElementById('customerCodeStep');
    const notice = document.getElementById('customerAuthNotice');
    const phoneForm = document.getElementById('customerPhoneForm');
    const codeForm = document.getElementById('customerCodeForm');
    const sent = document.getElementById('customerSentMessage');
    const sentPhone = document.getElementById('customerSentPhone');
    const resend = document.getElementById('customerResend');
    const hint = document.getElementById('customerResendHint');
    const otpBoxes = [...document.querySelectorAll('.customer-otp-box')];
    const codeInput = document.getElementById('customerCode');
    let submittedPhone = '';
    let timer = null;
    document.querySelectorAll('[data-customer-login-open]').forEach((link) => link.addEventListener('click', (event) => { event.preventDefault(); document.getElementById('customer-login-modal')?.classList.remove('is-hidden'); }));
    document.querySelectorAll('[data-customer-login-close]').forEach((link) => link.addEventListener('click', (event) => { if (link.getAttribute('href') === '#') { event.preventDefault(); document.getElementById('customer-login-modal')?.classList.add('is-hidden'); } }));
    document.getElementById('customer-login-modal')?.addEventListener('click', (event) => { if (event.target.id === 'customer-login-modal' && document.getElementById('customer-login-modal').classList.contains('customer-auth-global')) document.getElementById('customer-login-modal').classList.add('is-hidden'); });
    const show = (message, error = false) => { notice.textContent = message; notice.hidden = !message; notice.classList.toggle('is-error', error); };
    const countdown = (seconds) => {
        clearInterval(timer); resend.disabled = true; let remaining = Math.max(0, Number(seconds) || 180);
        const tick = () => { if (remaining <= 0) { clearInterval(timer); resend.disabled = false; hint.textContent = 'Ya puedes solicitar un nuevo código.'; return; } hint.textContent = 'Solicitar un nuevo código en ' + Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0'); remaining -= 1; };
        tick(); timer = setInterval(tick, 1000);
    };
    const request = async () => {
        show('Enviando código…'); const formData = new FormData(phoneForm);
        try {
            const response = await fetch(base + '/actions/customer_request_otp.php', { method: 'POST', body: formData }); const data = await response.json();
            if (!data.ok) { show(data.msg || 'No pudimos enviar el código.', true); if (data.retry_after) countdown(data.retry_after); return; }
            submittedPhone = data.phone_key || ''; phoneStep.hidden = false; codeStep.hidden = false; phoneStep.style.opacity = '0'; phoneStep.style.transform = 'translateX(-105%)'; codeStep.style.opacity = '1'; codeStep.style.transform = 'translateX(0)'; document.getElementById('customer-login-modal').classList.add('code-active'); sent.textContent = data.msg; sentPhone.textContent = data.masked_phone ? 'Código enviado al WhatsApp: ' + data.masked_phone : ''; show(''); countdown(data.retry_after || 180); otpBoxes[0]?.focus();
        } catch (error) { show('No pudimos conectar con el servidor. Intenta nuevamente.', true); }
    };
    phoneForm.addEventListener('submit', (event) => { event.preventDefault(); request(); });
    resend.addEventListener('click', () => { if (!resend.disabled) request(); });
    codeForm.addEventListener('submit', async (event) => {
        event.preventDefault(); codeInput.value = otpBoxes.map((box) => box.value).join(''); if (!/^\d{6}$/.test(codeInput.value)) { show('Escribe los 6 dígitos del código.', true); return; } show('Verificando código…'); const formData = new FormData(codeForm); formData.append('phone', submittedPhone);
        try { const response = await fetch(base + '/actions/customer_verify_otp.php', { method: 'POST', body: formData }); const data = await response.json(); if (!data.ok) { show(data.msg || 'El código no es válido.', true); return; } window.location.href = base + '/customer-dashboard'; }
        catch (error) { show('No pudimos validar el código. Intenta nuevamente.', true); }
    });
    otpBoxes.forEach((box, index) => {
        box.addEventListener('input', () => { box.value = box.value.replace(/\D/g, '').slice(0, 1); if (box.value && otpBoxes[index + 1]) otpBoxes[index + 1].focus(); });
        box.addEventListener('keydown', (event) => { if (event.key === 'Backspace' && !box.value && otpBoxes[index - 1]) otpBoxes[index - 1].focus(); });
        box.addEventListener('paste', (event) => { const value = (event.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6); if (!value) return; event.preventDefault(); otpBoxes.forEach((item, itemIndex) => { item.value = value[itemIndex] || ''; }); otpBoxes[Math.min(value.length, 6) - 1]?.focus(); });
    });
    document.getElementById('customerChangePhone').addEventListener('click', () => { clearInterval(timer); codeStep.hidden = true; phoneStep.hidden = false; phoneStep.style.opacity = '1'; phoneStep.style.transform = 'translateX(0)'; codeStep.style.opacity = ''; codeStep.style.transform = ''; document.getElementById('customer-login-modal').classList.remove('code-active'); codeForm.reset(); otpBoxes.forEach((box) => { box.value = ''; }); resend.disabled = true; hint.textContent = ''; sentPhone.textContent = ''; show(''); });
})();
</script>
