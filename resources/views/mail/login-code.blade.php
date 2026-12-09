<x-mail::message>
<x-slot:preheader>Panel giriş kodunuz: {{ $code }} — {{ $minutes }} dakika geçerli.</x-slot:preheader>
<p class="eyebrow">Yönetim paneli</p>
<h1>Giriş <em>kodunuz</em></h1>
<p>Merhaba {{ $name }}, {{ $site }} yönetim paneline giriş için doğrulama kodunuz aşağıda. Kodu giriş ekranındaki alana yazın.</p>
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:30px 0 30px;"><tr><td align="center" style="background-color:#F3EEE4;border-top:1px solid #A8864A;border-bottom:1px solid #A8864A;padding:26px 10px 24px;text-align:center;"><p style="margin:0 0 8px;font-size:11px;font-weight:600;letter-spacing:3px;text-transform:uppercase;color:#A8864A;text-align:center;">Doğrulama kodu</p><p style="margin:0;font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;font-size:42px;font-weight:300;line-height:1;letter-spacing:14px;color:#17130F;font-variant-numeric:lining-nums tabular-nums;text-align:center;padding-left:14px;">{{ $code }}</p><p style="margin:12px 0 0;font-size:13px;color:#847969;text-align:center;">{{ $minutes }} dakika geçerli · tek kullanımlık</p></td></tr></table>
<p>Kodu girdiğiniz tarayıcı <strong>30 gün</strong> hatırlanır; bu sürede aynı tarayıcıdan girerken kod istenmez.</p>
<x-slot:subcopy>
<strong>Bu girişi siz yapmadıysanız</strong> şifreniz başkasının elinde olabilir: panel şifrenizi hemen değiştirin. Bu kodu kimseyle paylaşmayın; sizden kod isteyen kimseye vermeyin.
</x-slot:subcopy>
</x-mail::message>
