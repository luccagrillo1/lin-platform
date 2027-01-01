/* Verified business (0.78.0). Ported from the lis-verified-lab mockups:
   06 form with a live card preview, 11 List your business (pine split + table), 10 How it works (scroll story),
   03 corner tag on All Listings. Config: window.LIS_VF (printed by includes/verified.php). */
(function () {
  var C = window.LIS_VF || {};
  var reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var SEAL = 'M12.0 0.8L13.0 1.1L13.8 1.7L14.5 2.5L15.2 3.1L16.0 3.4L16.9 3.5L18.0 3.4L19.1 3.6L19.9 4.1L20.4 4.9L20.6 6.0L20.5 7.1L20.6 8.0L20.9 8.8L21.5 9.5L22.3 10.2L22.9 11.0L23.2 12.0L22.9 13.0L22.3 13.8L21.5 14.5L20.9 15.2L20.6 16.0L20.5 16.9L20.6 18.0L20.4 19.1L19.9 19.9L19.1 20.4L18.0 20.6L16.9 20.5L16.0 20.6L15.2 20.9L14.5 21.5L13.8 22.3L13.0 22.9L12.0 23.2L11.0 22.9L10.2 22.3L9.5 21.5L8.8 20.9L8.0 20.6L7.1 20.5L6.0 20.6L4.9 20.4L4.1 19.9L3.6 19.1L3.4 18.0L3.5 16.9L3.4 16.0L3.1 15.2L2.5 14.5L1.7 13.8L1.1 13.0L0.8 12.0L1.1 11.0L1.7 10.2L2.5 9.5L3.1 8.8L3.4 8.0L3.5 7.1L3.4 6.0L3.6 4.9L4.1 4.1L4.9 3.6L6.0 3.4L7.1 3.5L8.0 3.4L8.8 3.1L9.5 2.5L10.2 1.7L11.0 1.1Z';
  function seal(cls, size, tick) {
    return '<svg class="' + (cls || 'vb-seal') + '" viewBox="0 0 24 24" width="' + (size || 18) + '" height="' + (size || 18) + '" aria-hidden="true" focusable="false"><path fill="currentColor" d="' + SEAL + '"/><path d="m7.8 12.2 2.8 2.8 5.6-6" fill="none" stroke="' + (tick || 'var(--vb-tick,#fff)') + '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  }
  var IC = {
    check: '<svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true" focusable="false"><path d="m4.5 10.5 3.5 3.5 7.5-8" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    arrow: '<svg class="vf-arrow" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 10h12M11 5l5 5-5 5"/></svg>',
    photo: '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-8 8"/></svg>',
    cal: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>'
  };

  /* listings for photos: by name, else the next one from the pool */
  var pool = (C.pool || []).slice(), used = {};
  function biz(name) {
    var r = (C.biz || {})[name];
    if (r) { used[r.url] = 1; return { name: name, img: r.img, url: r.url, cat: r.cat || '' }; }
    for (var i = 0; i < pool.length; i++) { if (!used[pool[i].url]) { used[pool[i].url] = 1; return pool[i]; } }
    return pool.length ? pool[0] : { name: name, img: '', url: '#', cat: '' };
  }

  function btn(style, label) {
    return '<a class="vf-btn vf-s' + (style || 1) + '" href="' + esc(C.formUrl || '#') + '">' + seal('vf-seal') + '<span class="vf-w">' + esc(label || 'Get verified free') + '</span>' + IC.arrow + '</a>';
  }
  function pill() { return '<span class="vb vb-fixed" data-v="1" title="Verified local business">' + seal('vb-seal', 18, 'var(--mk-pine-700)') + 'Verified</span>'; }

  /* ---------------- free vs paid ---------------- */
  var FREE = [['Verified badge', 'We check you’re a real local business.'], ['A card in the directory', 'Photo, logo, hours, phone, map.'], ['Post in the Facebook group', 'On Wednesdays.']];
  var PAID = [['Featured placement', 'A spot on the directory home, with the Featured tag.'], ['Bigger card', 'A taller card with your description, so you stand out in the grid.'], ['Photo gallery', 'Show the place, the food, the work.'], ['Full profile', 'Hours, services, video and social links on your listing page.'],
    ['Showcase spot', 'A Vendor Showcase card on the pages people browse most.'], ['Scrolling business card', 'Your card in the business-card ticker.']];
  /* Plan comparison: [perk, detail, the plans that include it]. Columns come from C.plans, so a retired plan just drops out. */
  var MATRIX = [['Verified badge', 'After we check you’re a real local business', 'free featured showcase'], ['A card in the directory', '', 'free featured showcase'], ['Post in the Facebook group', 'On Wednesdays', 'free featured showcase'],
    ['Bigger card', 'A taller card with your description', 'featured showcase'], ['Photo gallery', '', 'featured showcase'], ['Full profile', 'Hours, services, video, social links', 'featured showcase'],
    ['Featured placement', 'A spot on the directory home, with the Featured tag', 'featured showcase'], ['Vendor Showcase spot', 'One business per category', 'showcase'], ['Scrolling business card', 'Your card in the business-card ticker', 'showcase']];
  function has(r, c) { return (' ' + r[2] + ' ').indexOf(' ' + (c.free ? 'free' : c.key) + ' ') > -1; }
  var paidK = C.paidFrom ? 'From ' + C.paidFrom : 'Optional';
  function li(x) { return '<li><b>' + esc(x[0]) + '</b><span>' + esc(x[1]) + '</span></li>'; }
  function paidLink() { return '<a class="pr-btn pr-btn--line" href="' + esc(C.paidUrl || '#') + '">See paid plans</a>'; }
  function paidCard(cls) {
    return '<div class="vf-paidcard ' + (cls || '') + '"><h3>Want more people to see you?</h3><p>Paid listings add a bigger card, featured placement, and room for hours, services and photos.</p>' +
      '<a class="pr-btn pr-btn--line pr-btn--sm" href="' + esc(C.paidUrl || '#') + '">See paid listings</a></div>';
  }
  function plans() {
    var cols = [{ label: 'Verified', price: 'Free', alt: '', free: 1 }].concat(C.plans || []);
    var yes = '<span class="pr-yes" aria-label="Included">✓</span>', no = '<span class="pr-no" aria-label="Not included">–</span>';
    function go(c) { return c.free ? btn(1) : '<a class="pr-btn pr-btn--line" href="' + esc(c.url) + '">Get ' + esc(c.label) + '</a>'; }
    function head(c) { return '<span class="pp-name">' + esc(c.label) + '</span><span class="pp-price">' + esc(c.price) + '</span>' + (c.alt ? '<span class="pp-alt">' + esc(c.alt) + '</span>' : ''); }
    var table = '<div class="pr pr-table-wrap pp-wide"><table class="pr-table pp-table"><caption class="mk-sr">What each plan includes</caption><thead><tr><th scope="col"><span class="mk-sr">What you get</span></th>' +
      cols.map(function (c) { return '<th scope="col">' + head(c) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      MATRIX.map(function (r) { return '<tr><th scope="row">' + esc(r[0]) + (r[1] ? '<small>' + esc(r[1]) + '</small>' : '') + '</th>' + cols.map(function (c) { return '<td>' + (has(r, c) ? yes : no) + '</td>'; }).join('') + '</tr>'; }).join('') +
      '</tbody><tfoot><tr><td></td>' + cols.map(function (c) { return '<td>' + go(c) + '</td>'; }).join('') + '</tr></tfoot></table></div>';
    var cards = '<ul class="pp-cards">' + cols.map(function (c) {
      return '<li class="pp-card' + (c.free ? ' is-free' : '') + '"><h3>' + head(c) + '</h3><ul class="pp-has">' +
        MATRIX.filter(function (r) { return has(r, c); }).map(function (r) { return '<li>' + esc(r[0]) + (r[1] ? '<small>' + esc(r[1]) + '</small>' : '') + '</li>'; }).join('') + '</ul>' + go(c) + '</li>';
    }).join('') + '</ul>';
    return table + cards;
  }
  function pricing(layout) {
    if (layout === 'table') {
      var rows = FREE.map(function (f, i) { return [f[0], i === 2 ? 'Wednesdays' : '✓', i === 2 ? 'Wednesdays' : '✓']; })
        .concat(PAID.map(function (p) { return [p[0], '', '✓']; }));
      return '<div class="pr pr-table-wrap"><table class="pr-table"><caption class="mk-sr">Verified (free) compared with paid</caption><thead><tr><th scope="col"><span class="mk-sr">What you get</span></th><th scope="col"><span class="pr-th-k">Free</span>Verified</th><th scope="col"><span class="pr-th-k">' + esc(paidK) + '</span>Paid</th></tr></thead><tbody>' +
        rows.map(function (r, i) { return '<tr' + (i === 2 ? ' class="pr-same"' : '') + '><th scope="row">' + esc(r[0]) + '</th><td>' + (r[1] ? '<span class="pr-yes">' + r[1] + '</span>' : '<span class="pr-no" aria-label="Not included">–</span>') + '</td><td><span class="pr-yes">' + r[2] + '</span></td></tr>'; }).join('') +
        '</tbody><tfoot><tr><td></td><td>' + btn(1) + '</td><td>' + paidLink() + '</td></tr></tfoot></table></div>';
    }
    return '<div class="pr pr-start"><ol class="pr-path">' +
      '<li class="pr-step pr-step--free"><span class="pr-num">1</span><div><p class="pr-k">Free</p><h3>Start free: get verified</h3><ul class="pr-list">' + FREE.map(li).join('') + '</ul>' + btn(1) + '</div></li>' +
      '<li class="pr-step"><span class="pr-num">2</span><div><p class="pr-k">' + esc(paidK) + '</p><h3>Upgrade anytime for more visibility</h3><p class="pr-lead">Add any of these later, from My Listings.</p><ul class="pr-list pr-list--two">' + PAID.map(li).join('') + '</ul>' + paidLink() + '</div></li></ol></div>';
  }
  var FAQ = [['Do I have to pay to post in the Facebook group?', 'No. Getting verified is free, and verified businesses post on Wednesdays.'],
    ['Who can get verified?', 'Businesses in Bonner or Boundary county, and Coeur d’Alene or Spokane businesses that serve customers up here.'],
    ['What does paying get me then?', 'Visibility: a bigger card, a fuller listing page, a featured spot on the directory home, and the Vendor Showcase.'],
    ['How does verifying work?', 'We review every submission and email you when it’s done.']];
  function faq() { return '<section class="pr-faq" aria-labelledby="pr-faq-h"><h2 id="pr-faq-h">Questions</h2>' + FAQ.map(function (q) { return '<details><summary>' + esc(q[0]) + '</summary><p>' + esc(q[1]) + '</p></details>'; }).join('') + '</section>'; }

  /* ---------------- the form (06) ---------------- */
  var AREAS = [['bonner', 'Bonner County', 'Sandpoint, Sagle, Ponderay, Priest River, Clark Fork…'], ['boundary', 'Boundary County', 'Bonners Ferry, Moyie Springs, Naples…'],
    ['cda', 'Coeur d’Alene area', 'and serves customers up here'], ['spokane', 'Spokane area', 'and serves customers up here']];
  var AREA_TOWN = { bonner: 'Bonner County', boundary: 'Boundary County', cda: 'Coeur d’Alene', spokane: 'Spokane' };
  var PROOF = {
    gbp: { t: 'Google Business Profile link', h: 'Speeds up review. Find your business on Google Maps, tap Share, and paste the link.' },
    photo: { t: 'Photo of your storefront, sign or work truck', h: 'Something that shows your business name out in the world, so we know you’re real.' },
    license: { t: 'Business or license number', h: 'Your Idaho Secretary of State number, contractor registration, or Washington UBI.' },
    other: { t: 'Something else that shows you are real', h: 'A link to your Facebook page, a news story, or a customer who can vouch for you.' }
  };
  var REQ = ' <span class="vf-req" aria-hidden="true">*</span>';
  function proofField(kind) {
    var p = PROOF[kind];
    if (kind === 'gbp') return '<div class="vf-field" data-proof="gbp"><label for="vf-gbp">' + p.t + ' <span class="vf-opt vf-rec">Recommended</span></label><p class="vf-hint" id="vf-gbp-h">' + p.h + '</p>' +
      '<input type="text" inputmode="url" id="vf-gbp" name="proof_gbp" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="maps.app.goo.gl/…" aria-describedby="vf-gbp-h vf-gbp-e" pattern="\\s*\\S*[^\\s.]\\.[^\\s.]\\S*\\s*" enterkeyhint="next">' +
      '<p class="vf-err" id="vf-gbp-e">That doesn’t look like a link. Paste it again, or leave it blank.</p></div>';
    if (kind === 'photo') return '<div class="vf-field" data-proof="photo"><span class="vf-label" id="vf-sf-l">' + p.t + REQ + '</span><p class="vf-hint" id="vf-sf-h">' + p.h + '</p>' +
      '<div class="vf-photo"><div class="vf-photo-prev" data-prev="vf-sf">' + IC.photo + '</div><div><input type="file" id="vf-sf" name="proof_photo" accept="image/jpeg,image/png,image/webp,image/heic" aria-labelledby="vf-sf-l" aria-describedby="vf-sf-h vf-sf-e" required></div></div>' +
      '<p class="vf-err" id="vf-sf-e">Add a photo that shows your business name.</p></div>';
    if (kind === 'license') return '<div class="vf-field" data-proof="license"><label for="vf-lic">' + p.t + REQ + '</label><p class="vf-hint" id="vf-lic-h">' + p.h + '</p>' +
      '<input type="text" id="vf-lic" name="proof_license" autocapitalize="characters" autocorrect="off" spellcheck="false" placeholder="e.g. 0004812345" aria-describedby="vf-lic-h vf-lic-e" required enterkeyhint="next">' +
      '<p class="vf-err" id="vf-lic-e">Add the number so we can look it up.</p></div>';
    return '<div class="vf-field" data-proof="other"><label for="vf-oth">' + p.t + REQ + '</label><p class="vf-hint" id="vf-oth-h">' + p.h + '</p>' +
      '<textarea id="vf-oth" name="proof_other" aria-describedby="vf-oth-h vf-oth-e" required></textarea><p class="vf-err" id="vf-oth-e">Tell us one way to check.</p></div>';
  }
  /* Signed out: the account part of step 3. One of three states shows under the email:
     "existing" (password + Sign in), "new" (Create a password), or "in" (signed in). */
  var EYE = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
  function acctHTML() {
    return '<div class="vf-acct" id="vf-acct" data-mode=""><p class="vf-acct-msg vf-acct-err" id="vf-acct-msg" role="alert" hidden></p>' +
      '<div class="vf-acct-existing" hidden><p class="vf-acct-lead"><b>You already have an account.</b> Sign in to keep going.</p>' +
        '<div class="vf-field"><label for="vf-pw">Password</label><div class="vf-pw"><input type="password" id="vf-pw" autocomplete="current-password" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="go" aria-describedby="vf-pw-msg"><button type="button" class="vf-eye" aria-controls="vf-pw" aria-pressed="false" aria-label="Show password">' + EYE + '</button></div>' +
        '<p class="vf-acct-msg" id="vf-pw-msg" role="alert"></p></div>' +
        '<div class="vf-acct-row"><button type="button" class="vf-acct-btn" data-signin>Sign in</button><a class="vf-acct-lost" href="' + esc(C.lostUrl || '#') + '" target="_blank" rel="noopener">Forgot password?</a></div></div>' +
      '<div class="vf-acct-new" hidden><div class="vf-field"><label for="vf-newpw">Create a password' + REQ + '</label><p class="vf-hint" id="vf-newpw-h">At least 8 characters. You’ll sign in with your email and this password.</p>' +
        '<div class="vf-pw"><input type="password" id="vf-newpw" name="account_pass" autocomplete="new-password" autocapitalize="none" autocorrect="off" spellcheck="false" minlength="8" required disabled enterkeyhint="next" aria-describedby="vf-newpw-h vf-newpw-e"><button type="button" class="vf-eye" aria-controls="vf-newpw" aria-pressed="false" aria-label="Show password">' + EYE + '</button></div>' +
        '<p class="vf-err" id="vf-newpw-e">Use at least 8 characters.</p></div></div>' +
      '<p class="vf-acct-in" hidden role="status"></p></div>';
  }
  function sections() {
    var u = C.user || {};
    return {
      biz: '<legend>Your business</legend><p class="vf-legend-sub">The basics people see on your card.</p>' +
        '<div class="vf-field"><label for="vf-name">Business name' + REQ + '</label><input type="text" id="vf-name" name="name" autocomplete="organization" required maxlength="120" enterkeyhint="next" aria-describedby="vf-name-e"><p class="vf-err" id="vf-name-e">What is your business called?</p></div>' +
        '<div class="vf-field"><label for="vf-cat">Category' + REQ + '</label><select id="vf-cat" name="category" required aria-describedby="vf-cat-e"><option value="">Choose one</option>' +
        (C.cats || []).map(function (c) { return c[2] ? '<optgroup label="' + esc(c[1]) + '">' + c[2].map(function (k) { return '<option value="' + k[0] + '">' + esc(k[1]) + '</option>'; }).join('') + '</optgroup>' : '<option value="' + c[0] + '">' + esc(c[1]) + '</option>'; }).join('') +
        '</select><p class="vf-err" id="vf-cat-e">Pick the closest category.</p></div>' +
        '<div class="vf-field" data-listonly><label for="vf-desc">Short description' + REQ + '</label><p class="vf-hint" id="vf-desc-h">One line about what you do. It shows on your card.</p><textarea id="vf-desc" name="description" rows="2" maxlength="150" required aria-describedby="vf-desc-h vf-desc-c vf-desc-e" style="min-height:76px"></textarea><p class="vf-hint" id="vf-desc-c" aria-live="polite">150 characters left</p><p class="vf-err" id="vf-desc-e">Add a line about what you do.</p></div>',
      where: '<legend>Where you are</legend><p class="vf-legend-sub">Verified is for businesses in Bonner and Boundary county, and Coeur d’Alene or Spokane businesses that serve people up here.</p>' +
        '<div class="vf-field" role="radiogroup" aria-labelledby="vf-area-l" aria-describedby="vf-area-e"><span class="vf-label" id="vf-area-l">Area' + REQ + '</span><div class="vf-tiles">' +
        AREAS.map(function (a) { return '<label class="vf-tile"><input type="radio" name="area" value="' + a[0] + '" required><span><b>' + a[1] + '</b><small>' + a[2] + '</small></span></label>'; }).join('') +
        '</div><p class="vf-err" id="vf-area-e">Pick your area.</p></div>' +
        '<label class="vf-check" data-serves hidden><input type="checkbox" name="serves" value="1" disabled required><span>Yes, we serve customers in Bonner or Boundary county. <span class="vf-hint">Delivery, house calls, jobs up here, that kind of thing.</span></span></label>' +
        '<div class="vf-field"><label for="vf-addr">Street address' + REQ + '</label><p class="vf-hint" id="vf-addr-h">Work from home or on the road? Put the town you work out of.</p><textarea id="vf-addr" name="address" rows="2" autocomplete="street-address" required aria-describedby="vf-addr-h vf-addr-e" style="min-height:76px"></textarea><p class="vf-err" id="vf-addr-e">Add an address or at least your town.</p></div>',
      contact: '<legend>How people reach you</legend><p class="vf-legend-sub">Shown on your card, except your email.</p>' +
        '<div class="vf-field"><label for="vf-tel">Phone' + REQ + '</label><input type="tel" id="vf-tel" name="phone" autocomplete="tel" inputmode="tel" required enterkeyhint="next" aria-describedby="vf-tel-e" placeholder="(208) 555-0123"><p class="vf-err" id="vf-tel-e">Add a phone number customers can call.</p></div>' +
        '<div class="vf-field"><label for="vf-web">Website <span class="vf-opt">Optional</span></label><input type="text" inputmode="url" id="vf-web" name="website" autocomplete="url" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="yourbusiness.com" enterkeyhint="next"></div>' +
        '<div class="vf-field"><label for="vf-you">Your name' + REQ + '</label><input type="text" id="vf-you" name="your_name" autocomplete="name" required enterkeyhint="next" aria-describedby="vf-you-e" value="' + esc(u.name || '') + '"><p class="vf-err" id="vf-you-e">So Chad knows who to talk to.</p></div>' +
        '<div class="vf-field"><label for="vf-mail">Your email' + REQ + '</label><p class="vf-hint" id="vf-mail-h">' + (u.email ? 'We’ll email you here when you’re approved.' : 'We email you when you’re approved, and it becomes your LIS sign-in.') + '</p><input type="email" id="vf-mail" name="email" autocomplete="email" autocapitalize="none" autocorrect="off" spellcheck="false" required enterkeyhint="next" aria-describedby="vf-mail-h vf-mail-e" value="' + esc(u.email || '') + '"' + (u.email ? ' readonly' : '') + '><p class="vf-err" id="vf-mail-e">Add an email we can reach you at.</p>' +
          '</div>' + (u.email ? '' : acctHTML()),
      photo: '<legend>Your photos</legend><p class="vf-legend-sub">A good photo makes your card. Your shop, your work, or your team.</p>' +
        '<div class="vf-field"><span class="vf-label" id="vf-img-l">Cover photo' + REQ + '</span><div class="vf-photo"><div class="vf-photo-prev" data-prev="vf-img">' + IC.photo + '</div><div><input type="file" id="vf-img" name="photo" accept="image/jpeg,image/png,image/webp,image/heic" required aria-labelledby="vf-img-l" aria-describedby="vf-img-h vf-img-e"><p class="vf-hint" id="vf-img-h" style="margin-top:8px">JPG or PNG.</p></div></div><p class="vf-err" id="vf-img-e">Add one photo.</p></div>' +
        '<div class="vf-field"><span class="vf-label" id="vf-logo-l">Logo <span class="vf-opt">Optional</span></span><div class="vf-photo"><div class="vf-photo-prev" data-prev="vf-logo">' + IC.photo + '</div><div><input type="file" id="vf-logo" name="logo" accept="image/jpeg,image/png,image/webp" aria-labelledby="vf-logo-l"></div></div></div>',
      proof: '<legend>Show us you’re real</legend><p class="vf-legend-sub">We check every business by hand.</p>' +
        proofField('photo') + proofField('gbp')
    };
  }
  var ORDER = ['biz', 'where', 'contact', 'photo', 'proof'];
  function formHTML() {
    var S = sections();
    return '<form id="vf-form" class="vf-form" novalidate method="post" enctype="multipart/form-data" action="' + esc(C.action) + '" aria-labelledby="vf-h">' +
      '<input type="hidden" name="action" value="lis_verified_submit"><input type="hidden" name="_lis_vf_nonce" value="' + esc(C.nonce) + '">' +
      '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave this empty <input type="text" name="lis_vf_hp" tabindex="-1" autocomplete="off"></label></div>' +
      (C.error ? '<div class="vf-summary on" role="alert" tabindex="-1">' + esc(C.error) + '</div>' : '<div class="vf-summary" role="alert" tabindex="-1"></div>') +
      '<div class="vf-progress" aria-hidden="true">' + ORDER.map(function () { return '<i></i>'; }).join('') + '</div>' +
      ORDER.map(function (k, i) {
        return '<fieldset class="vf-sec" data-sec="' + k + '">' + S[k].replace('<legend>', '<legend><span class="vf-stepnote">Step ' + (i + 1) + ' of ' + ORDER.length + '</span>') +
          '<div class="vf-nav">' + (i ? '<button type="button" class="vf-ghost" data-back>Back</button>' : '') +
          (i < ORDER.length - 1 ? '<button type="button" class="vf-submit" data-next>Next</button>' : '<button type="submit" class="vf-submit">Send for review</button>') + '</div></fieldset>';
      }).join('') + '</form>';
  }
  function doneHTML(name) {
    return '<div class="vf-done" tabindex="-1">' + seal('vf-done-seal', 64) +
      '<h2 id="vf-done-h">Thanks' + (name ? ', ' + esc(name) : '') + '. It’s in.</h2>' +
      '<p class="vf-big">We’ll email you when it’s reviewed.</p>' +
      '<ol class="vf-next"><li><span><b>We check your proof.</b> If something’s missing we’ll email you.</span></li>' +
      (C.done && C.done.nolist ? '<li><span><b>You get verified.</b> No public listing, as you asked.</span></li>' : '<li><span><b>You get your verified badge</b> and your card goes live in the directory.</span></li>') +
      '<li><span><b>You can post in the Living in Sandpoint Facebook group</b> on Wednesdays.</span></li></ol>' +
      paidCard('vf-done-paid') + '</div>';
  }
  function wireForm(form, onInput) {
    var secs = [].slice.call(form.querySelectorAll('fieldset.vf-sec')), cur = 0;
    function controls(scope) { return [].slice.call(scope.querySelectorAll('input,select,textarea')).filter(function (c) { return !c.disabled && c.type !== 'hidden' && c.name !== 'lis_vf_hp'; }); }
    function syncArea() {
      var v = (form.querySelector('input[name=area]:checked') || {}).value, box = form.querySelector('[data-serves]');
      var far = v === 'cda' || v === 'spokane'; box.hidden = !far; box.querySelector('input').disabled = !far;
    }
    function syncProof() {
      var k = form.querySelector('input[name=proof_kind]:checked'); if (!k) return;
      [].forEach.call(form.querySelectorAll('[data-proof]'), function (f) {
        var on = f.dataset.proof === k.value; f.hidden = !on;
        [].forEach.call(f.querySelectorAll('input,textarea'), function (c) { c.disabled = !on; });
      });
    }
    function syncListing() {
      var cb = document.getElementById('vf-nolist'), no = !!(cb && cb.checked);
      form.classList.toggle('is-nolist', no);
      [].forEach.call(form.querySelectorAll('[data-listonly]'), function (f) { f.hidden = no; [].forEach.call(f.querySelectorAll('input,textarea,select'), function (c) { c.disabled = no; }); });
      var ph = form.querySelector('[data-sec=photo]'); ph.classList.toggle('is-skip', no);
      [].forEach.call(ph.querySelectorAll('input'), function (c) { c.disabled = no; });
      var live = secs.filter(function (x) { return !x.classList.contains('is-skip'); });
      live.forEach(function (x, j) { x.querySelector('.vf-stepnote').textContent = 'Step ' + (j + 1) + ' of ' + live.length; });
      [].forEach.call(form.querySelectorAll('.vf-progress i'), function (b, j) { b.hidden = secs[j].classList.contains('is-skip'); });
      var sub = form.querySelector('[data-sec=contact] .vf-legend-sub'); if (sub) sub.textContent = no ? 'Only we see these. They stay private.' : 'Shown on your card, except your email.';
      form.dispatchEvent(new CustomEvent('vf-listing', { detail: no }));
    }
    function step(i, d) { i += d; while (secs[i] && secs[i].classList.contains('is-skip')) i += d; return i; }

    /* Draft: everything typed is kept in sessionStorage (this tab only), so a sign-in
       detour or a failed send never means starting over. Photos are kept too when they fit. */
    var DK = 'lis_vf_draft', FK = 'lis_vf_draft_f_', saveT = 0;
    function store(k, v) { try { if (v == null) sessionStorage.removeItem(k); else sessionStorage.setItem(k, v); return true; } catch (e) { return false; } }
    function saveDraft() {
      var v = {};
      [].forEach.call(form.elements, function (c) {
        if (!c.name || c.type === 'file' || c.type === 'hidden' || c.type === 'submit' || c.type === 'button' || c.name === 'lis_vf_hp' || c.name === 'account_pass' || c.type === 'password' || c.readOnly) return; // never store a password
        if (c.type === 'radio') { if (c.checked) v[c.name] = c.value; } else if (c.type === 'checkbox') v[c.name] = c.checked; else v[c.name] = c.value;
      });
      store(DK, JSON.stringify({ v: v, step: cur, t: Date.now() }));
    }
    function saveSoon() { clearTimeout(saveT); saveT = setTimeout(saveDraft, 250); }
    function stashFile(input) {
      var f = input.files && input.files[0];
      if (!f) { store(FK + input.name, null); return; }
      if (f.size > 1.6 * 1048576) return; // too big for sessionStorage; they'd re-add it.
      var r = new FileReader();
      r.onload = function () { if (!store(FK + input.name, JSON.stringify({ n: f.name, t: f.type, d: r.result }))) store(FK + input.name, null); };
      r.readAsDataURL(f);
    }

    /* Photos are shrunk in the browser (longest side 2000px, JPEG 0.8) before upload,
       so a 12 MB phone photo goes up as a few hundred KB. If the browser can't read
       the file (HEIC in Chrome, say) the original goes up as it is. */
    var done = typeof WeakSet === 'function' ? new WeakSet() : { has: function () { return false; }, add: function () {} }, pending = {};
    function decode(f) {
      function viaImg() { return new Promise(function (ok, no) { var i = new Image(); i.onload = function () { ok(i); }; i.onerror = no; i.src = URL.createObjectURL(f); }); }
      return window.createImageBitmap ? createImageBitmap(f, { imageOrientation: 'from-image' }).catch(viaImg) : viaImg();
    }
    /* A photo this browser can't draw (HEIC in Chrome): it still uploads as is and the server converts it,
       but there's nothing to preview, so say it's added instead of showing a blank box. */
    function noPreview(input) {
      input.dataset.noPreview = '1';
      var prev = form.querySelector('[data-prev="' + input.id + '"]');
      if (prev) { prev.style.backgroundImage = ''; prev.classList.remove('has'); prev.classList.add('is-added'); }
      onInput(form);
    }
    function shrink(input) {
      var f = input.files && input.files[0];
      if (!f || done.has(f) || !window.DataTransfer || !(/^image\//.test(f.type) || /\.hei[cf]$/i.test(f.name))) return Promise.resolve();
      var logo = input.name === 'logo', png = logo && f.type === 'image/png', max = logo ? 1200 : 2000;
      var p = decode(f).then(function (img) {
        var w = img.naturalWidth || img.width, h = img.naturalHeight || img.height, k = Math.min(1, max / Math.max(w, h));
        if (k === 1 && f.size < 1048576 && /^image\/(jpeg|png|webp)$/.test(f.type)) return;
        var cv = document.createElement('canvas'); cv.width = Math.round(w * k); cv.height = Math.round(h * k);
        var cx = cv.getContext('2d');
        if (!png) { cx.fillStyle = '#fff'; cx.fillRect(0, 0, cv.width, cv.height); }
        cx.drawImage(img, 0, 0, cv.width, cv.height);
        return new Promise(function (ok) { cv.toBlob(ok, png ? 'image/png' : 'image/jpeg', 0.8); }).then(function (b) {
          if (!b || (b.size >= f.size && /^image\/(jpeg|png|webp)$/.test(f.type))) return;
          var nf = new File([b], f.name.replace(/\.[^.]+$/, '') + (png ? '.png' : '.jpg'), { type: b.type, lastModified: Date.now() });
          var dt = new DataTransfer(); dt.items.add(nf); done.add(nf); input.files = dt.files;
        });
      }).catch(function () { noPreview(input); }).then(function () { if (input.files[0]) done.add(input.files[0]); delete pending[input.name]; stashFile(input); });
      pending[input.name] = p; return p;
    }
    function restoreDraft() {
      var d = null; try { d = JSON.parse(sessionStorage.getItem(DK) || 'null'); } catch (e) {}
      if (!d || !d.v) return false;
      Object.keys(d.v).forEach(function (n) {
        var el = form.elements[n]; if (!el) return;
        if (el instanceof RadioNodeList || (el.length && !el.tagName)) { [].forEach.call(el, function (r) { r.checked = r.value === d.v[n]; }); return; }
        if (el.readOnly) return;
        if (el.type === 'checkbox') el.checked = !!d.v[n]; else el.value = d.v[n];
      });
      ['photo', 'logo', 'proof_photo'].forEach(function (n) {
        var raw = null; try { raw = JSON.parse(sessionStorage.getItem(FK + n) || 'null'); } catch (e) {}
        var input = form.elements[n]; if (!raw || !input || !window.DataTransfer) return;
        fetch(raw.d).then(function (r) { return r.blob(); }).then(function (b) {
          var nf = new File([b], raw.n, { type: raw.t }), dt = new DataTransfer(); dt.items.add(nf); done.add(nf); input.files = dt.files;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }).catch(function () {});
      });
      var dc = form.querySelector('#vf-desc-c'); if (dc && form.elements.description) dc.textContent = (150 - form.elements.description.value.length) + ' characters left';
      return d;
    }

    /* Step 3, signed out: check the email live. An existing account signs in right here
       with its password; a new email picks a password and the account is made on send. */
    var mail = form.elements.email, acct = form.querySelector('#vf-acct'), known = {}, slowMsg = '';
    function post(action, data) {
      var fd = new FormData(); fd.append('action', action); fd.append('nonce', C.acctNonce || '');
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
      return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    /* The page can come from the edge cache with day-old nonces: get fresh ones on load. */
    function freshNonces() {
      return post('lis_vf_nonces', {}).then(function (r) {
        if (r && r.success && r.data) { C.acctNonce = r.data.acct; if (acct && acct.dataset.mode !== 'in') form.elements._lis_vf_nonce.value = r.data.submit; }
      }).catch(function () {});
    }
    var fresh = acct && C.ajax ? freshNonces() : Promise.resolve();
    function setMode(m) {
      if (!acct || acct.dataset.mode === 'in') return;
      acct.dataset.mode = m;
      acct.querySelector('.vf-acct-existing').hidden = m !== 'existing';
      acct.querySelector('.vf-acct-new').hidden = m !== 'new';
      var np = acct.querySelector('#vf-newpw'); np.disabled = m !== 'new';
      if (m !== 'new') { var f = np.closest('.vf-field'); f.classList.remove('is-bad'); np.removeAttribute('aria-invalid'); }
    }
    function checkEmail() {
      if (!acct || !C.ajax || acct.dataset.mode === 'in') return Promise.resolve('in');
      var v = mail.value.trim().toLowerCase();
      if (!v || !mail.checkValidity()) { setMode(''); return Promise.resolve(''); }
      if (v in known) { setMode(known[v]); return Promise.resolve(known[v]); }
      acct.classList.add('is-checking'); acctMsg('');
      function ask(again) {
        return post('lis_vf_email_check', { email: v }).then(function (r) {
          if (r && r.success && r.data) return r.data.exists ? 'existing' : 'new';
          // An old nonce: get new ones and ask once more. Anything else is an error, never "new".
          if (!again && r && r.data && r.data.reason === 'nonce') return freshNonces().then(function () { return ask(true); });
          if (r && r.data && r.data.reason === 'slow') { slowMsg = r.data.msg || ''; return 'slow'; }
          return 'error';
        });
      }
      return fresh.then(function () { return ask(false); }).catch(function () { return 'error'; }).then(function (m) {
        acct.classList.remove('is-checking');
        if (m === 'slow') { setMode(''); acctMsg(slowMsg || 'We couldn’t check that email. Try again later.'); return 'error'; }
        if (m === 'error') { setMode(''); acctMsg('We couldn’t check that email. Try again.'); return m; }
        known[v] = m;
        if (mail.value.trim().toLowerCase() === v) setMode(m);
        return m;
      });
    }
    function acctMsg(t) { var el = acct && acct.querySelector('#vf-acct-msg'); if (el) { el.textContent = t; el.hidden = !t; } }
    function signIn() {
      var pw = acct.querySelector('#vf-pw'), msg = acct.querySelector('#vf-pw-msg'), btn = acct.querySelector('[data-signin]');
      if (!pw.value) { msg.textContent = 'Type your password.'; pw.focus(); return; }
      btn.disabled = true; btn.textContent = 'Signing in…'; msg.textContent = '';
      post('lis_vf_signin', { email: mail.value.trim(), password: pw.value }).then(function (r) {
        btn.disabled = false; btn.textContent = 'Sign in';
        if (!r || !r.success) {
          msg.textContent = (r && r.data && r.data.msg) || 'That didn’t work. Try again.'; pw.select();
          if (r && r.data && r.data.locked) btn.disabled = true;
          if (r && r.data && r.data.url) { var a = document.createElement('a'); a.href = r.data.url; a.textContent = 'Go to the login page'; msg.appendChild(document.createTextNode(' ')); msg.appendChild(a); if (r.data.staff) { pw.value = ''; saveDraft(); } }
          return;
        }
        var d = r.data; C.user = { name: d.name, email: d.email };
        form.elements._lis_vf_nonce.value = d.nonce;
        mail.value = d.email; mail.readOnly = true; pw.value = '';
        if (!form.elements.your_name.value.trim() && d.name) form.elements.your_name.value = d.name;
        setMode(''); acct.dataset.mode = 'in';
        var inn = acct.querySelector('.vf-acct-in'); inn.hidden = false;
        inn.innerHTML = seal('vf-acct-seal', 20, '#fff') + '<span>Signed in as <b>' + esc(d.email) + '</b>. This goes on your account.</span>';
        var hint = form.querySelector('#vf-mail-h'); if (hint) hint.textContent = 'We’ll email you here when you’re approved.';
        saveDraft(); onInput(form);
        var nb = secs[cur].querySelector('[data-next]'); if (nb) nb.focus();
      }).catch(function () { btn.disabled = false; btn.textContent = 'Sign in'; msg.textContent = 'We couldn’t reach the site. Check your connection and try again.'; });
    }
    if (acct) {
      mail.addEventListener('blur', checkEmail);
      mail.addEventListener('input', function () { var v = mail.value.trim().toLowerCase(); setMode(known[v] || ''); acctMsg(''); });
      acct.querySelector('[data-signin]').addEventListener('click', signIn);
      acct.querySelector('#vf-pw').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); signIn(); } });
      acct.querySelector('.vf-acct-lost').addEventListener('click', saveDraft);
      var np = acct.querySelector('#vf-newpw'); // minlength only fires on real keystrokes; enforce it for paste/autofill too.
      np.addEventListener('input', function () { np.setCustomValidity(np.value && np.value.length < 8 ? 'Use at least 8 characters.' : ''); });
      [].forEach.call(acct.querySelectorAll('.vf-eye'), function (b) {
        b.addEventListener('click', function () {
          var i = document.getElementById(b.getAttribute('aria-controls')), show = i.type === 'password';
          i.type = show ? 'text' : 'password'; b.setAttribute('aria-pressed', show); b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
      });
    }
    function clear(e) { var fld = e.target.closest('.vf-field'); if (fld && e.target.checkValidity()) { fld.classList.remove('is-bad'); e.target.removeAttribute('aria-invalid'); } }
    form.addEventListener('change', function (e) {
      if (e.target.name === 'area') syncArea();
      if (e.target.name === 'proof_kind') syncProof();
      if (e.target.type === 'file') {
        var prev = form.querySelector('[data-prev="' + e.target.id + '"]'), f = e.target.files[0];
        delete e.target.dataset.noPreview; if (prev) prev.classList.remove('is-added');
        if (prev && f) { prev.style.backgroundImage = 'url(' + URL.createObjectURL(f) + ')'; prev.classList.add('has'); }
        if (f) shrink(e.target); else stashFile(e.target);
      }
      clear(e); onInput(form); saveSoon();
    });
    form.addEventListener('input', function (e) {
      if (e.target.name === 'description') form.querySelector('#vf-desc-c').textContent = (150 - e.target.value.length) + ' characters left';
      clear(e); onInput(form); saveSoon();
    });
    var nl = document.getElementById('vf-nolist'); if (nl) nl.addEventListener('change', function () { syncListing(); onInput(form); saveSoon(); });
    var draft = restoreDraft();
    syncArea(); syncProof(); syncListing();
    if (draft && acct && mail.value) checkEmail();
    function check(scope) {
      var bad = controls(scope).filter(function (c) { return !c.checkValidity(); });
      [].forEach.call(scope.querySelectorAll('.vf-field'), function (f) { f.classList.remove('is-bad'); });
      bad.forEach(function (c) { c.setAttribute('aria-invalid', 'true'); var f = c.closest('.vf-field'); if (f) f.classList.add('is-bad'); });
      var sum = form.querySelector('.vf-summary');
      if (bad.length) {
        var n = bad.map(function (c) { return c.name; }).filter(function (v, i, a) { return a.indexOf(v) === i; }).length;
        sum.textContent = n === 1 ? 'One thing to fix before you can send this.' : n + ' things to fix before you can send this.';
        sum.classList.add('on'); bad[0].focus({ preventScroll: true });
        var fl = bad[0].closest('.vf-field') || bad[0]; fl.scrollIntoView({ block: 'center', behavior: reduced ? 'auto' : 'smooth' });
      } else sum.classList.remove('on');
      return !bad.length;
    }
    function show(i) {
      cur = i;
      secs.forEach(function (s, j) { s.classList.toggle('on', j === i); });
      [].forEach.call(form.querySelectorAll('.vf-progress i'), function (b, j) { b.classList.toggle('on', j <= i); });
      var last = step(i, 1) >= secs.length, nx = secs[i].querySelector('.vf-nav');
      if (nx) { var sb = nx.querySelector('[data-next],[type=submit]'); if (sb && secs[i].dataset.sec !== 'proof') { sb.type = last ? 'submit' : 'button'; sb.textContent = last ? 'Send for review' : 'Next'; if (last) sb.removeAttribute('data-next'); else sb.setAttribute('data-next', ''); } }
    }
    form.addEventListener('click', function (e) {
      var nb = e.target.closest('[data-next]');
      if (nb) {
        if (!check(secs[cur])) return;
        var go = function () { show(step(cur, 1)); saveSoon(); var first = controls(secs[cur])[0]; (first || secs[cur]).focus({ preventScroll: true }); form.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' }); };
        if (acct && secs[cur].contains(mail) && acct.dataset.mode !== 'in') {
          nb.disabled = true; var t = nb.textContent; nb.textContent = 'Checking…';
          checkEmail().then(function (m) {
            nb.disabled = false; nb.textContent = t;
            if (m === 'existing') { saveDraft(); var pw = acct.querySelector('#vf-pw'); pw.focus({ preventScroll: true }); acct.scrollIntoView({ block: 'center', behavior: reduced ? 'auto' : 'smooth' }); acct.querySelector('#vf-pw-msg').textContent = 'Sign in to keep going.'; }
            else if (m === 'error') { mail.focus({ preventScroll: true }); }
            else if (m === 'new' && !check(secs[cur])) { /* create-password field just appeared: check() points at it */ }
            else go();
          });
        } else go();
      }
      if (e.target.closest('[data-back]')) { show(step(cur, -1)); saveSoon(); form.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' }); }
    });
    var sending = false;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending || !check(form)) return;
      var b = form.querySelector('button[type=submit]'), sum = form.querySelector('.vf-summary');
      sending = true; b.disabled = true; b.classList.add('is-busy'); saveDraft();
      function label(t, pct) { b.textContent = t; b.style.setProperty('--vf-pct', (pct || 0) + '%'); }
      function fail(msg) {
        sending = false; b.disabled = false; b.classList.remove('is-busy'); label('Send for review', 0);
        sum.textContent = msg || 'We couldn’t send that. Check your connection and try again.';
        sum.classList.add('on'); sum.focus();
      }
      var wait = Object.keys(pending).map(function (k) { return pending[k]; });
      label(wait.length ? 'Getting photos ready…' : 'Sending…', 0);
      function toSignIn() {
        fail('That email already has an account. Sign in on this step to keep going.');
        known[mail.value.trim().toLowerCase()] = 'existing'; setMode('existing');
        show(secs.indexOf(mail.closest('fieldset'))); acct.querySelector('#vf-pw').focus();
      }
      Promise.resolve().then(function () {
        return Promise.all(wait).then(function () {
          var fd = new FormData(form); fd.append('lis_vf_xhr', '1');
          var x = new XMLHttpRequest();
          x.open('POST', form.getAttribute('action'));
          x.upload.onprogress = function (ev) { if (ev.lengthComputable) { var p = Math.round(ev.loaded / ev.total * 100); label(p < 100 ? 'Uploading ' + p + '%' : 'Saving…', p); } };
          x.onload = function () {
            var r = null; try { r = JSON.parse(x.responseText); } catch (er) {}
            if (r && r.url) { label('Saving…', 100); location.href = r.url; return; }
            if (r && r.signin && acct) { toSignIn(); return; }
            fail(x.status === 413 ? 'Those photos are too big to send. Try smaller ones.' : '');
          };
          x.onerror = function () { fail(); };
          x.send(fd);
        });
      });
    });
    form.classList.add('is-steps'); show(0);
    if (draft && typeof draft.step === 'number') { var to = Math.min(draft.step, secs.length - 1); while (to > 0 && secs[to].classList.contains('is-skip')) to--; show(to); }
    return draft;
  }
  function mountForm(root) {
    root.innerHTML = '<div class="d6 mk-x' + (C.done ? ' is-done' : '') + '"><div class="d6-in">' +
      '<header class="d6-head"><h1 id="vf-h">Get verified. It’s free.</h1><p>Fill this in and watch your card take shape.</p></header>' +
      '<div class="d6-grid"><div class="d6-form"></div><aside class="d6-prev" aria-label="Preview of your card"><p class="d6-prev-l">Your card</p>' +
      '<div class="d6-card' + (C.done ? ' is-filled' : '') + '"><div class="d6-ph"><span class="d6-ph-empty">' + IC.photo + '<span>Your photo</span></span></div>' +
      '<div class="d6-txt"><p class="d6-cat">Category</p><p class="d6-name">' + esc((C.done && C.done.biz) || 'Your business name') + '</p><p class="d6-meta"></p><p class="d6-state"><span class="d6-pending">Waiting for review</span><span class="d6-ok">' + pill() + '</span></p></div></div>' +
      '<p class="d6-nolist">No public listing. You get verified so you can post in the Facebook group on Wednesdays. You can add a listing any time.</p>' +
      '<ul class="d6-gets"><li class="d6-g-card">A card in the directory</li><li>Verified badge</li><li>Post in the Facebook group on Wednesdays</li></ul>' +
      (C.done ? '' : paidCard('d6-paid')) +
      (C.done ? '' : '<label class="d6-optout"><input type="checkbox" id="vf-nolist" name="listing" value="no" form="vf-form"><span>Just verify me, no listing. <small>Post in the Facebook group on Wednesdays without a public card.</small></span></label>') + '</aside></div></div></div>';
    var host = root.querySelector('.d6-form'), card = root.querySelector('.d6-card');
    if (C.done) {
      root.querySelector('.d6-pending').style.display = 'inline-flex'; root.querySelector('.d6-ok').style.display = 'none';
      card.querySelector('.d6-cat').textContent = 'Sent for review';
      try { Object.keys(sessionStorage).forEach(function (k) { if (k.indexOf('lis_vf_draft') === 0) sessionStorage.removeItem(k); }); } catch (e) {} // sent: drop the saved draft
      host.innerHTML = doneHTML(C.done.first); host.querySelector('.vf-done').focus(); return;
    }
    host.innerHTML = formHTML();
    var form = host.querySelector('form');
    function paint() {
      var v = function (n) { var el = form.elements[n]; return el && el.value ? el.value.trim() : ''; };
      var catSel = form.elements.category;
      card.querySelector('.d6-name').textContent = v('name') || 'Your business name';
      card.querySelector('.d6-cat').textContent = catSel.value ? catSel.options[catSel.selectedIndex].text : 'Category';
      var area = (form.querySelector('input[name=area]:checked') || {}).value, bits = [];
      if (v('description')) bits.push(v('description'));
      var m = [];
      if (area) m.push(AREA_TOWN[area]);
      if (v('phone')) m.push(v('phone'));
      if (v('website')) m.push(v('website').replace(/^https?:\/\//, '').replace(/\/$/, ''));
      card.querySelector('.d6-meta').textContent = bits.concat(m.length ? [m.join(' · ')] : []).join(' — ');
      var f = form.elements.photo && form.elements.photo.files && form.elements.photo.files[0], ph = card.querySelector('.d6-ph');
      var added = !!(f && form.elements.photo.dataset.noPreview);
      if (f && !added) { ph.style.backgroundImage = 'url(' + URL.createObjectURL(f) + ')'; ph.classList.add('has'); }
      else if (added) { ph.style.backgroundImage = ''; ph.classList.remove('has'); }
      ph.classList.toggle('is-added', added); ph.querySelector('.d6-ph-empty span').textContent = added ? 'Photo added' : 'Your photo';
      card.classList.toggle('is-filled', !!v('name'));
    }
    var prevBox = root.querySelector('.d6-prev');
    form.addEventListener('vf-listing', function (e) { prevBox.classList.toggle('is-nolist', e.detail); });
    var draft = wireForm(form, paint); paint();
    if (draft && root.hidden) { // signed in with a verified/pending business: open the form they were filling in.
      root.hidden = false;
      var tg = document.querySelector('.vfh-another'); if (tg) { tg.setAttribute('aria-expanded', 'true'); var hv = tg.closest('.lis-vf-have'); if (hv) hv.classList.add('is-open'); }
    }
    if (C.error) form.querySelector('.vf-summary').focus();
  }

  /* ---------------- List your business: pine split (11) ---------------- */
  function reveal(root, wrap) {
    var els = [].slice.call(root.querySelectorAll('[data-r]'));
    if (reduced) return;
    wrap.classList.add('r-on');
    var raf = 0;
    function check() { raf = 0; els = els.filter(function (e) { if (e.getBoundingClientRect().top < innerHeight * 0.88) { e.classList.add('is-in'); return false; } return true; }); }
    addEventListener('scroll', function () { if (!raf) raf = requestAnimationFrame(check); }, { passive: true });
    requestAnimationFrame(function () { requestAnimationFrame(check); });
  }
  function mountPine(root) {
    var wall = ['Spuds Waterfront Grill', 'Sandpoint Chocolate Company', 'Wheels-n-Waves', 'The Idaho Club', 'Sunnyside Hill Farmstand', 'Taco Tacos', 'The Peppered Mercantile', 'Sandpoint Cinema', 'Shingle Mill Blueberry Farm'].map(biz);
    root.innerHTML = '<div class="d11 mk-x">' +
      '<section class="d11-hero vf-on-dark"><div class="d11-hero-in"><div class="d11-copy"><p class="d11-kick">List your business</p><h1>Verified is free.<br>Visibility is extra.</h1>' +
      '<p>Every real local business can get verified, get a card in the directory, and post in our Facebook group on Wednesdays. Paid plans get a bigger card and put you in front of more people.</p>' + btn(1) +
      '<p class="d11-learn"><a href="' + esc(C.storyUrl || '#') + '">How it works ' + IC.arrow + '</a></p></div>' +
      '<div class="d11-wall" aria-hidden="true">' + wall.map(function (b, i) { return '<span class="d11-w" data-r style="--r-d:' + (i * 60) + 'ms;background-image:url(\'' + esc(b.img) + '\')"></span>'; }).join('') + '</div></div></section>' +
      '<section class="d11-split mk-wrap"><aside class="d11-free"><div class="d11-free-in"><p class="d11-k">Free</p><h2>Verified</h2><ul class="pr-list">' + FREE.map(li).join('') + '</ul>' + btn(1) + '</div></aside>' +
      '<div class="d11-paid"><p class="d11-k">Paid adds</p><h2>More people see you.</h2><ol class="d11-perks">' + PAID.map(function (p, i) { return '<li data-r style="--r-d:' + (i % 2) * 80 + 'ms"><span class="d11-n">' + (i + 1) + '</span><div><h3>' + esc(p[0]) + '</h3><p>' + esc(p[1]) + '</p></div></li>'; }).join('') + '</ol>' +
      '<p class="d11-from">' + (C.paidFrom ? 'Paid plans from ' + esc(C.paidFrom) + '. ' : '') + '<a href="' + esc(C.paidUrl || '#') + '">See paid plans</a></p></div></section>' +
      '<section class="mk-wrap d11-sum"><h2>Side by side</h2>' + pricing('table') + faq() + '</section></div>';
    reveal(root, root.querySelector('.d11'));
  }

  /* ---------------- How it works: scroll story (10) ---------------- */
  function mountStory(root) {
    var b = biz;
    var hero = b('The Float House'), mid = [b('Spuds Waterfront Grill'), b('Sandpoint Chocolate Company'), b('Uptown Bagel Co.')], fore = b('Shingle Mill Blueberry Farm');
    var gal = ['The Hydra Steakhouse', 'The Forge Artisan Pizza', 'Smokesmith Bar-B-Que', 'The Bernklau'].map(b);
    var tiles = ['Second Avenue Pizza', 'The View Cafe', 'The Squeeze Inn', 'Thai Nigiri Restaurant', 'Sunshine On Cedar', 'Talus Rock Retreat'].map(b);
    var tick = ['Wheels-n-Waves', 'Sandpoint Cinema', 'The Idaho Club', 'Sandpoint Super Drug', 'Eichardt’s Pub Grill & Coffee', 'Army Surplus 1', 'Under The Sun', 'Taco Tacos'].map(b);
    var big = b('Taco Tacos'), show = b('Jaden DuMars – Idaho Farm Bureau Insurance Agent'), forge = b('The Forge Artisan Pizza');
    function bg(x) { return 'background-image:url(\'' + esc(x.img) + '\')'; }
    function card(x, cls) { return '<span class="d10-mc ' + (cls || '') + '"><span class="d10-mc-ph" style="' + bg(x) + '"></span><span class="d10-mc-t"><b>' + esc(x.name) + '</b>' + pill() + '</span></span>'; }
    function perk(k, t, d, viz) { return '<article class="d10-perk d10-' + k + '" data-p data-kind="' + k + '"><div class="d10-perk-copy"><h3>' + esc(t) + '</h3><p>' + esc(d) + '</p></div><div class="d10-perk-viz" aria-hidden="true">' + viz + '</div></article>'; }
    var DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    root.innerHTML = '<div class="d10 mk-x">' +
      '<section class="d10-hero" data-stage><div class="d10-stick">' +
      '<div class="d10-pl d10-back" data-k="0.12" style="' + bg(hero) + '"></div><div class="d10-scrim"></div>' +
      '<div class="d10-copy" data-k="0.22"><p class="d10-kick">How it works</p><h1>Every local business can get verified. <em>Free.</em></h1><p class="d10-dek">Then, if you want more people to see you, there’s more. Scroll for both.</p></div>' +
      '<div class="d10-pl d10-mid" data-k="0.45">' + mid.map(function (x, i) { return card(x, 'd10-mid' + i); }).join('') + '</div>' +
      '<div class="d10-pl d10-fore" data-k="0.7" style="' + bg(fore) + '" aria-hidden="true"></div></div></section>' +
      '<section class="d10-free mk-wrap" aria-labelledby="d10-free-h"><div class="d10-free-viz" data-p>' +
      '<span class="d10-big"><span class="d10-big-ph" style="' + bg(big) + '"></span><span class="d10-big-t"><span class="d10-big-c">' + esc(big.cat || 'Local business') + '</span><b>' + esc(big.name) + '</b></span><span class="d10-stamp">' + pill() + '</span></span></div>' +
      '<div class="d10-free-copy"><p class="d10-kick">Free</p><h2 id="d10-free-h">Get verified.</h2><p>Name, address, phone, a photo, a line about you, and a photo of your sign or storefront.</p><ul class="pr-list">' + FREE.map(li).join('') + '</ul>' + btn(1) + '</div></section>' +
      '<section class="d10-wed" data-stage aria-labelledby="d10-wed-h"><div class="d10-stick d10-wed-in"><h2 id="d10-wed-h">Wednesday is for <em>everyone</em>.</h2>' +
      '<ol class="d10-week" aria-hidden="true">' + DAYS.map(function (d) { return '<li' + (d === 'Wed' ? ' class="is-wed"' : '') + '>' + d + '</li>'; }).join('') + '</ol>' +
      '</div></section>' +
      '<section class="d10-paid mk-wrap" aria-labelledby="d10-paid-h"><header class="d10-paid-h"><p class="d10-kick">Optional</p><h2 id="d10-paid-h">Want more people to see you?</h2><p>Paid plans add visibility.</p></header>' +
      perk('feat', 'Featured placement', 'A spot on the directory home, with the Featured tag.', '<div class="v-feat">' + tiles.map(function (x, i) { return '<span class="v-tile' + (i === 5 ? ' is-me' : '') + '" style="' + bg(x) + '"></span>'; }).join('') + '</div>') +
      perk('gal', 'Photo gallery', 'Show the place, the food, the work.', '<div class="v-gal">' + gal.map(function (x, i) { return '<span class="v-gp v-gp' + i + '" style="' + bg(x) + '"></span>'; }).join('') + '</div>') +
      perk('prof', 'Full profile', 'Longer description, services, menus, video, social links.', '<div class="v-prof"><p class="v-prof-h">Second Avenue Pizza</p><dl><dt>Hours</dt><dd>Tue–Sat 11–9</dd><dt>Services</dt><dd>Dine in · Takeout · Catering</dd><dt>Menu</dt><dd>Pizza, calzones, salads</dd><dt>Video</dt><dd>▶ 0:42 tour</dd><dt>Follow</dt><dd>Facebook · Instagram</dd></dl></div>') +
      perk('show', 'Showcase spot', 'A Vendor Showcase card on the pages people browse most.', '<div class="v-show"><span class="v-show-l">Vendor Showcase</span>' + card(show, 'v-show-c') + '</div>') +
      perk('tick', 'Scrolling business card', 'Your card rides along in the business-card ticker.', '<div class="v-tick"><div class="v-tick-row">' + tick.concat(tick).map(function (x) { return '<span class="v-tc"><span style="' + bg(x) + '"></span><b>' + esc(x.name) + '</b></span>'; }).join('') + '</div></div>') +
      '</section>' +
      '<section class="d10-end mk-wrap" aria-labelledby="d10-end-h"><h2 id="d10-end-h">Start free.</h2><div class="d10-block">' + pricing('start') + '</div></section></div>';
    if (root.dataset.combo) {
      var end = root.querySelector('.d10-end');
      var kick = root.querySelector('.d10-hero .d10-kick'); if (kick) kick.textContent = 'List your business';
      var sv = '<div class="d11-sv" id="short-version"><header class="mk-wrap d11-sv-h"><p class="d10-kick">The short version</p><h2>Verified is free. Visibility is extra.</h2>' +
        '<p>Every real local business can get verified, get a card in the directory, and post in our Facebook group on Wednesdays. Paid plans get a bigger card and put you in front of more people.</p></header>' +
        '<section class="d11-split mk-wrap"><aside class="d11-free"><div class="d11-free-in"><p class="d11-k">Free</p><h2>Verified</h2><ul class="pr-list">' + FREE.map(li).join('') + '</ul>' + btn(1) + '</div></aside>' +
        '<div class="d11-paid"><p class="d11-k">Paid adds</p><h2>More people see you.</h2><ol class="d11-perks">' + PAID.map(function (p, i) { return '<li><span class="d11-n">' + (i + 1) + '</span><div><h3>' + esc(p[0]) + '</h3><p>' + esc(p[1]) + '</p></div></li>'; }).join('') + '</ol>' +
        '<p class="d11-from">' + (C.paidFrom ? 'Paid plans from ' + esc(C.paidFrom) + '. ' : '') + '<a href="' + esc(C.paidUrl || '#') + '">See paid plans</a></p></div></section></div>';
      if (end) end.insertAdjacentHTML('beforebegin', sv);
      if (end) end.insertAdjacentHTML('beforebegin', '<section class="mk-wrap d11-sum" id="compare-plans" aria-labelledby="pp-h"><h2 id="pp-h">Compare plans</h2>' + plans() + faq() + '</section>');
      if (end) end.remove();
      if (location.hash === '#compare-plans' || location.hash === '#side-by-side') requestAnimationFrame(function () { var t = document.getElementById('compare-plans'); if (t) t.scrollIntoView(); });
    }
    var stages = [].slice.call(root.querySelectorAll('[data-stage]')), items = [].slice.call(root.querySelectorAll('[data-p]'));
    var planes = [].slice.call(root.querySelectorAll('.d10-hero [data-k]')), tickRow = root.querySelector('.v-tick-row'), raf = 0;
    function clamp(v) { return Math.max(0, Math.min(1, v)); }
    /* Held sideways on a phone the hero isn't sticky (verified.css), so its photos stay put. */
    var shortLand = matchMedia('(orientation: landscape) and (max-height: 500px)');
    if (reduced) {
      root.querySelector('.d10').classList.add('is-still');
      items.concat(stages).forEach(function (el) { el.style.setProperty('--p', 1); el.style.setProperty('--sp', 1); });
      return;
    }
    function frame() {
      raf = 0; var vh = innerHeight;
      stages.forEach(function (s) { var r = s.getBoundingClientRect(); s.style.setProperty('--sp', clamp(-r.top / Math.max(1, r.height - vh)).toFixed(4)); });
      var hr = stages[0].getBoundingClientRect(), hp = shortLand.matches ? 0 : clamp(-hr.top / Math.max(1, hr.height - vh));
      planes.forEach(function (p) { p.style.transform = 'translate3d(0,' + (-hp * vh * parseFloat(p.dataset.k)).toFixed(1) + 'px,0)'; });
      items.forEach(function (el) { var r = el.getBoundingClientRect(); el.style.setProperty('--p', clamp((vh - r.top) / (vh * 0.75)).toFixed(4)); });
      var tr = tickRow.getBoundingClientRect(); tickRow.classList.toggle('run', tr.top < vh && tr.bottom > 0);
    }
    function req() { if (!raf) raf = requestAnimationFrame(frame); }
    addEventListener('scroll', req, { passive: true }); addEventListener('resize', req); req();
  }

  /* ---------------- All Listings corner tag (03): logged-in users, once ---------------- */
  function mountCorner(root) {
    var tag = document.createElement('aside'); tag.className = 'mk-x d3-tag'; tag.setAttribute('aria-label', 'For local businesses');
    tag.innerHTML = '<button type="button" class="d3-x" aria-label="Close">×</button><p class="d3-q"><b>Run a local business?</b> Get a verified badge, a card here, and post in our Facebook group on Wednesdays.</p>' + btn(1);
    document.body.appendChild(tag);
    var closed = false, shown = false, told = false;
    function tell() {
      if (told || !C.ajax) return; told = true;
      var d = new FormData(); d.append('action', 'lis_vf_tag_seen'); d.append('_wpnonce', C.tagNonce || '');
      fetch(C.ajax, { method: 'POST', body: d, credentials: 'same-origin' }).catch(function () {});
    }
    tag.querySelector('.d3-x').addEventListener('click', function () { closed = true; tag.classList.remove('on'); tell(); });
    function f() {
      var want = !closed && scrollY > Math.min(innerHeight * 0.8, 640);
      if (want !== shown) { shown = want; tag.classList.toggle('on', want); if (want) tell(); }
    }
    addEventListener('scroll', f, { passive: true }); f();
  }

  var MODS = { form: mountForm, pine: mountPine, story: mountStory, corner: mountCorner };
  /* 100vw counts a classic scrollbar; full-bleed sections subtract it so nothing scrolls sideways. */
  function sbw() { document.documentElement.style.setProperty('--vf-sbw', Math.max(0, innerWidth - document.documentElement.clientWidth) + 'px'); }
  sbw(); addEventListener('resize', sbw);
  /* 0.88.16: the shortcodes print this script right after their empty box, so the box is filled before the footer
     exists. Filled on DOMContentLoaded, the footer could paint first and then get pushed off the screen (CLS 0.9 on
     phones). data-vf-on keeps a box from being filled twice; boxes parsed later are picked up on DOMContentLoaded. */
  function boot() {
    [].forEach.call(document.querySelectorAll('[data-lis-vf]:not([data-vf-on])'), function (el) {
      var m = MODS[el.getAttribute('data-lis-vf')]; if (!m) return;
      el.setAttribute('data-vf-on', ''); m(el);
    });
  }
  boot();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
})();
