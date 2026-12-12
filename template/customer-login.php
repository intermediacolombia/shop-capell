<?php
require_once __DIR__ . '/../inc/customer_auth.php';
customerStartSession();
if (customerUser($pdo)) { header('Location: ' . URLBASE . '/customer-dashboard'); exit; }
$page_title = 'Acceso de cliente | ' . NOMBRE_TIENDA;
?>
<div class="customer-auth-page">
  <div class="customer-auth-card">
    <div class="customer-auth-brand"><img src="<?= URLBASE . SITE_LOGO ?>" alt="<?= htmlspecialchars(NOMBRE_TIENDA) ?>"></div>
    <div id="customerAuthNotice" class="customer-auth-notice" hidden></div>
    <section id="customerPhoneStep">
      <span class="customer-auth-kicker">Mi cuenta</span>
      <h1>Accede a tus pedidos</h1>
      <p>Te enviaremos un código de 6 dígitos por WhatsApp para iniciar sesión sin contraseña.</p>
      <form id="customerPhoneForm" class="customer-auth-form">
        <label for="customerPhone">Número de WhatsApp</label>
        <div class="customer-phone-row"><input type="text" name="dial_code" value="+57" aria-label="Código de país"><input id="customerPhone" name="phone" type="tel" placeholder="300 000 0000" autocomplete="tel" required></div>
        <button class="btn btn-customer-auth" type="submit">Enviar código por WhatsApp <i class="fa-brands fa-whatsapp"></i></button>
      </form>
    </section>
    <section id="customerCodeStep" hidden>
      <span class="customer-auth-kicker">Verificación segura</span>
      <h1>Confirma tu número</h1>
      <p id="customerSentMessage">Te enviamos un código a tu WhatsApp.</p>
      <form id="customerCodeForm" class="customer-auth-form">
        <label for="customerCode">Código de 6 dígitos</label>
        <input id="customerCode" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
        <button class="btn btn-customer-auth" type="submit">Entrar a mi cuenta <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <button type="button" id="customerChangePhone" class="customer-auth-link">Usar otro número</button>
      <button type="button" id="customerResend" class="customer-auth-link" disabled>Solicitar un nuevo código</button>
      <small id="customerResendHint" class="customer-resend-hint"></small>
    </section>
  </div>
</div>
<style>
.customer-auth-page{min-height:65vh;display:grid;place-items:center;padding:50px 15px;background:linear-gradient(135deg,#f9f7f0,#f4edf1)}.customer-auth-card{width:min(100%,480px);padding:38px;background:#fff;border:1px solid #eee9df;border-radius:24px;box-shadow:0 18px 55px rgba(36,42,37,.12)}.customer-auth-brand{text-align:center;margin-bottom:25px}.customer-auth-brand img{width:125px;max-height:85px;object-fit:contain}.customer-auth-kicker{color:#ad8d45;font-size:.7rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}.customer-auth-card h1{margin:10px 0;color:#28342d;font-size:2rem;font-weight:800;letter-spacing:-.05em}.customer-auth-card p{color:#7d867f;line-height:1.55}.customer-auth-form{display:grid;gap:10px;margin-top:24px}.customer-auth-form label{color:#49544c;font-size:.78rem;font-weight:700}.customer-auth-form input{min-height:46px;border:1px solid #e3e6df;border-radius:11px;padding:10px 13px}.customer-phone-row{display:grid;grid-template-columns:82px 1fr;gap:8px}.customer-phone-row input:first-child{text-align:center}.btn-customer-auth{width:100%;margin-top:8px!important;padding:13px!important;border:0!important;border-radius:11px!important;background:#28362e!important;color:#fff!important;font-weight:700!important}.btn-customer-auth:hover{background:#3e5547!important}.customer-auth-link{display:block;margin:18px auto 0;border:0;background:none;color:#8c7138;font-weight:700}.customer-auth-notice{padding:12px 14px;margin-bottom:18px;border-radius:11px;background:#fff4d6;color:#715c29;font-size:.85rem}.customer-auth-notice.is-error{background:#fae7e8;color:#984f56}.customer-resend-hint{display:block;text-align:center;margin-top:12px;color:#929a93}@media(max-width:575px){.customer-auth-card{padding:28px 22px}.customer-auth-card h1{font-size:1.7rem}}
</style>
<style>
#customerResend:disabled{color:#aeb5ae;cursor:not-allowed}#customerResendHint{display:block;text-align:center;margin-top:8px;color:#929a93}
</style>
<script>
(() => { const base='<?= URLBASE ?>', phoneStep=document.getElementById('customerPhoneStep'), codeStep=document.getElementById('customerCodeStep'), notice=document.getElementById('customerAuthNotice'), phoneForm=document.getElementById('customerPhoneForm'), codeForm=document.getElementById('customerCodeForm'), phone=document.getElementById('customerPhone'), sent=document.getElementById('customerSentMessage'), hint=document.getElementById('customerResendHint'); let submittedPhone='';
  function show(msg,error=false){notice.textContent=msg;notice.hidden=!msg;notice.classList.toggle('is-error',error)}
  phoneForm.addEventListener('submit', async e=>{e.preventDefault();show('Enviando código…'); const fd=new FormData(phoneForm); const r=await fetch(base+'/actions/customer_request_otp.php',{method:'POST',body:fd}); const d=await r.json(); if(!d.ok){show(d.msg,true);return} submittedPhone=(fd.get('dial_code')||'')+fd.get('phone'); phoneStep.hidden=true;codeStep.hidden=false;sent.textContent=d.msg;show(''); if(d.retry_after) hint.textContent='Podrás solicitar otro código en 3 minutos.'; document.getElementById('customerCode').focus()});
  codeForm.addEventListener('submit',async e=>{e.preventDefault();show('Verificando…');const fd=new FormData(codeForm);fd.append('phone',submittedPhone);const r=await fetch(base+'/actions/customer_verify_otp.php',{method:'POST',body:fd});const d=await r.json();if(!d.ok){show(d.msg,true);return}location.href=base+'/customer-dashboard'});
  document.getElementById('customerChangePhone').addEventListener('click',()=>{codeStep.hidden=true;phoneStep.hidden=false;codeForm.reset();show('')});
})();
</script>
<script>
(() => {
  const base='<?= URLBASE ?>', oldForm=document.getElementById('customerPhoneForm');
  if(!oldForm) return;
  const phoneForm=oldForm.cloneNode(true); oldForm.replaceWith(phoneForm);
  const phoneStep=document.getElementById('customerPhoneStep'), codeStep=document.getElementById('customerCodeStep'), notice=document.getElementById('customerAuthNotice'), oldCodeForm=document.getElementById('customerCodeForm'), sent=document.getElementById('customerSentMessage'), hint=document.getElementById('customerResendHint'), resend=document.getElementById('customerResend');
  const codeForm=oldCodeForm.cloneNode(true); oldCodeForm.replaceWith(codeForm); let submittedPhone='', timer;
  const show=(msg,error=false)=>{notice.textContent=msg;notice.hidden=!msg;notice.classList.toggle('is-error',error)};
  const count=(seconds)=>{clearInterval(timer);resend.disabled=true;let left=seconds;const tick=()=>{if(left<=0){clearInterval(timer);resend.disabled=false;hint.textContent='Ya puedes solicitar un nuevo código.';return}hint.textContent='Solicitar un nuevo código en '+Math.floor(left/60)+':'+String(left%60).padStart(2,'0');left--};tick();timer=setInterval(tick,1000)};
  const request=async()=>{show('Enviando código…');const fd=new FormData(phoneForm);const r=await fetch(base+'/actions/customer_request_otp.php',{method:'POST',body:fd});const d=await r.json();if(!d.ok){show(d.msg,true);if(d.retry_after)count(d.retry_after);return}submittedPhone=(fd.get('dial_code')||'')+fd.get('phone');phoneStep.hidden=true;codeStep.hidden=false;sent.textContent=d.msg;show('');count(d.retry_after||180);document.getElementById('customerCode').focus()};
  phoneForm.addEventListener('submit',e=>{e.preventDefault();request()});
  codeForm.addEventListener('submit',async e=>{e.preventDefault();show('Verificando…');const fd=new FormData(codeForm);fd.append('phone',submittedPhone);const r=await fetch(base+'/actions/customer_verify_otp.php',{method:'POST',body:fd});const d=await r.json();if(!d.ok){show(d.msg,true);return}location.href=base+'/customer-dashboard'});
  resend.addEventListener('click',()=>{if(!resend.disabled)request()});
  document.getElementById('customerChangePhone').addEventListener('click',()=>{clearInterval(timer);resend.disabled=true});
})();
</script>
