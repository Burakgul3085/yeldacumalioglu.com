{{-- Çerez politikası (Türkçe). KVKK ve Kişisel Verileri Koruma Kurumu’nun Çerez Uygulamaları Hakkında Rehberi esas alınmıştır. --}}
<p class="lg-lead">Bu Site, sizi tanımak ya da izlemek için değil, <strong>çalışabilmek</strong> için çerezlere ihtiyaç duyar. Bu politika; <strong>{{ $host }}</strong> adresindeki Site’de hangi çerezlerin ve benzeri teknolojilerin kullanıldığını, neden kullanıldığını ve tercihlerinizi nasıl yönetebileceğinizi açıklar. Kişisel verilerinizin işlenmesine ilişkin ayrıntılar için <a href="{{ $privacyUrl }}">KVKK aydınlatma metnine</a> bakabilirsiniz.</p>

<h2 id="cerez-nedir">Çerez nedir?</h2>
<p>Çerezler, ziyaret ettiğiniz bir sitenin tarayıcınıza kaydettiği küçük metin dosyalarıdır. Site’ye yeniden geldiğinizde tarayıcınız bu dosyaları siteye geri gönderir; böylece örneğin oturumunuzun güvenliği sağlanabilir. Bu politikada, aynı amaçla tarayıcınızda bilgi saklayan <strong>yerel depolama</strong> (localStorage) gibi benzeri teknolojiler de “çerez” kapsamında anlatılmıştır.</p>

<h2 id="tercihiniz">Tercihiniz</h2>
<p>Zorunlu çerezler dışındaki hiçbir çerez, siz onay vermeden çalışmaz. Site’ye ilk girişinizde gösterilen bildirimde yaptığınız seçimi aşağıdan dilediğiniz an değiştirebilirsiniz:</p>
@include('legal.partials.consent')

<h2 id="kullanilan-cerezler">Kullanılan çerezler</h2>
<h3>Zorunlu çerezler <span class="lg-tag">Her zaman açık</span></h3>
<p>Site’nin güvenli ve doğru çalışması için gereklidir; kapatılamaz. Kişisel tercihlerinizi hatırlamanın ötesinde bir amaçla kullanılmaz.</p>
<div class="lg-table"><table>
    <thead><tr><th>Ad</th><th>Tür</th><th>Amaç</th><th>Süre</th></tr></thead>
    <tbody>
        <tr><td><code>{{ $sessionCookie }}</code></td><td>Birinci taraf çerez</td><td>Oturumun güvenliği; form gönderimlerinin size ait olduğunun doğrulanması</td><td>2 saat</td></tr>
        <tr><td><code>XSRF-TOKEN</code></td><td>Birinci taraf çerez</td><td>Formlara yönelik sahte istek (CSRF) saldırılarının önlenmesi</td><td>2 saat</td></tr>
        <tr><td><code>yc-consent</code></td><td>Yerel depolama</td><td>Çerez tercihinizin hatırlanması</td><td>Siz silene kadar</td></tr>
    </tbody>
</table></div>

<h3>Tercih kayıtları <span class="lg-tag">Yalnızca tarayıcınızda</span></h3>
<p>Kullanımınızı kolaylaştıran bu kayıtlar sunucuya gönderilmez, tarafımızca görülemez ve hiçbir kişiyle paylaşılmaz.</p>
<div class="lg-table"><table>
    <thead><tr><th>Ad</th><th>Tür</th><th>Amaç</th><th>Süre</th></tr></thead>
    <tbody>
        <tr><td><code>yc-theme</code></td><td>Yerel depolama</td><td>Gece / gündüz görünüm seçiminiz</td><td>Siz silene kadar</td></tr>
        <tr><td><code>yc-recent-search</code></td><td>Yerel depolama</td><td>Arama kutusunda son aramalarınızın gösterilmesi (en fazla 6)</td><td>Siz silene kadar</td></tr>
    </tbody>
</table></div>

<h3>İstatistik çerezleri <span class="lg-tag is-opt">Yalnızca onayınızla</span></h3>
<p>“Kabul et” seçeneğini işaretlerseniz, Site’nin hangi sayfalarının ilgi gördüğünü toplu olarak anlamak için Google Analytics kullanılır. IP adresiniz anonimleştirilir; sizi kişisel olarak tanımlamaya yönelik bir işlem yapılmaz ve reklam amaçlı kullanılmaz.</p>
<div class="lg-table"><table>
    <thead><tr><th>Ad</th><th>Sağlayıcı</th><th>Amaç</th><th>Süre</th></tr></thead>
    <tbody>
        <tr><td><code>_ga</code></td><td>Google LLC</td><td>Ziyaretlerin tekil olarak sayılması</td><td>2 yıl</td></tr>
        <tr><td><code>_ga_*</code></td><td>Google LLC</td><td>Oturum durumunun ve süresinin ölçülmesi</td><td>2 yıl</td></tr>
    </tbody>
</table></div>

<h3>Dış içerikler <span class="lg-tag is-opt">Yalnızca onayınızla ya da sizin tıklamanızla</span></h3>
<p>Bazı sayfalarda başka hizmetlerin içerikleri gösterilir. Bu içerikler siz onay vermeden ya da kendiniz başlatmadan yüklenmez:</p>
<ul>
    <li><strong>Google Haritalar</strong> — iletişim sayfasındaki harita; onay vermeniz ya da “haritayı göster” seçeneğine tıklamanız hâlinde yüklenir,</li>
    <li><strong>YouTube</strong> — arşivdeki videolar, çerez kullanmayan <em>youtube-nocookie.com</em> oynatıcısıyla gösterilir,</li>
    <li><strong>Vimeo</strong> — arşivdeki videolar, izlemeyi kapatan <em>“do not track”</em> ayarıyla gösterilir.</li>
</ul>
<p>Bu hizmetler yüklendiğinde kendi çerez ve gizlilik politikalarına tabidir.</p>

<h2 id="hukuki-sebep">Hukuki sebep</h2>
<p>Zorunlu çerezler, Site’nin sunulabilmesi ve güvenliğinin sağlanması için veri sorumlusunun meşru menfaatine (KVKK md. 5/2-f) dayanır. İstatistik çerezleri ve dış içerikler ise <strong>açık rızanıza</strong> (KVKK md. 5/1) dayanır; rızanızı yukarıdaki tercih panelinden dilediğiniz an geri alabilirsiniz. Rızanızı geri almanız, o ana kadar yapılan işlemlerin hukuka uygunluğunu etkilemez.</p>

<h2 id="tarayici">Tarayıcınızdan yönetme</h2>
<p>Çerezleri tarayıcınızın ayarlarından da silebilir veya engelleyebilirsiniz. Chrome, Safari, Firefox ve Edge’de bu ayarlar genellikle <em>Ayarlar › Gizlilik ve güvenlik › Çerezler ve site verileri</em> bölümünde yer alır. Zorunlu çerezleri engellemeniz hâlinde iletişim ve bülten formları çalışmayabilir.</p>

<h2 id="degisiklikler">Değişiklikler ve iletişim</h2>
<p>Bu politika, Site’de kullanılan teknolojiler değiştikçe güncellenir; güncel hâli her zaman bu sayfadadır. Sorularınız için @if ($email)<a href="mailto:{{ $email }}">{{ $email }}</a> adresine yazabilirsiniz.@else Site’deki iletişim formunu kullanabilirsiniz.@endif</p>
