{{-- Privacy notice (English). Prepared under Turkish Law No. 6698 on the Protection of Personal Data, art. 10. --}}
<p class="lg-lead">Protecting your personal data is a responsibility this site carries with the same care as its archive. This notice has been prepared under the <strong>Turkish Law No. 6698 on the Protection of Personal Data</strong> (“KVKK”) and the Communiqué on the Procedures and Principles for Fulfilling the Obligation to Inform, to inform everyone who visits the website published at <strong>{{ $host }}</strong> (the “Site”) or contacts us through it.</p>

<h2 id="data-controller">Data controller</h2>
<p>Under the KVKK, the data controller is the owner of the Site, <strong>{{ $controller }}</strong> (the “Data Controller”).</p>
<dl class="lg-card">
    <div><dt>Data controller</dt><dd>{{ $controller }}</dd></div>
    <div><dt>Website</dt><dd>{{ $host }}</dd></div>
    @if ($email)<div><dt>Email</dt><dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd></div>@endif
    @if ($phone)<div><dt>Phone</dt><dd>{{ $phone }}</dd></div>@endif
    @if ($address)<div><dt>Address</dt><dd>{{ $address }}</dd></div>@endif
</dl>

<h2 id="scope">Scope</h2>
<p>This notice covers the personal data processed when you visit the Site, fill in the contact form, subscribe to the newsletter and, only if you consent, when visit statistics are collected. The Site has no membership, sales or payment features, so no data is collected for such purposes.</p>

<h2 id="data-processed">Personal data processed</h2>
<p>Only the data necessary for each purpose is processed:</p>
<div class="lg-table"><table>
    <thead><tr><th>Process</th><th>Data category</th><th>Data processed</th></tr></thead>
    <tbody>
        <tr><td>Contact form</td><td>Identity, contact, request</td><td>Full name, email address, phone number and organisation (optional), subject, message, consent date</td></tr>
        <tr><td>Newsletter</td><td>Contact, marketing permission</td><td>Email address, language preference, subscription and unsubscription dates</td></tr>
        <tr><td>Site security</td><td>Transaction security</td><td>IP address, date and time of the request, session cookies, form security token</td></tr>
        <tr><td>Visit statistics<br><small>only with your consent</small></td><td>Transaction security, usage</td><td>Anonymised IP address, pages visited, browser and device type, approximate location (city level)</td></tr>
    </tbody>
</table></div>
<p class="lg-note">Your theme (day/night), cookie choice and recent searches are stored <strong>only in your own browser</strong>; they are never sent to the server and we cannot see them.</p>
<p>Please do not write <strong>special categories of personal data</strong> (such as health, religion or political opinion) in free-text fields. Such data is not requested; if sent, it is disregarded and deleted.</p>

<h2 id="purposes">Purposes</h2>
<ul>
    <li>Receiving, assessing and answering your press, rights, event invitation and collaboration requests,</li>
    <li>If you subscribe, sending a newsletter about new pages, publications and events on the Site,</li>
    <li>Keeping the Site secure and preventing abuse, spam and attacks,</li>
    <li>If you consent, understanding how the Site is used through aggregated, anonymous statistics and improving it,</li>
    <li>Fulfilling legal obligations and protecting rights in possible disputes.</li>
</ul>

<h2 id="legal-grounds">Legal grounds</h2>
<div class="lg-table"><table>
    <thead><tr><th>Process</th><th>Legal ground under the KVKK</th></tr></thead>
    <tbody>
        <tr><td>Contact form</td><td>Legitimate interest of the data controller (art. 5/2-f); where the request concerns a contract, its establishment (art. 5/2-c)</td></tr>
        <tr><td>Newsletter</td><td>Explicit consent (art. 5/1) — which you may withdraw at any time</td></tr>
        <tr><td>Site security</td><td>Compliance with a legal obligation (art. 5/2-ç) and legitimate interest (art. 5/2-f)</td></tr>
        <tr><td>Visit statistics</td><td>Explicit consent (art. 5/1) — given with “Accept” on the cookie notice</td></tr>
        <tr><td>Disputes</td><td>Establishment, exercise or protection of a right (art. 5/2-e)</td></tr>
    </tbody>
</table></div>

<h2 id="collection">Method of collection</h2>
<p>Your personal data is collected electronically, <strong>by fully or partly automated means</strong>, through the contact and newsletter forms on the Site, the technical information your browser sends while you visit, and cookies.</p>

<h2 id="transfers">Transfers</h2>
<p>Your personal data is never sold, rented or shared with third parties for marketing. It may only be transferred, limited to the purpose, in the following cases:</p>
<ul>
    <li><strong>Service providers:</strong> the hosting provider of the Site and the email delivery provider, solely to deliver the service and acting as data processors,</li>
    <li><strong>Google LLC:</strong> only if you consent to visit statistics, with your IP address anonymised. This is a transfer abroad and relies on your explicit consent under art. 9 of the KVKK,</li>
    <li><strong>Competent public authorities:</strong> where required by law, limited to the request.</li>
</ul>

<h2 id="retention">Retention periods</h2>
<div class="lg-table"><table>
    <thead><tr><th>Data</th><th>Retention period</th></tr></thead>
    <tbody>
        <tr><td>Contact messages</td><td>Up to 2 years after the request is concluded</td></tr>
        <tr><td>Newsletter record</td><td>Until you unsubscribe; the unsubscription record is kept for 3 years as proof of consent</td></tr>
        <tr><td>Site activity logs</td><td>1 year; deleted automatically</td></tr>
        <tr><td>Session cookies</td><td>For the session (at most 2 hours)</td></tr>
        <tr><td>Backups</td><td>Within the backup cycle; deleted automatically when the cycle completes</td></tr>
    </tbody>
</table></div>
<p>When the period expires, data is deleted, destroyed or anonymised in accordance with the Regulation on the Deletion, Destruction or Anonymisation of Personal Data.</p>

<h2 id="your-rights">Your rights</h2>
<p>Under article 11 of the KVKK, you may apply to the Data Controller to:</p>
<ol class="lg-rights">
    <li>Learn whether your personal data is processed,</li>
    <li>Request information if it has been processed,</li>
    <li>Learn the purpose of processing and whether it is used accordingly,</li>
    <li>Know the third parties to whom it is transferred in Türkiye or abroad,</li>
    <li>Request its correction if it is incomplete or inaccurate,</li>
    <li>Request its deletion or destruction under the conditions of art. 7,</li>
    <li>Request that corrections, deletions or destructions be notified to the third parties it was transferred to,</li>
    <li>Object to a result against you arising exclusively from automated analysis,</li>
    <li>Claim compensation for damages arising from unlawful processing.</li>
</ol>
<p>You may also withdraw any consent at any time: the “unsubscribe” link in the newsletter and the preferences panel on the <a href="{{ $cookiesUrl }}">cookie policy</a> page exist for this purpose.</p>

<h2 id="how-to-apply">How to apply</h2>
<p>In line with the Communiqué on the Procedures and Principles of Application to the Data Controller, you may send your request, together with information identifying you,</p>
<ul>
    <li>@if ($email)to <a href="mailto:{{ $email }}">{{ $email }}</a> from the email address you have previously given us and that is registered in our systems,@else to the email address stated on the Site, from the email address you have previously given us,@endif</li>
    <li>via secure electronic signature, mobile signature or registered electronic mail (KEP),</li>
    <li>or in writing with a wet-ink signed letter.</li>
</ul>
<p>Your request will be concluded as soon as possible and <strong>within thirty days at the latest, free of charge</strong>. If the process incurs an additional cost, the tariff set by the Personal Data Protection Board may apply. If your request is rejected, the answer is insufficient or no answer is given in time, you may lodge a complaint with the Personal Data Protection Board under art. 14 of the KVKK.</p>

<h2 id="security">Security</h2>
<p>Appropriate technical and administrative measures are taken under art. 12 of the KVKK to prevent unlawful processing of and access to your data: the Site is served over an encrypted connection (HTTPS); only authorised persons access the admin panel with strong, hashed passwords; forms are protected against automated attacks; data is backed up regularly and access to backups is restricted.</p>

<h2 id="changes">Changes</h2>
<p>This notice may be updated as the law or the way the Site works changes. The current version is always published on this page; the effective date at the top shows the latest update.</p>
