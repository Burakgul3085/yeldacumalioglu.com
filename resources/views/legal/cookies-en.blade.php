{{-- Cookie policy (English). Based on the KVKK and the Personal Data Protection Authority’s Guide on Cookie Practices. --}}
<p class="lg-lead">This Site needs cookies to <strong>work</strong>, not to know or follow you. This policy explains which cookies and similar technologies are used on the Site at <strong>{{ $host }}</strong>, why, and how you can manage your choices. For details on how your personal data is processed, see the <a href="{{ $privacyUrl }}">privacy notice</a>.</p>

<h2 id="what-are-cookies">What are cookies?</h2>
<p>Cookies are small text files that a website stores in your browser. When you return, your browser sends them back so that, for example, your session can be kept secure. In this policy, similar technologies that store information in your browser for the same purpose, such as <strong>local storage</strong>, are also described as “cookies”.</p>

<h2 id="your-choice">Your choice</h2>
<p>No cookie other than the essential ones runs without your consent. You can change the choice you made on the notice shown at your first visit at any time below:</p>
@include('legal.partials.consent')

<h2 id="cookies-used">Cookies used</h2>
<h3>Essential cookies <span class="lg-tag">Always on</span></h3>
<p>Required for the Site to work securely and correctly; they cannot be switched off and are not used for any other purpose.</p>
<div class="lg-table"><table>
    <thead><tr><th>Name</th><th>Type</th><th>Purpose</th><th>Duration</th></tr></thead>
    <tbody>
        <tr><td><code>{{ $sessionCookie }}</code></td><td>First-party cookie</td><td>Session security; verifying that form submissions come from you</td><td>2 hours</td></tr>
        <tr><td><code>XSRF-TOKEN</code></td><td>First-party cookie</td><td>Preventing cross-site request forgery (CSRF) on forms</td><td>2 hours</td></tr>
        <tr><td><code>yc-consent</code></td><td>Local storage</td><td>Remembering your cookie choice</td><td>Until you delete it</td></tr>
    </tbody>
</table></div>

<h3>Preference records <span class="lg-tag">Only in your browser</span></h3>
<p>These records make the Site easier to use. They are never sent to the server, cannot be seen by us and are shared with no one.</p>
<div class="lg-table"><table>
    <thead><tr><th>Name</th><th>Type</th><th>Purpose</th><th>Duration</th></tr></thead>
    <tbody>
        <tr><td><code>yc-theme</code></td><td>Local storage</td><td>Your day / night appearance choice</td><td>Until you delete it</td></tr>
        <tr><td><code>yc-recent-search</code></td><td>Local storage</td><td>Showing your recent searches in the search box (up to 6)</td><td>Until you delete it</td></tr>
    </tbody>
</table></div>

<h3>Statistics cookies <span class="lg-tag is-opt">Only with your consent</span></h3>
<p>If you choose “Accept”, Google Analytics is used to understand, in aggregate, which pages of the Site are of interest. Your IP address is anonymised; nothing is done to identify you personally and nothing is used for advertising.</p>
<div class="lg-table"><table>
    <thead><tr><th>Name</th><th>Provider</th><th>Purpose</th><th>Duration</th></tr></thead>
    <tbody>
        <tr><td><code>_ga</code></td><td>Google LLC</td><td>Counting visits as unique</td><td>2 years</td></tr>
        <tr><td><code>_ga_*</code></td><td>Google LLC</td><td>Measuring session state and length</td><td>2 years</td></tr>
    </tbody>
</table></div>

<h3>External content <span class="lg-tag is-opt">Only with your consent or your click</span></h3>
<p>Some pages show content from other services. It is not loaded unless you consent or start it yourself:</p>
<ul>
    <li><strong>Google Maps</strong> — the map on the contact page; loaded if you consent or click “Show the map”,</li>
    <li><strong>YouTube</strong> — archive videos are shown with the cookie-less <em>youtube-nocookie.com</em> player,</li>
    <li><strong>Vimeo</strong> — archive videos are shown with the <em>“do not track”</em> setting enabled.</li>
</ul>
<p>Once loaded, these services are subject to their own cookie and privacy policies.</p>

<h2 id="legal-ground">Legal ground</h2>
<p>Essential cookies rely on the data controller’s legitimate interest in providing and securing the Site (KVKK art. 5/2-f). Statistics cookies and external content rely on your <strong>explicit consent</strong> (KVKK art. 5/1), which you can withdraw at any time from the panel above. Withdrawal does not affect the lawfulness of processing carried out before it.</p>

<h2 id="browser">Managing them in your browser</h2>
<p>You can also delete or block cookies from your browser settings. In Chrome, Safari, Firefox and Edge these are usually under <em>Settings › Privacy and security › Cookies and site data</em>. If you block essential cookies, the contact and newsletter forms may not work.</p>

<h2 id="changes">Changes and contact</h2>
<p>This policy is updated as the technologies used on the Site change; the current version is always on this page. For any questions, @if ($email)write to <a href="mailto:{{ $email }}">{{ $email }}</a>.@else please use the contact form on the Site.@endif</p>
