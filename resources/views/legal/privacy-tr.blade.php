{{-- KVKK aydınlatma metni (Türkçe). 6698 sayılı Kanun md. 10 ve Aydınlatma Yükümlülüğü Tebliği esas alınmıştır. --}}
<p class="lg-lead">Kişisel verilerinizin korunması, bu sitenin bir arşiv kadar özenle taşıdığı bir sorumluluktur. Bu metin, <strong>6698 sayılı Kişisel Verilerin Korunması Kanunu</strong> (“KVKK”) ile Aydınlatma Yükümlülüğünün Yerine Getirilmesinde Uyulacak Usul ve Esaslar Hakkında Tebliğ uyarınca, <strong>{{ $host }}</strong> adresinde yayımlanan internet sitesini (“Site”) ziyaret eden ve Site üzerinden bizimle iletişime geçen kişileri bilgilendirmek amacıyla hazırlanmıştır.</p>

<h2 id="veri-sorumlusu">Veri sorumlusu</h2>
<p>KVKK kapsamında veri sorumlusu, Site’nin sahibi <strong>{{ $controller }}</strong>’dur (“Veri Sorumlusu”).</p>
<dl class="lg-card">
    <div><dt>Veri sorumlusu</dt><dd>{{ $controller }}</dd></div>
    <div><dt>İnternet sitesi</dt><dd>{{ $host }}</dd></div>
    @if ($email)<div><dt>E-posta</dt><dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd></div>@endif
    @if ($phone)<div><dt>Telefon</dt><dd>{{ $phone }}</dd></div>@endif
    @if ($address)<div><dt>Adres</dt><dd>{{ $address }}</dd></div>@endif
</dl>

<h2 id="kapsam">Kapsam</h2>
<p>Bu aydınlatma metni; Site’nin ziyaret edilmesi, iletişim formunun doldurulması, e-bültene abone olunması ve onay verilmesi hâlinde ziyaret istatistiklerinin toplanması süreçlerinde işlenen kişisel verileri kapsar. Site’de üyelik, satış veya ödeme işlemi bulunmamaktadır; dolayısıyla bu amaçlarla herhangi bir veri toplanmaz.</p>

<h2 id="islenen-veriler">İşlenen kişisel veriler</h2>
<p>Yalnızca amaç için gerekli olan veriler işlenir. Hangi verinin hangi durumda işlendiği aşağıda gösterilmiştir:</p>
<div class="lg-table"><table>
    <thead><tr><th>Süreç</th><th>Veri kategorisi</th><th>İşlenen veriler</th></tr></thead>
    <tbody>
        <tr><td>İletişim formu</td><td>Kimlik, iletişim, talep</td><td>Ad soyad, e-posta adresi, telefon numarası ve kurum adı (isteğe bağlı), konu, mesaj içeriği, onay tarihi</td></tr>
        <tr><td>E-bülten</td><td>İletişim, pazarlama izni</td><td>E-posta adresi, dil tercihi, abonelik ve abonelikten çıkış tarihleri</td></tr>
        <tr><td>Site güvenliği</td><td>İşlem güvenliği</td><td>IP adresi, işlem tarihi ve saati, oturum çerezleri, form güvenlik anahtarı</td></tr>
        <tr><td>Ziyaret istatistikleri<br><small>yalnızca onayınızla</small></td><td>İşlem güvenliği, kullanım bilgisi</td><td>Anonimleştirilmiş IP adresi, ziyaret edilen sayfalar, tarayıcı ve cihaz türü, yaklaşık konum (şehir düzeyi)</td></tr>
    </tbody>
</table></div>
<p class="lg-note">Tema (gece/gündüz), çerez tercihi ve son aramalarınız yalnızca <strong>kendi tarayıcınızda</strong> saklanır; sunucuya gönderilmez ve tarafımızca görülemez.</p>
<p>Formlardaki serbest metin alanlarına sağlık, din, siyasi düşünce gibi <strong>özel nitelikli kişisel veriler</strong> yazmamanızı rica ederiz. Bu tür veriler talep edilmez; iletilmesi hâlinde dikkate alınmaz ve silinir.</p>

<h2 id="amaclar">İşleme amaçları</h2>
<ul>
    <li>Basın, yayın hakları, etkinlik daveti ve iş birliği taleplerinizin alınması, değerlendirilmesi ve yanıtlanması,</li>
    <li>Abone olmanız hâlinde Site’deki yeni sayfalar, yayınlar ve etkinlikler hakkında e-bülten gönderilmesi,</li>
    <li>Site’nin güvenliğinin sağlanması; kötüye kullanım, istenmeyen ileti (spam) ve saldırıların önlenmesi,</li>
    <li>Onay vermeniz hâlinde, Site’nin nasıl kullanıldığının toplu ve anonim istatistiklerle anlaşılması ve iyileştirilmesi,</li>
    <li>Hukuki yükümlülüklerin yerine getirilmesi ve olası uyuşmazlıklarda hakların korunması.</li>
</ul>

<h2 id="hukuki-sebepler">Hukuki sebepler</h2>
<div class="lg-table"><table>
    <thead><tr><th>Süreç</th><th>KVKK’daki hukuki sebep</th></tr></thead>
    <tbody>
        <tr><td>İletişim formu</td><td>Veri sorumlusunun meşru menfaati için zorunlu olması (md. 5/2-f); talebin bir sözleşmenin kurulmasına ilişkin olması hâlinde sözleşmenin kurulması (md. 5/2-c)</td></tr>
        <tr><td>E-bülten</td><td>Açık rıza (md. 5/1) — dilediğiniz an geri alabilirsiniz</td></tr>
        <tr><td>Site güvenliği</td><td>Hukuki yükümlülüğün yerine getirilmesi (md. 5/2-ç) ve meşru menfaat (md. 5/2-f)</td></tr>
        <tr><td>Ziyaret istatistikleri</td><td>Açık rıza (md. 5/1) — çerez bildirimindeki “Kabul et” seçimiyle</td></tr>
        <tr><td>Uyuşmazlıklar</td><td>Bir hakkın tesisi, kullanılması veya korunması (md. 5/2-e)</td></tr>
    </tbody>
</table></div>

<h2 id="toplama-yontemi">Toplama yöntemi</h2>
<p>Kişisel verileriniz; Site’deki iletişim ve e-bülten formlarını doldurmanız, Site’yi ziyaret etmeniz sırasında tarayıcınızın ilettiği teknik bilgiler ve çerezler aracılığıyla, <strong>tamamen veya kısmen otomatik yollarla</strong> elektronik ortamda toplanır.</p>

<h2 id="aktarim">Aktarım</h2>
<p>Kişisel verileriniz satılmaz, kiralanmaz ve pazarlama amacıyla üçüncü kişilerle paylaşılmaz. Veriler yalnızca aşağıdaki durumlarda ve amaçla sınırlı olarak aktarılabilir:</p>
<ul>
    <li><strong>Hizmet sağlayıcılar:</strong> Site’nin barındırıldığı sunucu hizmeti ile e-posta gönderim hizmeti sağlayıcıları; yalnızca hizmetin teknik olarak sunulması amacıyla ve veri işleyen sıfatıyla,</li>
    <li><strong>Google LLC:</strong> Yalnızca ziyaret istatistiklerine onay vermeniz hâlinde, IP adresi anonimleştirilerek. Bu aktarım yurt dışına yapılan bir aktarımdır ve KVKK md. 9 kapsamında açık rızanıza dayanır,</li>
    <li><strong>Yetkili kamu kurum ve kuruluşları:</strong> Mevzuattan doğan bir talep veya yükümlülük bulunması hâlinde, talep ile sınırlı olarak.</li>
</ul>

<h2 id="saklama">Saklama süreleri</h2>
<div class="lg-table"><table>
    <thead><tr><th>Veri</th><th>Saklama süresi</th></tr></thead>
    <tbody>
        <tr><td>İletişim mesajları</td><td>Talebin sonuçlanmasından itibaren en fazla 2 yıl</td></tr>
        <tr><td>E-bülten kaydı</td><td>Abonelikten çıkana kadar; çıkış kaydı, onayın ispatı amacıyla 3 yıl</td></tr>
        <tr><td>Site işlem günlükleri</td><td>1 yıl; süre dolunca kendiliğinden silinir</td></tr>
        <tr><td>Oturum çerezleri</td><td>Oturum süresince (en fazla 2 saat)</td></tr>
        <tr><td>Yedekler</td><td>Yedekleme döngüsü içinde; döngü tamamlandığında kendiliğinden silinir</td></tr>
    </tbody>
</table></div>
<p>Süresi dolan veriler, Kişisel Verilerin Silinmesi, Yok Edilmesi veya Anonim Hale Getirilmesi Hakkında Yönetmelik’e uygun olarak silinir, yok edilir veya anonim hâle getirilir.</p>

<h2 id="haklariniz">Haklarınız</h2>
<p>KVKK’nın 11. maddesi uyarınca Veri Sorumlusuna başvurarak:</p>
<ol class="lg-rights">
    <li>Kişisel verilerinizin işlenip işlenmediğini öğrenme,</li>
    <li>İşlenmişse buna ilişkin bilgi talep etme,</li>
    <li>İşlenme amacını ve bunların amacına uygun kullanılıp kullanılmadığını öğrenme,</li>
    <li>Yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme,</li>
    <li>Eksik veya yanlış işlenmişse düzeltilmesini isteme,</li>
    <li>KVKK md. 7’deki şartlar çerçevesinde silinmesini veya yok edilmesini isteme,</li>
    <li>Düzeltme, silme ve yok etme işlemlerinin, verilerin aktarıldığı üçüncü kişilere bildirilmesini isteme,</li>
    <li>Münhasıran otomatik sistemlerle analiz edilmesi suretiyle aleyhinize bir sonucun ortaya çıkmasına itiraz etme,</li>
    <li>Kanuna aykırı işlenmesi sebebiyle zarara uğramanız hâlinde zararın giderilmesini talep etme</li>
</ol>
<p>haklarına sahipsiniz. Açık rızaya dayanan işlemler için verdiğiniz onayı da dilediğiniz an geri alabilirsiniz: e-bültendeki “abonelikten çık” bağlantısı ve <a href="{{ $cookiesUrl }}">çerez politikası</a> sayfasındaki tercih paneli bu amaçla hazırlanmıştır.</p>

<h2 id="basvuru">Başvuru yöntemi</h2>
<p>Haklarınıza ilişkin taleplerinizi, Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ’e uygun olarak; kimliğinizi tespit edici bilgilerle birlikte</p>
<ul>
    <li>@if ($email)<a href="mailto:{{ $email }}">{{ $email }}</a> adresine, daha önce bize bildirdiğiniz ve sistemlerimizde kayıtlı e-posta adresinizden,@else Site’de belirtilen e-posta adresine, daha önce bize bildirdiğiniz ve sistemlerimizde kayıtlı e-posta adresinizden,@endif</li>
    <li>güvenli elektronik imza, mobil imza ya da kayıtlı elektronik posta (KEP) yoluyla,</li>
    <li>veya ıslak imzalı bir dilekçe ile yazılı olarak</li>
</ul>
<p>iletebilirsiniz. Başvurunuz, niteliğine göre en kısa sürede ve <strong>en geç otuz gün içinde ücretsiz</strong> olarak sonuçlandırılır. İşlemin ayrıca bir maliyet gerektirmesi hâlinde Kişisel Verileri Koruma Kurulu’nca belirlenen tarife uygulanabilir. Başvurunuzun reddedilmesi, verilen cevabı yetersiz bulmanız veya süresinde cevap verilmemesi hâlinde KVKK md. 14 uyarınca Kişisel Verileri Koruma Kurulu’na şikâyette bulunabilirsiniz.</p>

<h2 id="guvenlik">Güvenlik</h2>
<p>Kişisel verilerinizin hukuka aykırı işlenmesini ve erişilmesini önlemek için KVKK md. 12 kapsamında uygun teknik ve idari tedbirler alınır: Site’ye şifreli bağlantı (HTTPS) ile erişilir; yönetim paneline yalnızca yetkili kişiler güçlü ve şifrelenmiş parolalarla girer; formlar otomatik saldırılara karşı korunur; veriler düzenli olarak yedeklenir ve yedeklere erişim sınırlandırılır.</p>

<h2 id="degisiklikler">Değişiklikler</h2>
<p>Bu metin, mevzuatta veya Site’nin işleyişinde meydana gelen değişikliklere göre güncellenebilir. Güncel metin her zaman bu sayfada yayımlanır; sayfanın başındaki yürürlük tarihi son güncellemeyi gösterir.</p>
