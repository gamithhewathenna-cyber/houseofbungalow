<?php
require_once __DIR__ . '/auth.php';
require_login();

$page_title = 'User Guide';
include __DIR__ . '/layout.php';
?>
<div class="guide-page">

  <div class="guide-intro">
    <p><strong>This is your manual for running the website.</strong> It explains every section of this admin panel in plain language - what each page does, how to change it, and what happens when you save. No coding knowledge needed.</p>
    <p><strong>The golden rule:</strong> every change you save here goes live on the real website immediately - there is no separate "publish" step. If you're not sure about a change, you can always open <a href="../index.php" target="_blank">View Site</a> in another tab first to see what you're changing, then come back and edit it.</p>
    <p>New here? Read <a href="#concepts">Things You'll See Everywhere</a> first - it explains the handful of controls (tabs, Save buttons, image uploads, show/hide switches) that repeat on almost every page. After that, jump straight to whichever page you need from the list below.</p>
  </div>

  <div class="guide-toc">
    <div>
      <h4>Getting Started</h4>
      <ul>
        <li><a href="#concepts">Things You'll See Everywhere</a></li>
        <li><a href="#home">Home Page</a></li>
        <li><a href="#reserve">Reserve</a></li>
      </ul>
      <h4 style="margin-top:18px;">Food &amp; Drink Pages</h4>
      <ul>
        <li><a href="#restaurant">Restaurant &amp; Menus</a></li>
        <li><a href="#cafe">Café</a></li>
        <li><a href="#below">Below</a></li>
        <li><a href="#expresslunch">Express Lunch</a></li>
        <li><a href="#happyhour">Happy Hour</a></li>
        <li><a href="#brunch">Bottomless Brunch</a></li>
        <li><a href="#dinnerparty">Dinner Party</a></li>
      </ul>
    </div>
    <div>
      <h4>Bookings &amp; Events</h4>
      <ul>
        <li><a href="#restaurant-res">Restaurant Reservations</a></li>
        <li><a href="#below-res">Below Reservations</a></li>
        <li><a href="#whatson">What's On</a></li>
        <li><a href="#privateevents">Private Events</a></li>
        <li><a href="#lineup">Week's Line-Up</a></li>
        <li><a href="#popup">Popup Booking</a></li>
        <li><a href="#notification">Notification Ticker</a></li>
      </ul>
      <h4 style="margin-top:18px;">Information Pages</h4>
      <ul>
        <li><a href="#faq">FAQ</a></li>
        <li><a href="#contact">Contact</a></li>
        <li><a href="#careers">Join Our Team</a></li>
        <li><a href="#press">Press &amp; Media</a></li>
        <li><a href="#newsletter">Join Our Newsletter</a></li>
        <li><a href="#privacy">Privacy &amp; Terms</a></li>
        <li><a href="#seo">SEO</a></li>
      </ul>
    </div>
    <div>
      <h4>Leads &amp; Messages</h4>
      <ul>
        <li><a href="#leads">Enquiries, Applications &amp; Subscribers</a></li>
      </ul>
      <h4 style="margin-top:18px;">System</h4>
      <ul>
        <li><a href="#website-settings">Website Settings</a></li>
        <li><a href="#pagetemplates">Page Templates</a></li>
        <li><a href="#users">Admin Users</a></li>
        <li><a href="#activity">Activity Log</a></li>
        <li><a href="#account">Account</a></li>
      </ul>
      <h4 style="margin-top:18px;">Help</h4>
      <ul>
        <li><a href="#troubleshooting">Troubleshooting &amp; FAQ</a></li>
      </ul>
    </div>
  </div>

  <!-- ================= CORE CONCEPTS ================= -->
  <section class="guide-section" id="concepts">
    <h2>Things You'll See Everywhere</h2>
    <p>Almost every page in this admin panel is built from the same handful of pieces. Learn these once and you can confidently use any page in the sidebar.</p>

    <h3 id="c-tabs">Tabs</h3>
    <p>Most pages split their content into tabs across the top - one tab per section of that page. Click a tab to switch to it; the page doesn't reload.</p>
    <div class="guide-mockup">
      <div class="guide-mockup-label">Example</div>
      <div class="tab-nav">
        <button type="button" class="tab-btn active">Hero &amp; Intro</button>
        <button type="button" class="tab-btn">The Food</button>
        <button type="button" class="tab-btn">Menu</button>
        <button type="button" class="tab-btn">Section Visibility</button>
      </div>
    </div>

    <h3 id="c-save">Editing Text &amp; Saving</h3>
    <p>Each tab has its own text boxes and its own <strong>Save Changes</strong> button at the bottom. Saving one tab does not affect any other tab - so if you edit three tabs, click Save on each one separately.</p>
    <ol>
      <li>Click into a text box and change the wording.</li>
      <li>Scroll down and click <strong>Save Changes</strong> for that tab.</li>
      <li>The page reloads and shows a green "Changes saved" banner at the top.</li>
    </ol>
    <div class="guide-tip"><strong>Tip:</strong> if you leave a page without clicking Save, your edits are lost - there's no auto-save.</div>

    <h3 id="c-images">Uploading Images</h3>
    <p>Every image field shows the current picture, a button to choose a replacement, and a note saying what shape ("crop ratio") it needs. You only need to upload a <em>new</em> file if you want to change the picture - leaving it empty keeps the current one.</p>
    <ol>
      <li>Click <strong>Choose File</strong> and pick a photo from your computer or phone.</li>
      <li>If a crop box pops up, drag it to frame the part of the photo you want, then confirm the crop. This happens because that image slot has a fixed shape on the live site (e.g. a wide banner or a square card) - cropping it here means it will never look stretched or squashed online.</li>
      <li>Click <strong>Save Changes</strong>. The new photo replaces the old one on the live site immediately.</li>
    </ol>
    <div class="guide-tip"><strong>Tip:</strong> use good-quality, well-lit photos. The crop tool can reframe an image but it can't fix a blurry or dark original.</div>

    <h3>Uploading Video</h3>
    <p>A few hero sections support a background video instead of a still image. Use a short, compressed <strong>MP4 (H.264)</strong> file - WEBM will not play on Safari/iPhone. Keep it under about 60&nbsp;MB and roughly 1280×720 so it loads quickly. Tick "Remove this video" to go back to the static hero image.</p>

    <h3 id="c-visibility">Section Visibility</h3>
    <p>Every page has a <strong>Section Visibility</strong> tab. It lists every section/block on that page with a tick box. Untick a box and save to <strong>hide</strong> that section from the live page - the content stays saved here, it just won't be shown, so you can bring it back any time by ticking the box again. This is the safe way to temporarily remove something without deleting your work.</p>
    <div class="guide-mockup">
      <div class="guide-mockup-label">Example</div>
      <label class="visibility-row"><input type="checkbox" checked disabled> Hero</label>
      <label class="visibility-row"><input type="checkbox" checked disabled> The Food</label>
      <label class="visibility-row"><input type="checkbox" disabled> Guest Artists <span class="help">(unticked = hidden on the live site)</span></label>
    </div>

    <h3 id="c-order">Section Order</h3>
    <p>On pages with a <strong>Section Order</strong> tab (Admin accounts only), you can drag sections up or down the list to change the order they appear in on the live page. Grab the <strong>⠿</strong> handle on the left of a row and drag it, then click <strong>Save Order</strong>. The Hero and Intro always stay fixed at the very top and aren't part of this list.</p>

    <h3 id="c-tables">Lists (FAQs, Nights, Gallery, etc.)</h3>
    <p>Repeating content - like FAQ questions, gallery photos, or a list of nights - is shown as a table. Each row has its own fields and its own <strong>Delete</strong> button. There's a <strong>Save Changes</strong> button once at the bottom that saves every row in the table at once, and a separate small form below the table to <strong>add a new row</strong>. The <strong>Order</strong> number controls where it appears on the live site - lower numbers come first.</p>

    <h3 id="c-menu-items">Menu Categories &amp; Items</h3>
    <p>Every food/drink page (Restaurant, Café, Below, Express Lunch, Happy Hour, Bottomless Brunch, Dinner Party) builds its menu the same way, inside that page's <strong>Menu</strong> tab:</p>
    <ol>
      <li><strong>Menu Categories</strong> are the tabs customers see on the live menu (e.g. "À La Carte", "Beverage Menu"). Add, rename, reorder (the Order number) or delete them here. Deleting a category deletes every item inside it too.</li>
      <li>Click a category's name under <strong>Menu Items</strong> to open it and edit the actual dishes/drinks inside - name, price, description and order.</li>
      <li>Most rows are a plain <strong>Menu Item</strong> (name + price + description). On pages that support it, the <strong>Type</strong> dropdown on each row can turn it into something else instead: <strong>Page Title</strong> (a big heading - put the subtitle in the Description box), <strong>Section Header</strong> (an uppercase label like "SNACKS"), <strong>Plain Line</strong> (a line of text with no price), or <strong>Footnote</strong> (small print at the end). This is how pages like a multi-section drinks list or a set banquet menu are built from the same simple table.</li>
      <li>Drag the <strong>⠿</strong> handle on the left of a row to reorder items within a category - this updates the Order numbers for you, so remember to click Save afterwards.</li>
    </ol>

    <h3 id="c-csv">Import / Export CSV (bulk menu editing)</h3>
    <p>Inside each menu category there's an <strong>Import / Export CSV</strong> box. This lets you edit a whole category's menu in a spreadsheet (Excel, Numbers, Google Sheets) instead of typing into the website one row at a time - handy for big menu updates.</p>
    <div class="guide-mockup">
      <div class="guide-mockup-label">Example</div>
      <div class="panel-callout" style="background:#faf6f0;border:1px solid #e0d3c4;border-radius:10px;padding:16px 18px;">
        <h3 style="margin-top:0;font-size:14px;">Import / Export CSV for À La Carte</h3>
        <p class="group-help"><a class="btn btn-sm btn-ghost">Export À La Carte as CSV</a></p>
        <div class="row-actions"><input type="file" disabled><button class="btn btn-sm" disabled>Import CSV</button></div>
      </div>
    </div>
    <ol>
      <li>Click <strong>Export [Category] as CSV</strong> to download that category's current items as a spreadsheet file - open it in Excel/Google Sheets.</li>
      <li>Edit it: columns are <strong>Type, Title, Price, Description, Order</strong> (Café's menu has no Type column, since it doesn't use headings/titles - just Title, Price, Description, Order). The Type column accepts the words <strong>Menu Item</strong> (or leave it blank), <strong>Section Header</strong>, <strong>Page Title</strong>, <strong>Plain Line</strong>, or <strong>Footnote</strong>.</li>
      <li>Save your edited file as a CSV, then click <strong>Choose File</strong> and <strong>Import CSV</strong> to upload it back.</li>
    </ol>
    <div class="guide-tip"><strong>Warning:</strong> importing a CSV <strong>replaces every item</strong> currently in that one category with whatever is in the file. It only affects the category you uploaded to - other categories are untouched. Always export a backup copy first if you're not sure.</div>

    <h3>Hiding a Whole Page From the Sidebar</h3>
    <p>Admin accounts see a small toggle switch next to most page names in the left-hand sidebar. Switching it off removes that page from the live website's navigation entirely (visitors can't find it), without touching any of its content - switch it back on any time. This is different from Section Visibility, which hides one piece of a page rather than the whole page.</p>
  </section>

  <!-- ================= HOME PAGE ================= -->
  <section class="guide-section" id="home">
    <h2>Home Page</h2>
    <p>Controls everything on the homepage, from the top header down to the footer. Open <strong>Home Page</strong> in the sidebar.</p>
    <div class="guide-page-ref">
      <h3>Tabs on this page</h3>
      <ul>
        <li><strong>Header &amp; Nav</strong> - the logo and the main navigation menu shown at the very top of every page.</li>
        <li><strong>Hero</strong> - the large banner image/text at the top of the homepage.</li>
        <li><strong>Intro</strong> - the welcome text under the hero.</li>
        <li><strong>Promo Banner</strong> - an optional announcement strip.</li>
        <li><strong>Three Spaces</strong> - the cards introducing the venue's different areas (Restaurant, Café, Below).</li>
        <li><strong>The Door</strong> / <strong>Every Mood</strong> - homepage feature sections with their own image and text.</li>
        <li><strong>What's On</strong> / <strong>Private Events</strong> - the homepage teaser blocks that link through to those full pages.</li>
        <li><strong>Footer &amp; Nav</strong> - footer text, social links and footer navigation links (shown at the bottom of every page).</li>
        <li><strong>Brand Logos</strong> - the row of partner/press logos, if shown.</li>
        <li><strong>Section Visibility</strong> / <strong>Section Order</strong> - see <a href="#c-visibility">Core Concepts</a>.</li>
      </ul>
    </div>
    <p>The <strong>Main Menu Line Up</strong> (the order pages appear in the site's main navigation) is controlled separately - see <a href="#website-settings">Website Settings</a>.</p>
  </section>

  <!-- ================= RESERVE ================= -->
  <section class="guide-section" id="reserve">
    <h2>Reserve</h2>
    <p>The dedicated reservations/booking landing page. Tabs: <strong>Hero Slides</strong> (rotating banner images), <strong>Reservations Heading</strong>, <strong>Friday &amp; Saturday</strong>, <strong>Happy Hour</strong> and <strong>VIP Tables</strong> (each a text+image block promoting that offer), plus <strong>Section Visibility</strong>.</p>
  </section>

  <!-- ================= RESTAURANT ================= -->
  <section class="guide-section" id="restaurant">
    <h2>Restaurant &amp; Menus</h2>
    <p>The full Restaurant page, including its menus. This is the page the Café/Below/etc. menu pages were modelled on - learn this one and the rest feel familiar.</p>
    <div class="guide-page-ref">
      <h3>Tabs on this page</h3>
      <ul>
        <li><strong>Hero Video</strong>, <strong>Hero &amp; Intro</strong>, <strong>The Food</strong> - top-of-page content and imagery.</li>
        <li><strong>Menu</strong> - categories and items, see <a href="#c-menu-items">Menu Categories &amp; Items</a> and <a href="#c-csv">Import/Export CSV</a>. Each category can also have its own downloadable PDF menu.</li>
        <li><strong>The Room</strong> (Express Lunch promo), <strong>Friday &amp; Saturday</strong>, <strong>Happy Hour</strong>, <strong>The Chef</strong>, <strong>Guest Artists</strong>, <strong>Guest Artist Cards</strong> - feature sections, each with its own text/image fields.</li>
        <li><strong>Restaurant Hours</strong> - the opening hours text shown on the page.</li>
        <li><strong>Gallery</strong> - the photo grid, see <a href="#c-tables">Lists</a>.</li>
        <li><strong>FAQs</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</li>
      </ul>
    </div>
  </section>

  <!-- ================= RESTAURANT RESERVATIONS ================= -->
  <section class="guide-section" id="restaurant-res">
    <h2>Restaurant Reservations</h2>
    <p>The page customers land on when booking a restaurant table (usually an embedded reservation widget). Tabs: <strong>Hero</strong>, <strong>Reservation Widget</strong> (the booking widget code/link), <strong>Content</strong> (any supporting text), <strong>Section Visibility</strong>.</p>
  </section>

  <!-- ================= BELOW RESERVATIONS ================= -->
  <section class="guide-section" id="below-res">
    <h2>Below Reservations</h2>
    <p>The equivalent booking page for Below. Below doesn't take table bookings online - instead this page shows a heading, optional sub-text, and a <strong>"DM TO BOOK"</strong> button that links out to Instagram (or wherever you set it) so guests message to book. Edit the heading, sub-text and button label/link under the <strong>Booking Button</strong> tab. If you leave the button's own link empty, it automatically falls back to the Instagram URL set in Home Page &gt; Footer &amp; Nav.</p>
  </section>

  <!-- ================= CAFE ================= -->
  <section class="guide-section" id="cafe">
    <h2>Café</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Menu</strong> (categories/items - no Type dropdown here, just Item/Price/Description, since the Café menu has no headings or titles), <strong>Gallery</strong>, <strong>Hours &amp; Location</strong>, <strong>More Of The House</strong> (closing promo section), <strong>Section Visibility</strong>, <strong>Section Order</strong>. Café prices are typed exactly as you want them shown (e.g. "$5 / $6") rather than a single number.</p>
  </section>

  <!-- ================= BELOW ================= -->
  <section class="guide-section" id="below">
    <h2>Below</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>From Cocktails To Late Night</strong>, <strong>Menu</strong> (see <a href="#c-menu-items">Menu Categories &amp; Items</a>), <strong>Music</strong> (also manages the list of "Nights", e.g. "Monday - Jazz"), <strong>Guest Artists</strong>, <strong>VIP Tables</strong>, <strong>Below Hours</strong>, <strong>VIP Bottle Service Popup Contact Form</strong> (controls the form opened by the "VIP ENQUIRY" button - submissions land in Lead Management &gt; VIP Enquiries), <strong>FAQs</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= WHAT'S ON ================= -->
  <section class="guide-section" id="whatson">
    <h2>What's On</h2>
    <p>An events/offers overview page that links through to Happy Hour, Dinner Party and Brunch. Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Featured Event Sections</strong>, <strong>Happy Hour</strong>, <strong>Friday &amp; Saturday Dinner Party</strong>, <strong>Weekend Bottomless Brunch</strong> (each a promo block), <strong>Live &amp; Late</strong>, <strong>Guest Artists</strong>, <strong>FAQs</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= EXPRESS LUNCH ================= -->
  <section class="guide-section" id="expresslunch">
    <h2>Express Lunch</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Gallery</strong>, <strong>Menu</strong> (see <a href="#c-menu-items">Menu Categories &amp; Items</a> and <a href="#c-csv">Import/Export CSV</a>), <strong>Closing Section</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= HAPPY HOUR ================= -->
  <section class="guide-section" id="happyhour">
    <h2>Happy Hour</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Gallery</strong>, <strong>Menu</strong> (see <a href="#c-menu-items">Menu Categories &amp; Items</a> and <a href="#c-csv">Import/Export CSV</a>), <strong>Closing Section</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= BOTTOMLESS BRUNCH ================= -->
  <section class="guide-section" id="brunch">
    <h2>Bottomless Brunch</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Gallery</strong>, <strong>Menu</strong> (see <a href="#c-menu-items">Menu Categories &amp; Items</a> and <a href="#c-csv">Import/Export CSV</a>), <strong>Guest Artists</strong>, <strong>Guest Artist Cards</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= DINNER PARTY ================= -->
  <section class="guide-section" id="dinnerparty">
    <h2>Dinner Party</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Gallery</strong>, <strong>Menu</strong> (see <a href="#c-menu-items">Menu Categories &amp; Items</a> and <a href="#c-csv">Import/Export CSV</a>), <strong>Guest Artists</strong>, <strong>Guest Artist Cards</strong>, <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= PRIVATE EVENTS ================= -->
  <section class="guide-section" id="privateevents">
    <h2>Private Events</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Event Cards</strong> (the different event types/packages shown on the page, see <a href="#c-tables">Lists</a>), <strong>Make The House Yours</strong> (closing section), <strong>Enquiry Emails</strong> (who receives an email when someone submits the enquiry form on this page - submissions also always land in Lead Management &gt; Private Event Enquiries), <strong>Klaviyo Integration</strong> (connects event enquiries to your Klaviyo account, if used), <strong>Section Visibility</strong>, <strong>Section Order</strong>.</p>
  </section>

  <!-- ================= LINE-UP ================= -->
  <section class="guide-section" id="lineup">
    <h2>Week's Line-Up</h2>
    <p>Manages the "See This Week's Line-Up" section that appears on the Below page. Tabs: <strong>See This Week's Line-Up</strong> (heading/intro text), <strong>DJ / Line-up Cards</strong> (one card per DJ/act, with photo, name and day - see <a href="#c-tables">Lists</a>), <strong>Section Visibility</strong>.</p>
  </section>

  <!-- ================= POPUP BOOKING ================= -->
  <section class="guide-section" id="popup">
    <h2>Popup Booking</h2>
    <p>Controls the "Book A Table" popup window that can appear site-wide. A single form with no tabs - edit its text/button, then <strong>Save Changes</strong>.</p>
  </section>

  <!-- ================= NOTIFICATION TICKER ================= -->
  <section class="guide-section" id="notification">
    <h2>Notification Ticker</h2>
    <p>The scrolling announcement bar that can appear above the header (e.g. for a holiday notice or special offer).</p>
    <div class="guide-page-ref">
      <h3>Tabs on this page</h3>
      <ul>
        <li><strong>Ticker Settings</strong> - turn the ticker on/off, and set its background colour, text colour and scroll speed.</li>
        <li><strong>Messages</strong> - the list of messages shown in the ticker, each with optional text and a link, see <a href="#c-tables">Lists</a>. If there's more than one, they rotate.</li>
        <li><strong>Page Visibility</strong> - tick which pages the ticker is allowed to show on. Unticking everything hides the ticker everywhere even if it's turned on in Settings.</li>
      </ul>
    </div>
  </section>

  <!-- ================= FAQ ================= -->
  <section class="guide-section" id="faq">
    <h2>FAQ</h2>
    <p>The site-wide Frequently Asked Questions page. Tabs: <strong>Hero Video</strong>, <strong>Heading</strong>, <strong>Questions &amp; Answers</strong> (see <a href="#c-tables">Lists</a>), <strong>Section Visibility</strong>. Note several other pages (Restaurant, Below, What's On) also have their own separate FAQs tab for questions specific to that page - this FAQ page is the general, site-wide one.</p>
  </section>

  <!-- ================= CONTACT ================= -->
  <section class="guide-section" id="contact">
    <h2>Contact</h2>
    <p>Tabs: <strong>Hero Video</strong>, <strong>Intro</strong>, <strong>Contact Details &amp; Map</strong> (address, phone, email, opening hours and the embedded map), <strong>Section Visibility</strong>.</p>
  </section>

  <!-- ================= CAREERS ================= -->
  <section class="guide-section" id="careers">
    <h2>Join Our Team</h2>
    <p>The careers/jobs page. Tabs: <strong>Intro</strong>, <strong>Application Form</strong> (the form fields candidates fill in), <strong>Section Visibility</strong>. Submitted applications land in Lead Management &gt; Job Applications.</p>
  </section>

  <!-- ================= PRESS ================= -->
  <section class="guide-section" id="press">
    <h2>Press &amp; Media</h2>
    <p>Tabs: <strong>Hero Image/Video</strong>, <strong>Intro</strong>, <strong>Featured In</strong> (logos/links of press coverage), <strong>Media Enquiry Popup</strong> (the contact form journalists use - submissions land in Lead Management &gt; Press Enquiries), <strong>Section Visibility</strong>.</p>
  </section>

  <!-- ================= NEWSLETTER ================= -->
  <section class="guide-section" id="newsletter">
    <h2>Join Our Newsletter</h2>
    <p>Controls the newsletter sign-up page, which uses Klaviyo for the actual sign-up form and email tracking.</p>
    <ul>
      <li>The Klaviyo <strong>Company ID</strong> (the short code - not the longer Private API Key) is set here and is what turns on Klaviyo's tracking script site-wide (in the page header, so it applies to every page, not just this one).</li>
      <li>The embedded sign-up form itself is pasted in as a Klaviyo embed code/snippet.</li>
      <li>New subscribers also appear in Lead Management &gt; Subscribers if they sign up through the site's own subscribe form.</li>
    </ul>
  </section>

  <!-- ================= PRIVACY ================= -->
  <section class="guide-section" id="privacy">
    <h2>Privacy &amp; Terms</h2>
    <p>A single long-text legal page. Tabs: <strong>Heading &amp; Intro</strong> (one large text box for the whole policy), <strong>Section Visibility</strong>.</p>
  </section>

  <!-- ================= SEO ================= -->
  <section class="guide-section" id="seo">
    <h2>SEO</h2>
    <p>One card per page on the site, letting you control how that page appears in Google search results and what its web address is.</p>
    <ul>
      <li><strong>SEO Title</strong> - shown as the clickable headline in Google (your site name is added automatically after it).</li>
      <li><strong>SEO Keyphrase</strong> - the main phrase you want that page to be found for (e.g. "restaurant surry hills").</li>
      <li><strong>Meta Description</strong> - the short blurb shown under the title in Google search results.</li>
      <li><strong>URL Slug</strong> - the page's web address (e.g. setting this to <code>menu</code> makes the page load at yoursite.com/menu). Letters, numbers and hyphens only. The homepage always stays at the site's root address and can't be changed.</li>
    </ul>
    <p>Leave any field blank to fall back to that page's normal heading/text or default address. Each page's card has its own Save button - save them one at a time.</p>
  </section>

  <!-- ================= LEADS ================= -->
  <section class="guide-section" id="leads">
    <h2>Enquiries, Applications &amp; Subscribers</h2>
    <p>Grouped under <strong>Lead Management</strong> in the sidebar - anyone who fills in a form anywhere on the site ends up in one of these lists:</p>
    <ul>
      <li><strong>Enquiries</strong> - Private Event enquiry form submissions.</li>
      <li><strong>VIP Enquiries</strong> - Below's VIP Bottle Service popup form submissions.</li>
      <li><strong>Applications</strong> - Job Applications from the Join Our Team page.</li>
      <li><strong>Press Enquiries</strong> - Media Enquiry Popup submissions from the Press &amp; Media page.</li>
      <li><strong>Subscribers</strong> - newsletter sign-ups made through the site's own subscribe form.</li>
    </ul>
    <p>New, unread entries show a red number badge in the sidebar next to that list's name (and a combined total next to "Lead Management"). Click into any list to read the full details of an entry and mark it as read. These lists only hold submissions already made - they don't control the forms themselves (edit the form's own page for that).</p>
  </section>

  <!-- ================= WEBSITE SETTINGS ================= -->
  <section class="guide-section" id="website-settings">
    <h2>Website Settings</h2>
    <p>Sitewide technical settings, under <strong>System &gt; Website Settings</strong> (Admin accounts only). Tabs:</p>
    <ul>
      <li><strong>Logo Settings</strong> - upload the site logo(s) used in the header/footer.</li>
      <li><strong>Colour Theme</strong> - the site's main brand colours.</li>
      <li><strong>Main Menu Line Up</strong> - drag to reorder the pages shown in the site's main navigation menu. "Home" always stays first and isn't part of the draggable list.</li>
      <li><strong>Search Engine Visibility</strong> - a sitewide switch to allow or block search engines from indexing the site (separate from the per-page SEO details on the <a href="#seo">SEO</a> page).</li>
      <li><strong>Email (SMTP)</strong> - the outgoing email account the website sends enquiry/notification emails from. There's a "Send test email" button here to confirm it's working.</li>
      <li><strong>Maintenance Mode</strong> - puts the whole public site behind a simple "we'll be back soon" page while you work on it. The admin panel itself stays accessible so you can keep editing. Remember to switch this off when you're done.</li>
    </ul>
  </section>

  <!-- ================= PAGE TEMPLATES ================= -->
  <section class="guide-section" id="pagetemplates">
    <h2>Page Templates</h2>
    <p>Lets you create a brand-new page on the live site straight from the admin panel, without any coding - useful for one-off events (e.g. "Melbourne Cup", "New Year's Eve"). You can have up to <strong>2</strong> of these custom pages at a time.</p>
    <ol>
      <li>Open <strong>System &gt; Page Templates</strong>.</li>
      <li>Under "Create a New Page", enter a <strong>Page Title</strong> (becomes the page heading and its sidebar label) and, optionally, a <strong>Slug</strong> (the web address - leave blank to generate one automatically from the title).</li>
      <li>Click <strong>Create Page</strong>. The page goes live immediately, using the "Event Page" layout: a top intro, a Set Menu with as many "sittings" as you like (e.g. "5:30 PM Sitting" / "7:30 PM Sitting"), each with its own price, dishes and optional add-ons, and a closing summary.</li>
      <li>Its content starts empty/placeholder - find its name near the bottom of the main sidebar and open it to fill in real text and photos, exactly like any other page.</li>
      <li>When the event is over, come back here and click <strong>Delete</strong> next to it to permanently remove the page, its admin section and all its content - this frees up the slot to create a new one.</li>
    </ol>
    <div class="guide-tip"><strong>Note:</strong> deleting a custom page is permanent and cannot be undone. If you might want the same content again later, consider leaving it and just using Section Visibility to hide it from the live site instead, rather than deleting it outright. You can reuse the same page name later even after deleting - the system checks for this automatically.</div>
  </section>

  <!-- ================= USERS ================= -->
  <section class="guide-section" id="users">
    <h2>Admin Users</h2>
    <p>Manage who can log into this admin panel (Admin accounts only). There are three access roles, and an account can hold more than one at once:</p>
    <ul>
      <li><strong>Admin</strong> - full access to everything, including this Users page, Website Settings and Page Templates.</li>
      <li><strong>Content Editor</strong> - can edit all the content pages (Home, Restaurant, Below, etc.) but not Users, Website Settings or Page Templates.</li>
      <li><strong>Lead Management</strong> - can only view the Enquiries/Applications/Subscribers lists.</li>
    </ul>
    <p>To add someone: enter a username and email and tick the roles they need, then click <strong>Add</strong>. They'll receive an email to set their own password. At least one account must always keep the Admin role, so the system won't let you remove the last one.</p>
  </section>

  <!-- ================= ACTIVITY LOG ================= -->
  <section class="guide-section" id="activity">
    <h2>Activity Log</h2>
    <p>A read-only history of changes made in this admin panel - who changed what, and when. Useful for checking what happened if something on the site looks different than expected, or for seeing what a team member has been working on. Filter it by username using the dropdown at the top.</p>
  </section>

  <!-- ================= ACCOUNT ================= -->
  <section class="guide-section" id="account">
    <h2>Account</h2>
    <p>Your own personal login details - available to every admin account. Update your username, add an email address (needed to use "Forgot password" if you're ever locked out), or change your password. Leave the password fields blank if you only want to change your username or email.</p>
  </section>

  <!-- ================= TROUBLESHOOTING ================= -->
  <section class="guide-section" id="troubleshooting">
    <h2>Troubleshooting &amp; FAQ</h2>
    <h3>I saved a change but the live site still looks the same</h3>
    <ul>
      <li>Check you clicked <strong>Save Changes</strong> on the correct tab - each tab saves separately.</li>
      <li>Check the section isn't turned off under that page's <strong>Section Visibility</strong> tab.</li>
      <li>Try a hard refresh of the live site (Ctrl+F5 or Cmd+Shift+R) - your browser may be showing a cached copy of the page.</li>
    </ul>
    <h3>My uploaded photo looks stretched, squashed or cropped oddly</h3>
    <p>Use the crop tool that pops up when you upload (see <a href="#c-images">Uploading Images</a>) to reframe it to the shape that slot needs, rather than uploading an image that's already a very different shape.</p>
    <h3>I can't find a page I know exists</h3>
    <p>Check an Admin hasn't switched off its sidebar visibility toggle (see <a href="#c-tabs">Things You'll See Everywhere</a>, "Hiding a Whole Page"), and check it hasn't been unticked under <strong>Section Visibility</strong> if it's a section rather than a whole page.</p>
    <h3>My CSV import gave an error or didn't look right</h3>
    <p>See <a href="#c-csv">Import/Export CSV</a> - the header row must exactly match what that page expects (export a fresh copy first to see the exact format), and remember an import <strong>replaces</strong> everything already in that category.</p>
    <h3>I'm locked out / forgot my password</h3>
    <p>Use the "Forgot password" link on the login page - this only works if you have an email address saved under <a href="#account">Account</a>. If you don't, ask another Admin to add one for you or reset it from <a href="#users">Admin Users</a>.</p>
    <h3>Something looks broken after my change</h3>
    <p>Check the <a href="#activity">Activity Log</a> to see exactly what was changed and when, and undo it by editing that field back. If you're ever unsure, it's always safe to ask for help before making further changes.</p>

    <a class="guide-back-top" href="#concepts">↑ Back to top</a>
  </section>

</div>
<?php include __DIR__ . '/layout_end.php'; ?>
