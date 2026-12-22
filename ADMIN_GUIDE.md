# Construction site — Admin how-to

Short answers for common “how do I…?” questions.  
For install, see [README.md](README.md).  
For **Local → production** (full site: content, media, plugins), see [DEPLOY.md](DEPLOY.md).  
For build roadmap, see [DEVELOPMENT_PLAN.md](DEVELOPMENT_PLAN.md).

All site chrome settings live under **Appearance → Construction** in WP Admin.

---

## Change the logo

WordPress has two different images:

| Setting | What it is |
|---|---|
| **Site Logo** (header) | Brand mark next to the site name |
| **Site Icon** (Settings → General) | Favicon in the browser tab — **not** the header logo |

**Easiest for this theme:** **Appearance → Construction → Select logo** → pick/upload from Media → Save.  
That stores a Media Library file and sets WordPress’s native **Site Logo** (`custom_logo`) so the header uses it.

You can also set Site Logo via **Appearance → Customize → Site Identity** (when Customizer is available).

**Remove logo** restores the theme placeholder.

---

## Change phone, email, or address

1. **Appearance → Construction**.
2. Edit **Email**, **Phone (display)**, **Phone (tel link)**, and addresses (LV / EN / RU).
3. **Save Changes**.

These values appear in the header, mobile drawer, and contact section.  
Saving also refreshes the multilingual homepage contact text.

---

## Change the site / company name next to the logo

That text is the WordPress **Site Title**:

**Settings → General → Site Title** → Save.

---

## Languages (LV / EN / RU)

Languages are managed by **Polylang**, not the Construction settings page.

| Task | Where |
|---|---|
| Add / edit languages | **Languages** (Polylang menu) |
| Switch language on the site | Header language links (LV / EN / RU) |
| Translate a page | Edit the page → Polylang language box → “+” for other languages |
| Translate menus | One Primary menu per language (Polylang) |

### Language must stay the same when I navigate

Clicking the **logo** (or home) keeps the **current** language.  
Only the **language switcher** should change language.

If the logo jumps back to Latvian after a theme update, hard-refresh the browser (cached assets).

---

## Edit homepage content

1. Open the front page for that language (e.g. **Sākums** / **Home** / **Главная**).
2. Edit blocks in the block editor and update.

Homes are linked as translations in Polylang. Edit each language separately (or use Polylang’s translation workflow).

To **reset** from theme seed (destroys edits): `?construction_rebuild_homes=1&force=1` — see “Where content lives” above.

---

## Contacts page

Pages: **kontakti** (LV) / **contacts** (EN) / **kontakty** (RU).

Linked in the Primary menu (desktop + mobile drawer) and footer.

Edit text under **Pages**. Contact values in the header still come from **Appearance → Construction**.

**Rank Math focus keywords** (already seeded on Local): LV `kontakti` · EN `contact` · RU `контакты`.

A contact page will not hit Rank Math’s “600 words” target — that check can stay red. Keyword in title/meta/URL/content, an image alt, and an internal link matter more.

Seed missing pages (keeps existing content):

`/wp-admin/?construction_rebuild_contacts=1`

Forced reseed: add `&force=1` (overwrites DB content from theme seed).

---

## Construction documents (Būvdokumentu kārtošana)

In **Pages**, open **Būvniecības dokumentācija un nodošana ekspluatācijā** or its linked English or Russian translation. Use List View to select the **Cover** for the photo, focal point, overlay and height. Edit the heading, introduction and buttons directly on the page.

On the Latvian page, each heading stays in view beside the list on wide screens. The first heading sits on the left and the second on the right. In **List View**, select the outer **Group** to change the dark title background or the **Group** containing the service grid to change the light list background. Use **Styles → Color** for each group. On small screens the heading comes first in both sections. The final **Buttons** block sits below both sections, above the site footer.

Each section contains a **Grid**. In List View, move or duplicate a service by its title to keep its marker, heading and description together. The Latvian page uses small timber-colored dots (**OAKS Build → Punkts**). The English and Russian pages use individual service icons. Select any marker's **Icon** block to change the color or width, or choose **Replace** to select another symbol. Edit the corresponding translation separately.

Edit the search title and description in **Rank Math → Edit Snippet** for each translation. The title also appears in the browser tab. WordPress builds the service catalog for search engines from the visible section headings, service names and descriptions. Keep the existing group classes when rearranging these blocks. The Cover block supplies the translated image description.

Both buttons use the `construction-request--documents` class. Keep it when editing the button label or contact link. Change the message hint and request type under **Appearance → Request form**. Edit each navigation label under **Appearance → Menus** in the corresponding Primary menu.

## Cost-estimating page (Tāmēšana)

Pages: **tamesana** (LV) / **cost-estimating** (EN) / **sostavlenie-smet** (RU), linked as Polylang translations and listed third in each Primary menu.

The top of the page is one **Cover** block: a blueprint photo behind the centred title and lead. Under it the page is split vertically into two halves: **private clients** (house cost estimate, pale blue) and **companies** (development project assessment, black). Both buttons open the request form with the matching request type.

| Change | Where |
|---|---|
| Any text, list item, button label or link | **Pages → Edit** (each language separately) |
| Hero photo | Click the photo area (or select **Cover** in **List View**) → toolbar **Replace**. The new photo is shown in greyscale automatically. |
| Which part of the photo shows | Cover → sidebar **Focal point** (drag the circle) |
| Photo description for search engines | Cover → sidebar **Alternative text** (keep the focus keyword in it, e.g. "Tāmēšana …") |
| Hero height on desktop | Cover → sidebar **Minimum height** (phones use a shorter height set by the theme) |
| Pale overlay over the photo | Cover → **Styles** tab → **Overlay**: gradient **Mist veil**. Choosing a dark overlay turns the hero text white. |
| Greyscale filter | Cover toolbar → **Apply duotone filter** → **Greyscale** |
| Browser title, meta description, focus keywords | **Rank Math** panel on that page |

Rank Math LV focus keywords start with `tāmēšana` (then `tāmēšanas pakalpojumi, tāmju sastādīšana, tāmju sagatavošana, mājas būvniecības tāme`); EN `construction cost estimating …`; RU `составление смет …`. Editing them in Rank Math is safe — reseeding never overwrites filled fields.

Rank Math scores this page about 70. The remaining red checks need visible content: about 600 words of text, the keyword in an H2/H3, and one link to another website. The "power word", "number", "sentiment", "Table of Contents" and "Content AI" checks can stay red.

Seed missing pages (keeps existing content, imports the hero photo into the Media Library if needed, adds menu items):

`/wp-admin/?construction_rebuild_estimate_pages=1`

Forced reseed: add `&force=1` (deletes and recreates only the three estimate pages).

---

## Request form (Pieteikumu forma)

One form, used in two places:

- **Pop-up:** any button with the CSS class `construction-request` opens it (select the button → Block → Advanced → Additional CSS class). `construction-request--estimate`, `construction-request--assessment` and `construction-request--documents` preset the request type and the message hint. The pop-up title is the button text. The homepage, audience pages, documentation service and Tāmēšana pages use this form.
- **On a page:** the **Request form** block (block inserter → "Request form"). It sits under the contact details on the Contacts pages; move or remove it like any block.

Without JavaScript the buttons keep their normal link (contacts page).

**Edit everything under Appearance → Request form:**

| Setting | Notes |
|---|---|
| Fields | Show / Required per field, label and hint per language. Email is always shown and required (needed for replies and the confirmation). |
| Send requests to | Empty = the email from Appearance → Construction. Reply to a request email to answer the visitor. |
| Confirmation email | On/off; subject and text per language. Placeholders `{name}` `{request}` `{site}` `{phone}` `{email}`. It never repeats the visitor's message. |
| Texts and messages | Every visible text and error message per language. An empty box falls back to the default. |

**Sending:** through `wp_mail()`, i.e. WP Mail SMTP on production. Local uses PHP mail (Mailpit); do not copy the droplet's Gmail settings to Local.

**Spam:** a hidden honeypot field, a minimum fill time (signed by the server) and at most 5 requests per visitor per hour. Bots get a normal success message and nothing is sent.

---

## Projects (Projekti)

**Add / edit projects in one place:** **Projects** in the WP Admin menu (not by editing page blocks by hand).

**One project = one row** for all languages. Titles and descriptions for LV / EN / RU live on the same edit screen (language tabs). Cover image and gallery are shared.

| Field | Where |
|---|---|
| Title + description (LV / EN / RU) | Main editor title + content — switch language in the sidebar (**Language**) |
| Cover image | Featured image (Cover image) |
| Gallery photos | **Project gallery** box — Add images, drag to reorder (shared for all languages) |
| Shareable slug | Permalink under the title (e.g. `salaspils`) |

Share URL (also shown in the **Shareable link** box):

`https://yoursite/projekti/#salaspils`  
(EN/RU use `/projects/` or `/proekty/` with the same `#slug`.)

That link opens the project modal on the projects page. The slug must be unique among projects. If it is already used, WordPress shows an error and keeps the previous slug.

### Languages

Do **not** create separate Polylang translations for Projects. Use the sidebar **Language** switcher to edit LV / EN / RU in the same title + block editor. Pages and menus still use Polylang as usual.

### Automatic homepage + projects page

- Homepage **Completed projects** marquee uses the **Home projects marquee** block — it lists published projects automatically.
- Projects page uses the **Projects grid** block — same source.

You do **not** need to add cards manually on those pages. Publish a project → it appears in both places (correct language text on each site language).

**Edit from the page editor:** open the Projects (or Home) page → select the projects block → manage cards there:

- **Add project** — creates a disabled draft and opens quick edit  
- **Edit** — titles, plain-text descriptions, slug, cover, gallery (or **Open full editor** for rich description)
- **Disable / Enable** — disabled projects stay in admin but are hidden on the site  
- **Remove** — permanently deletes the project (asks for confirmation)

**Save project** applies the changes to the site immediately. Saving the surrounding page is unnecessary. An empty or already-used slug shows an error and leaves the project unchanged.

Pages: **projekti** (LV) / **projects** (EN) / **proekty** (RU). Clicking a card opens the modal (gallery, title, description). Close with ×, backdrop, or Escape.

### Seed / merge / reset CPT

Safe (only if no projects exist): `/wp-admin/?construction_seed_projects=1`  
Forced reseed (deletes CPT projects and recreates the 5 catalog ones): add `&force=1`  
Merge old Polylang triples into one post per project: `/wp-admin/?construction_merge_projects=1`

Reset projects **page** chrome to the dynamic block: `?construction_rebuild_projects=1&force=1`

---

## Menus (Projekti, etc.)

**Appearance → Menus** (or Site Editor navigation).

Assign a **Primary** menu for each Polylang language so EN/RU don’t show LV labels.

---

## Mobile menu

On small screens: hamburger → drawer with nav, languages, and contact.  
No extra setting — same logo / phone / email as desktop.

---

## Where content lives

**All page content lives in the WordPress database.** Edit it under **Pages → Edit** (each Polylang language separately).

| What | Where |
|---|---|
| Hero, services (intro + 3 vertical phase sections), FAQ | **Pages → Edit** (block editor) |
| Realized projects (home) + projects page grid | **Projects** CPT (auto via blocks) |
| Projects page heading | **Pages → Edit → page title**; the Projects grid block displays this title |
| Browser tab title, meta, focus keyword | **Rank Math** on that page |
| Logo, phone, email (header / mobile menu) | **Appearance → Construction** |
| Site name | **Settings → General** |
| Header “Menu / Close” labels | Theme chrome strings (rarely changed) |

`construction_strings()` in the theme is a **seed only** (first install / forced reset). Changing PHP does **not** update live pages.

### Rebuild URLs (use carefully)

| URL | Effect |
|---|---|
| `?construction_rebuild_homes=1` | Create missing home pages only — **keeps** existing DB content |
| `?construction_rebuild_homes=1&force=1` | **Deletes and reseeds** homes from theme (destructive) |
| `?construction_rebuild_projects=1` | Create missing projects pages only |
| `?construction_rebuild_projects=1&force=1` | **Deletes and reseeds** projects pages (dynamic block) |
| `?construction_seed_projects=1` | Seed Projects CPT from catalog if empty |
| `?construction_seed_projects=1&force=1` | **Deletes and reseeds** all CPT projects (5 multilingual posts) |
| `?construction_merge_projects=1` | Merge old 3-posts-per-project rows into one post each |
| `?construction_rebuild_contacts=1` | Create missing contacts pages only |
| `?construction_rebuild_contacts=1&force=1` | **Deletes and reseeds** contacts pages |
| `?construction_rebuild_estimate_pages=1` | Create missing Tāmēšana pages (+ photos, menu items) |
| `?construction_rebuild_estimate_pages=1&force=1` | **Deletes and reseeds** the three Tāmēšana pages |

Saving **Appearance → Construction** no longer rebuilds pages (so your edits stay safe).

---

## SEO / browser tab title (Rank Math)

Rank Math scores **do not** read the theme PHP file. They only look at:

1. The **Focus Keyword** field in Rank Math (must be filled in), and  
2. The page content already in WordPress, plus SEO title / meta description in Rank Math.

If the checklist says “Set a Focus Keyword…” nothing else will turn green until you set it.

### Steps

1. Open the page (e.g. **Sākums** / **Home**).
2. In the editor sidebar, open **Rank Math SEO** (or the Rank Math panel below the content).
3. Set **Focus Keyword**, e.g.:
   - LV: `būvniecības vadība un uzraudzība`
   - EN: `construction management and supervision`
   - RU: `управление и надзор в строительстве`
4. Set **SEO Title** so it **starts with** that phrase (or includes it near the start).
5. Set **SEO Meta Description** and include the phrase once.
6. Click **Update**, then reopen Rank Math Score — keyword checks should improve.

“Use Content AI” can stay red (upsell). Internal links / keyword in every H2 are optional.

Without Rank Math, the theme still has fallback SEO strings; with Rank Math active, the plugin wins.

---

## Theme files vs admin

| Change | Prefer |
|---|---|
| Logo, phone, email, address | **Appearance → Construction** |
| Site title | **Settings → General** |
| Page text / images | Block editor on that page |
| Languages | **Polylang** |
| Layout / CSS / new sections | Theme code in `theme/construction/` |

---

## Local development reminder

Theme path in this repo: `theme/construction/`  
Usually symlinked into Local’s `wp-content/themes/construction`.

After pulling CSS/JS changes, hard-refresh the browser (theme version is bumped in `functions.php` / `style.css`).

---

## Performance tips (Lighthouse)

See the table in [DEPLOY.md](DEPLOY.md) (“Performance / Lighthouse”).

Image markup improvements apply to **new** content or a **forced** page reseed (`&force=1`). Prefer editing images in the block editor so the database stays the source of truth.
