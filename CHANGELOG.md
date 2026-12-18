# Changelog

All notable changes to the RequestDesk Connector plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.78.1] - 2026-12-18

### Changed
- **The RequestDesk submenu is ordered by use.** Each page added itself at its own admin_menu priority, so the submenu listed features in the order they were built. It now runs daily work (Dashboard, Content Audit, Bulk Optimizer, Video Opportunities, Brand Assets), then maintenance (Rescan Tools, IndexNow), then setup (Settings, Headless API, Headless Sites, Template Importer). The first item is labeled Dashboard, not RequestDesk, and Bulk Tools is labeled Rescan Tools so it is not confused with the Bulk Optimizer. No page, slug or permission changed.

## [2.78.0] - 2026-12-18

### Changed
- **A headless site gets one admin menu.** Each content type of a headless site had its own top-level menu, so a site with two types showed two entries side by side: Content Cucumber's admin listed "EO Voices Episodes" and "EO Voices Pages" as separate menus. The first type's menu now carries the site name ("EO Voices") and every other type of that site is a submenu under it ("All Episodes", "All Pages"). A site with one type keeps its full menu name. Nothing changes in the content, the post types, their slugs or the headless API.
- **The Connector's content menus sit together.** Partners, Case Studies, Offers, Glossary, Research, Videos, Events, Audit Requests, each headless site and RequestDesk each took their own top-level position from 25 to 31, so they were scattered among other plugins' menus (HubSpot sat in the middle of them on Content Cucumber). They now form one block after Comments, between two dividers. Every menu keeps its own items, and a menu the site does not have is skipped.

## [2.77.1] - 2026-12-17

### Fixed
- **`POST /author` renames a byline user who has no role.** The name fix applied only to authors and contributors, so a former writer whose role had been removed kept a wrong display name on live posts with no way to change it through the API. Content Cucumber user 66 shows as "Meghan" on its author page and posts, where Isaac Morey confirmed the writer's name is Meghan Trimble. A user with no role now counts as a byline user. Administrators and editors are still never changed, and email, login, password and role still never change.

## [2.77.0] - 2026-12-17

### Added
- **`POST /author-bio/<user_id>` sets a user's biographical info.** No API route wrote the `description` user meta, so the bio on an author archive could only be typed in wp-admin, one user at a time. Content Cucumber had 34 writers with published posts and no bio, which kept their author pages out of the index. The route writes that one field and nothing else on the user (no role, email, login or password), reads it back and returns 500 if it did not persist. `dry_run` returns the before and after. An empty bio is refused, so the route cannot clear one.

## [2.76.0] - 2026-12-16

### Added
- **`POST /seo-meta/<id>` sets a post's SEO description and title as post meta only.** The only API path for these was `/publish` with `post_id`, which runs `wp_update_post`: it needs the post's title, status and categories passed back, bumps the modified date, and gives a post with no categories the default one. Content Cucumber had 155 blog posts showing Yoast's site-wide default description ("Real humans writing real content...") and no safe way to fix them in bulk. The route writes `_requestdesk_seo_description` / `_requestdesk_seo_title`, and on a Yoast site also `_yoast_wpseo_metadesc` / `_yoast_wpseo_title`, so the value is right in either `yoast_mode` and shows in Yoast's editor box. Every write is read back; a value that does not persist returns 500. `dry_run` returns the before and after of each field. An empty value is refused, so the route cannot clear a field.

## [2.75.4] - 2026-12-15

### Added
- **`POST /aeo-qa/<id>` takes `mode: "clear"`.** The endpoint refused an empty `qa_pairs` list, so the API could replace or append Q&A but never remove it: Content Cucumber post 1339 kept five FAQ answers after its body was reverted, with only the wp-admin meta box able to remove them. `clear` empties the pairs, drops the FAQPage schema and empties `_requestdesk_manual_qa_pairs`, the same end state as deleting every pair in the meta box. It takes no `qa_pairs`. An empty list in `replace` or `append` is still refused, so a bad payload cannot wipe a post's Q&A by accident.

## [2.75.3] - 2026-12-10

### Fixed
- **`POST /post-author` sets the PublishPress Authors byline too.** On a site running PublishPress Authors, author archives and `author` queries read the plugin's `author` taxonomy, not `post_author`. Posts moved with `/post-author` kept the old byline term (or none), so Vijay's 12 Talk Commerce posts never appeared on /author/vijay. The route now makes the user's author term the post's only byline (creating the term from the user when missing), reads it back, and reports it as `byline_term`. Sites without the plugin are unchanged.

## [2.75.2] - 2026-12-10

### Fixed
- **`GET /headless/posts` filters by `author`.** The route ignored the parameter, so talk-commerce.com/author/vijay listed every post on the site. It now takes an author slug (the user's `user_nicename`, the same `author.slug` each post returns) and returns only that user's posts; an unknown slug returns no posts rather than all of them.

## [2.75.1] - 2026-12-10

### Changed
- **`POST /author` can correct a byline user's name.** When the email and the login both belong to the same existing user, and that user is an author or contributor (not an editor or admin), the first name, last name and display name sent are applied and read back, with `before` and `user` in the answer and `would_update` on a dry run. Email, login, password and role never change, and every other existing user is still returned unchanged. Needed to add Vijay's last name, Golani, to the Talk Commerce account created in 2.75.0.

## [2.75.0] - 2026-12-10

### Added
- **`POST /author` creates a byline user.** Takes `login`, `email`, optional `display_name`, `first_name`, `last_name`, and `role` (`author` or `contributor` only, default `author`; an API key can add a writer, never an editor or admin). A user who already has that email or login is returned unchanged with `created: false`; an email and login that belong to two different users is a 409. New users get a random password and no notification email. `dry_run` reports what would be created. The new user is read back before success is reported. Needed because Talk Commerce had no account for Vijay, so `/post-author` could not assign his 12 "Our Guy in India" drafts, and the WordPress container has no wp-cli.
## [2.74.0] - 2026-12-08

### Added
- **`[requestdesk_video_grid placement="videos"]` shows a curated video grid on a WordPress-rendered page.** It draws every published Video with that placement as a masonry grid: Shorts in 9:16 frames, long-form in 16:9 frames two columns wide, ordered by the Order field and then newest. Each card shows the YouTube thumbnail and loads the player (youtube-nocookie) only on click. Curation stays in wp-admin: add a Video, tick the placement, set its order. A missing or unknown placement shows a red notice to editors and nothing to visitors. The CSS and JS load only on a page that uses the shortcode.
- **Every Video has a Shape.** A new Shape field offers Detect, Short or Long-form. Detect asks YouTube on save (`youtube.com/shorts/<id>` answers 200 for a Short, a redirect for anything else) because length cannot decide it. The list table shows each video's shape, a failed check shows in red, and the headless API now returns `shape`.

## [2.73.0] - 2026-12-04

### Added
- **An event's price comes off when the show ends.** An event body can wrap its price and pay button in `<!-- rd:pricing -->` ... `<!-- /rd:pricing -->`. Once `end_date` has passed, that block is removed from the contentcucumber.com event page (a `the_content` filter on `rd_event`) and from the public events API that talk-commerce.com renders, so one rule covers both sites with no edit and no deploy on the day. The stored body keeps the block, so wp-admin and the authenticated `/event` read still show what was offered. The Running Event 2026 kept its $300 Deep Dive and booking button after it ended, which is why this exists.

## [2.72.0] - 2026-11-25

### Added
- **`POST /podcast-meta` sets an episode's player.** A new `transistor_share_id` field (the id from `share.transistor.fm/s/<id>`) writes the Transistor embed into the Podcaster plugin's `cmb_thst_audio_embed_code`, which the headless API sends as `audio_embed`, and the share url into `cmb_thst_audio_embed`. The route builds the iframe itself and takes only the id, so a caller cannot put arbitrary HTML on the page. About 170 old Talk Commerce posts still carried Simplecast players: the show left Simplecast, and Simplecast's player page answers 200 for an episode it deleted, so those pages looked fine and played nothing. `dry_run` and the read-back work the same as for the other fields.

## [2.71.0] - 2026-11-21

### Added
- **Research import works in rounds.** A large inbox ran past the gateway timeout. The import now works for about 20 seconds, leaves the rest in the inbox and says how many remain; running it again continues.
- **Research type "Newsletter" and an "Original article URL" field.** A newsletter issue is a summary page that links to where the full text ran. Newsletter items stay out of the unfiltered library and show when the visitor filters to the type; the theme lists the latest ones in a compact row. The Report schema carries `isBasedOn` when the field is set.

## [2.70.1] - 2026-11-21

### Fixed
- **Research filter views were in the Yoast sitemap.** `research_type` and `research_topic` term URLs are noindex filter views. They are now excluded from Yoast's sitemap index, and the research post type is excluded while routing is Staged.
- **Routing could go Live with no published items.** That handed `/research/` to an empty archive and returned 404 on every item URL. The switch now refuses and says why.

## [2.70.0] - 2026-11-20

### Added
- **Research library (`cc_research`), Content Cucumber only.** One post per study, trends report, platform comparison, buyer's guide, benchmark or audit/checklist, with `research_type` and `research_topic` taxonomies. There are no term archives: filters are `?research_type=` and `?research_topic=` on the one archive, and filtered views are noindex,follow. A field registry drives the meta boxes, the save handler, the importer and REST: edition and snapshot date (study numbers are a dated snapshot, never fetched live), a frozen study summary, methodology, a 3-sentence summary, key findings (`value | label | note`), access mode (open PDF, inline HubSpot form, or gate page), PDF, partner, authors, related case studies and links, band color, listed, pinned and priority. Pre-ship checks show on the edit screen: a finding that is not a percentage, a study without a snapshot date, or an access mode with nothing to serve it.
- **Routing switch** (Research > Settings). Staged, the default, serves items at `/research-library/<slug>/` with noindex, out of the sitemap and with no archive, so the existing `/research/` page keeps serving. Live moves the archive to `/research/` and items to `/research/<slug>/`. Rewrite rules flush on the next request after a switch and once on first load.
- **Schema.** Each item prints a `Report` node (genre, keywords, `temporalCoverage`, sponsor, the PDF as a MediaObject, and `isBasedOn` Dataset only when a public data file is set). With Yoast it joins the graph as `#requestdesk-research`. The archive prints `CollectionPage` with an `ItemList`.
- **Import.** A JSON inbox at `uploads/requestdesk/research/` (one object per file, upsert by slug, `assets/` for covers, PDFs and logos, sideloads deduped) and `POST /wp-json/requestdesk/v1/research` (main API key, `dry_run`) with the same JSON. `GET /wp-json/requestdesk/v1/research` lists every item with its routing, status and open pre-ship problems. A `faq` array goes through the AEO manual Q&A write path.

### Changed
- **`RequestDesk_AEO_Core::set_qa_pairs()`.** The body of the Q&A REST endpoint is now a public method, so module importers write manual Q&A through the same path. The endpoint's behavior and response are unchanged.

## [2.69.1] - 2026-11-20

### Fixed
- **Offers hub showed an empty category pill.** `GET headless/offers` listed every `offer_category` term, including ones used only by draft or unlisted offers, so "Shopify themes" (held by ConvertDesign at stage reviewing) showed as a pill with no offers behind it. The list is now built from the live, listed offers, sorted by name, and stays the full list when a `?category=` filter is applied.

## [2.69.0] - 2026-11-20

### Added
- **Glossary terms (`cc_glossary`), Content Cucumber only.** One public post per term at `/aeo-glossary/<term>/`, under the glossary hub page, which keeps the slug `aeo-glossary`. There is no archive, so the hub is the only listing. The definition is the post body and the excerpt is the one-line definition the hub shows. A `cc_glossary_topic` taxonomy holds the four topics. A fields table drives the "Glossary Term Details" meta box, the save handler and the API: also called, why it matters, example, what to check, what this does not tell you, sources (`Title | URL | type`, one per line), evidence type, sources checked on, and related term slugs. Loaded through `$cc_only_files`, so client installs never get the URL. The rewrite rules flush once, on the first load of this version.
- **`POST /wp-json/requestdesk/v1/glossary`** (API key) creates or updates one term by slug, the same pattern as `/events`. Only the fields sent are written, `dry_run` reports the changes, unknown fields are refused, a new term starts as draft, and the saved fields are read back and any mismatch is reported. It answers 501 where the glossary module is not loaded.
- **`requestdesk_content_post_types` filter.** The shared content-type list now runs through a filter. The glossary adds itself, so AEO analysis, the AEO meta boxes, Q&A, FAQPage schema and the author and image-alt routes work on glossary terms.

## [2.68.1] - 2026-11-19

### Fixed
- **Offers on headless sites.** The three routes the site itself calls (`headless/offers`, `headless/offers/<slug>`, `headless/offers/submit`) now accept the headless key as well as the main key, the same rule as the other headless routes. Talk Commerce's Astro site holds the headless key, so with 2.68.0 every offer page answered "Invalid API key" and the site showed its 404 page. The admin list and the upsert stay on the main key.

## [2.68.0] - 2026-11-19

### Added
- **Vendor offer form route.** `POST /wp-json/requestdesk/v1/headless/offers/submit` (API key) takes a vendor's own description of an offer from the site's form and creates it at stage inbox as a draft. It accepts only the listing fields, the contact and an optional referral URL, code, limit and end date. It can never set the stage, the placement or an agreed share: what the vendor proposes to share goes into the internal notes, labeled, so the admin list still shows "none agreed". Required fields and lengths are checked and every error names its field. Five submissions per visitor address per hour, and the same vendor and contact twice in a day creates nothing new. Each new offer emails the site's admin address (filter `requestdesk_offer_submit_notify`) with the vendor as Reply-To.

## [2.67.0] - 2026-11-19

### Added
- **Offers.** A new admin-only post type, `rd_offer`, for vendor deals offered to a site's audience (a listener discount, free months, a reserved seat). Each offer has two curation settings. **Stage** is inbox, reviewing, approved or expired, and only approved is live: the stage sets Published or Draft on every save, so the Publish button alone cannot take an offer live, and an approved offer with no referral URL stays a draft. **Placement** is featured (top of the page), standard (in the grid) or unlisted (reachable only by its own page and link). The business fields (revenue share %, share terms, vendor contact, the Gmail thread the pitch came from, HubSpot company id, notes) never leave wp-admin and the key-protected admin route. Offers are grouped by an `offer_category` taxonomy. The admin list shows stage, placement, clicks, end date and share, filters by stage, and says in red why an approved offer is not live.
- **Tracked offer links.** `/go/<slug>` for a live offer counts the click (lifetime and per day, skipping crawlers, link previews and HEAD requests) and answers a 302 with no-store to the referral URL, adding `utm_source=<site>`, `utm_medium=offer`, `utm_campaign=offers` and `utm_content=<slug>` unless the referral URL already carries them. Any other `/go` request falls through untouched to QR Redirect or WordPress. The public routes never return the referral URL, so the counted link is the only way to it.
- **Offer routes.** `GET /headless/offers` (live, listed offers, featured first, plus the category list; `?category=` filters) and `GET /headless/offers/<slug>` (one live offer, unlisted included) for the headless front end. `GET /offers` and `POST /offers` (create, or update by slug) for RequestDesk and the inbox sweep, with every stage and field. Unknown fields are refused. All need the RequestDesk API key.
- **Expiry.** An offer leaves the site the day after its end date, checked on every read. A daily cron also moves those offers to stage expired.

## [2.66.0] - 2026-11-12

### Added
- **Website Chat tab.** Settings -> RequestDesk -> Website Chat turns an agent's RequestDesk website chat on or off for this site. It holds three fields: the switch, the chat slug, and the RequestDesk URL (no default; the address of the RequestDesk app the agent lives in). When on, every front-end page gets one footer tag, `<script src=".../api/public/site-chat/widget.js" data-chat="<slug>" async>`. Never printed on admin, feed or REST requests. Off by default on every install. A switch that is on with no slug, no RequestDesk URL, or one that is not https, prints nothing and shows an error on the tab. Stored in its own option, `requestdesk_site_chat_settings`. The tab links to the chat's preview page on RequestDesk. What the chat answers from and which websites it answers on are set on the agent in RequestDesk.
- **The tab says whether RequestDesk will show the chat on this site.** When switched on, the tab makes the widget's own first request server-side, with this site's address, and shows the result: served, or the reason not (this address is missing from the agent's allowed websites, no chat with that slug, RequestDesk unreachable). Before this, a site missing from the allowed list had the tag on every page and no chat, with nothing saying why.

## [2.65.5] - 2026-11-06

### Fixed
- **The comment IP repair writes the IP it means to write.** The 2.65.4 readout showed the repair ran on a production site and reported 7 IPs restored, yet every one read back as the IP of the admin whose page load ran it. Something on that host rewrites the IP in `pre_comment_user_ip`, which runs before `wp_update_comment_data`, so the repair now sets its intended IP inside that last filter. The repair records itself in `requestdesk_comment_ip_restore_v3` and runs once more; `GET /comments` reports `v1`, `v2` and `v3`.

## [2.65.4] - 2026-11-06

### Added
- **Comment IP repair is readable through the API.** `GET /comments` now returns `ip_restore` with the stored result of both repair runs (`v1`, `v2`; null = not run), and each comment carries `akismet_submitted_ip`, the IP Akismet recorded at submission (null = no record). The 2.65.2 and 2.65.3 repairs left no readable trace on a production site, so a failed run could not be told apart from a run that found nothing.

## [2.65.3] - 2026-11-06

### Fixed
- **Bare URLs in comment text are stripped.** The regex pass removed only `<a>` tags and left plain `https://...` and `www....` URLs to the optional Claude pass. WordPress renders a plain URL as a live link (`make_clickable`), so a comment kept its link whenever the Claude pass was unavailable. Found live on a production site. Bare URLs on a host outside the allowlist are now removed by the regex pass, with empty parentheses and stray spaces before punctuation tidied.
- **Every comment update keeps the stored commenter IP.** A `wp_update_comment_data` filter (priority 999, after `wp_filter_comment()`) puts the stored IP back on every `wp_update_comment()` unless the write means to change it (the IP repair, or a REST request that sends `author_ip`). Found live on a production site: an edit through the connector's own `/comments/{id}` route stamped the calling server's IP, which the local copy of the same site did not reproduce.
- **IP repair runs again.** The one-time repair now records itself in `requestdesk_comment_ip_restore_v2`, so sites that ran the 2.65.2 version run it once more with the IP guard in place.

## [2.65.2] - 2026-11-05

### Fixed
- **Comment link stripper now runs on comments approved at insert.** The stripper listened only to `transition_comment_status`, which WordPress does not fire when a comment is approved the moment it is inserted. A returning commenter auto-approved under "Comment author must have a previously approved comment" (or a comment Akismet passes) therefore kept its Website link. Found live on a production site: a second comment from a commenter whose first comment had been stripped. The stripper now also hooks `wp_insert_comment` and runs the same pass when the new comment's status is already approved.
- **Moderating a comment through the REST API no longer replaces the commenter's IP with the moderator's.** Core's REST comments controller fills `comment_author_IP` from the request's `REMOTE_ADDR` on every update, so approving from the WordPress mobile app or any REST client stamped the moderator's own IP onto the comment. Found live on a production site, where Akismet's `akismet_as_submitted` meta still held the real submitting IPs. A `rest_preprocess_comment` filter now drops that key on updates unless `author_ip` is sent explicitly.
- **One-time repair of comment IPs already overwritten.** On the first admin page load by a moderator after updating, each comment's IP is restored from Akismet's `akismet_as_submitted` meta when that meta holds a different, valid IP. The run is recorded in the `requestdesk_comment_ip_restore` option (time, comments checked, each change). Comments older than that Akismet meta keep their current IP; no record of the original exists.

## [2.65.1] - 2026-11-03

### Fixed
- **Headless site item and author routes accept underscores in slugs.** `/headless/sites/{site}/{type}/{slug}` and `/authors/{slug}` matched only letters, digits and hyphens, while WordPress keeps underscores in a slug, so an item saved with one (`eo-_-heidi-olson`, imported from Transistor) answered `rest_no_route` and stopped the eovoices.com build.

## [2.65.0] - 2026-11-03

### Added
- **Headless Sites (RequestDesk > Headless Sites).** One WordPress can serve extra headless frontends next to the site its theme renders. Each site is data, not code: a key, name, frontend URL, logo, default OG image, favicon, rebuild webhook and optional site API key, plus a content model of types (post-like or page-like, with a canonical path such as `/episode/{slug}`), taxonomies (role `category` or `tag`), custom fields (text, textarea, url, number, date, embed; optionally stored under an existing meta key), an optional author type and menu locations. The model is edited as JSON on the screen or written through `POST /requestdesk/v1/headless/sites` with the main key. Types are headless only (`public => false`, no rewrite), so the theme, the core sitemap, RSS and Yoast sitemaps never show them, and Polylang leaves them untranslated. A type that holds content cannot be removed or renamed.
- **Routes per site** under `/requestdesk/v1/headless/sites/{site}/`: `{type}` (paged; filters `term`, `exclude_term`, `taxonomy`, `author`, `field` + `value`, `parent`, `search`), `{type}/{slug}`, `terms/{taxonomy}`, `authors`, `authors/{slug}`, `site`, `menus`. Discovery at `GET /headless/sites` (no secrets), `GET`/`DELETE /headless/sites/{site}/config` and `POST /headless/sites/{site}/rebuild` with the main key. A site key reads only its own site. Items carry `url` (the frontend URL), `terms`, `fields`, and `categories`/`tags` from the role taxonomies.
- **Rebuild webhook.** Publishing, editing or unpublishing on a site's type queues one rebuild 30 seconds out, so a bulk edit fires once. A missing webhook or a failed call stays on screen as an admin notice until a later rebuild succeeds.
- **Site switcher** on the list screens: a second line under All | Published linking every site's types with counts.
- **`/publish` accepts `post_type`, `fields` and `authors`.** `post_type` defaults to `post`; any other value must be a headless-site type or the call fails with 400. Categories and tags go to that site's role taxonomies.

### Changed
- `/headless/site` no longer lists menu locations owned by a headless site. `/headless/posts`, `/pages` and `/site` are otherwise unchanged.
- SEO, AEO, freshness, citation and schema features read their post types from `requestdesk_content_post_types()` (post, page and every headless-site type) instead of a fixed post/page list.

## [2.64.0] - 2026-10-14

### Added
- **Front page A/B test (Settings -> A/B Test).** One test at a time. Variant A is the front page as the theme renders it; Variant B replaces the inner HTML of up to three elements found by CSS selector (for contentcucumber.com: `.cc-hero-bold__headline`, `.cc-hero-bold__lede`, `.cc-hero-bold__cta--primary`). The visitor's variant is picked in the browser and kept in a 90-day cookie, so it works behind Flywheel's full-page cache. An inline head script hides B's elements until they are swapped, so A never flashes. The goal is a click on a selector, a HubSpot form submission, or both. Views (once per browser session) and goals (once per visitor) are counted through `POST /requestdesk/v1/ab-test/event` and shown on the tab, and pushed to the GTM dataLayer as `rd_ab_view` / `rd_ab_goal`. `?rd_ab=a` or `?rd_ab=b` previews a variant without counting. A test that is switched on but missing its name, changes, or goal does not run, and the tab says why. Renaming the test starts a new split and new counts. The counter is open to anonymous visitors, so its numbers are a guide, not an audit.

## [2.63.1] - 2026-10-12

### Fixed
- **`post_id` can be a JSON number on `/publish` and `/update-featured-image`.** Both routes declared `post_id` as a string only, so `{"post_id": 23357}` failed argument validation with a 400 (`post_id is not of type string`) before the handler ran, while `{"post_id": "23357"}` worked. On contentcucumber.com the host replaces that 400 with its own HTML "Bad Request" page, so the failure looked like a request-size or `image_base64` problem when the image was fine. Both routes now accept a number or a numeric string, matching the routes that already declared `post_id` as an integer.

## [2.63.0] - 2026-10-08

### Added
- **Podcast episode fields on the headless posts API.** `GET /requestdesk/v1/headless/posts` and `/posts/{slug}` now return `audio_embed` (the Podcaster plugin's `cmb_thst_audio_embed_code`) and `audio_url` (`cmb_thst_audio_embed`), plus `guest` (`name`, `company`, `title`, `linkedin`), `duration_seconds` and `requestdesk_episode_id` from the `_requestdesk_*` post meta. Each field appears only when it has a value, so an ordinary post returns exactly what it returned before.
- **`POST /requestdesk/v1/podcast-meta`** writes those meta keys for a list of posts: `{episodes: [{post_id, guest: {name, company, title, linkedin}, duration_seconds, rd_episode_id}], dry_run}`. Main key only, like every other write route here (the headless key stays read-only). A field left out of an episode is not touched and an empty string clears it. `rd_episode_id` must be 24 lowercase hex characters, and `guest.linkedin` must be a public profile url under the `in/` path; anything else fails that episode and writes nothing for it. Dry run changes nothing and returns the before values; each value is read back after writing.

### Merge note
- This release joins two lines of work that had split from 2.57.0: the Content Cucumber tree (2.58.0 to 2.62.1, listed below) and the podcast fields above, which shipped to Talk Commerce live as 2.58.0, 2.58.1 and 2.58.2 before the merge. Both are in 2.63.0, merged file by file against the 2.57.0 base.

## [2.62.1] - 2026-10-07

### Fixed
- **The SEO / AEO / AIO service now has a URL in the home-page OfferCatalog.** It was the one Offer of five with no `url`, so an agent reading the catalog had nowhere to go for it. It now points at `/seo-ai-search/`. Surfaced by the Webscale AI readiness scan of 2026-10-07.

## [2.62.0] - 2026-10-05

### Fixed
- **The event dry run now lists a body change.** `POST /requestdesk/v1/events` with `dry_run` compared only fields, so an edit that touched only the page content came back as `changes: []`. It now adds `_content` with the old and new size in bytes and the byte position of the first difference, comparing the body the way it will be saved.
- **Generate New Key on the Headless API page asks first.** That button saved a new key the moment it was clicked, with no confirmation, and every website or app holding the old key broke without notice. It now confirms, names what stops working, and notes that the RequestDesk API key is separate. The Headless page text also says that each reader stores its own copy of the key.

## [2.61.0] - 2026-10-04

### Fixed
- **A new event now reaches the other sites within about a minute.** The open event routes (`/public/events`, `/public/events/{slug}`) now send `Cache-Control: public, max-age=60, s-maxage=60` and `Surrogate-Control: max-age=60`. With no lifetime, the CDN in front of the site served an old copy of the list long after nine events were added (four cached, thirteen on the site), so a frontend reading the list showed four events. The key-protected `/headless/` routes are unchanged.

## [2.60.0] - 2026-10-03

### Added
- **Events readable with no key.** `GET /requestdesk/v1/public/events` (list, with `when` and `per_page`) and `GET /requestdesk/v1/public/events/{slug}` (one event with its body) answer without an API key. They return exactly what `/headless/events` returns: published events with a start date and a city, the same information the public `/events/` pages show. A frontend that reads them stores no secret, so regenerating a key in WordPress cannot break it. The key-protected `/headless/events` routes are unchanged, and every write route still needs the RequestDesk API key.

## [2.59.0] - 2026-10-03

### Added
- **`POST /update-featured-image` accepts the image file itself.** Send `image_base64` and `filename` instead of a public URL, so an image that exists only on a local disk can reach the Media Library without a theme file, a commit or a sync. The file is checked first (png, jpeg, webp or gif, up to 8 MB), uploaded with the same `media_handle_sideload` path as the URL version, and set as the post's featured image. Also new: `alt` (stored on the Media Library image), `dry_run` (validate and report, upload nothing), and `image_url` in the response.
- Works on any post type, so an event's featured image can be set. An event's homepage image falls back to its featured image.

### Changed
- `featured_image_url` is no longer required by the route; the handler asks for it or `image_base64` and refuses a request with neither (400).

## [2.58.0] - 2026-10-02

### Added
- **Event control for the RequestDesk MCP.** `GET /requestdesk/v1/event` lists every event in any status, with the fields and any problem that would hide it from the public API (`?slug=` returns one). `POST /requestdesk/v1/event-status` publishes, drafts or trashes an event by slug; trashing needs `confirm=true`. Both use the main RequestDesk API key.
- **`POST /requestdesk/v1/events` (the existing upsert) gains `dry_run`**, a refusal to publish an event with no `start_date` or `city` (422, instead of publishing an event the public API silently drops), and a read-back after saving that reports `mismatch`.

### Changed
- **Updating an event without sending `status` keeps its status.** The route used to default to `draft`, so an edit could unpublish a live event.
- The events seed and importer moved here from the Talk Commerce repo (`tools/events/`). Events live in Content Cucumber only.

## [2.57.0] - 2026-09-28

### Fixed
- **Every surviving comment link now opens in a new tab.** Found live: an approved comment's author link opened in the same window, so one click took a visitor off the site entirely with no way back except the browser's back button. `target="_blank" rel="noopener noreferrer"` is now forced onto the comment author link (via the `get_comment_author_link` filter -- applies to every comment on display, including ones approved before this feature existed) and onto any allowlisted content link `strip_links()` keeps. Existing `rel` values (WordPress's own `ugc external nofollow`) are preserved, not clobbered; an already-present `target`/`rel` is never duplicated.

## [2.56.0] - 2026-09-28

### Added
- **Comment moderation REST endpoints**, so a RequestDesk agent (and eventually the MCP tools built on top of it) can list, read, update, and approve comments without wp-admin. `GET /requestdesk/v1/comments` (filter by `status`/`post_id`/`search`, paginated), `GET /requestdesk/v1/comments/{id}`, `POST /requestdesk/v1/comments/{id}` (update `content`/`author`/`author_url` -- only the fields actually passed), `POST /requestdesk/v1/comments/{id}/approve`. Same API-key auth as every other endpoint in this file. Approving goes through `wp_set_comment_status()`, which fires `transition_comment_status` exactly like a wp-admin click -- `RequestDesk_Comment_Link_Stripper` runs automatically if the site has it enabled, no special-casing needed. Every response reads the comment back after the write rather than trusting the request parameters, same discipline as `/post-author` and `/image-alt`.

## [2.55.0] - 2026-09-28

### Changed
- **Comment link-stripper now allowlists instead of blanket-stripping only spam.** Found live: a comment from "Hava Durumu Uşak" -- an ordinary-looking name that doesn't match the domain-shaped-name check at all -- had its Website field pointing at an unrelated `.com.tr` domain with no `target="_blank"`, so one click took a visitor off the site entirely. The old logic only ever touched `comment_author_url` when the paired author NAME was flagged as spam-shaped, so a spam link with a normal-looking name sailed through untouched.
- Every link surface -- the `<a href>` regex pass, the Claude second pass, and the Website field -- is now checked against an allowlist (`DEFAULT_ALLOWED_LINK_DOMAINS`: contentcucumber.com, talk-commerce.com, requestdesk.ai, plus subdomains, suffix-matched so `contentcucumber.com.evil.example` doesn't sneak through) instead of stripped unconditionally or left alone unconditionally. The Website field is checked independent of whether the author's name looked spammy. Policy is deliberately "our own properties survive, nothing else does," not "spam gets removed, real links survive" -- a link's legitimacy doesn't change what it costs the site to host it. Filterable via `requestdesk_link_strip_allowlist`.
- Fixed an early-return bug this surfaced: the guard that skips a no-op `wp_update_comment()` call didn't account for a URL-only change, so a comment needing only its Website field fixed (content fine, name fine) would have silently done nothing.

Verified with 38 test cases across 5 suites, including a live repro of the exact bug shape (ordinary name + non-allowlisted URL + clean content) and an anti-bypass case for the domain-suffix matching.

## [2.54.0] - 2026-09-28

### Added
- **The "Reader" placeholder now links to RequestDesk's own explainer post instead of going dead.** When a domain-shaped author name is replaced, `comment_author_url` is repointed to `https://requestdesk.ai/blog/requestdesks-wordpress-module-strips-spam-links-from-comments#comment-link-stripper` rather than cleared to empty -- a moderator or reader curious why a name reads "Reader" can click through and find out. Filterable via `requestdesk_author_placeholder_link` (return an empty string to go back to just clearing it, or point it anywhere else). A genuine commenter's real website link is still never touched.

## [2.53.1] - 2026-09-28

### Fixed
- **A stripped author name stayed hyperlinked to the spam site.** Replacing a domain-shaped author name ("spam-domain.example") with the "Reader" placeholder only changed the display text -- `comment_author_url` (the Website field) was never touched, so clicking the placeholder name still redirected to the original spam destination. Found live: clicking "Reader" on an approved comment redirected to the spammer's site. `comment_author_url` is now cleared in the same update whenever the author name is replaced, on the reasoning that a spammer who sets their name to a domain also sets their Website field to that same domain (confirmed on the comment that surfaced this). A genuine commenter's real website link is untouched -- only cleared when the name itself was flagged as domain-shaped. Original URL saved to comment meta `_requestdesk_author_url_original` before clearing.

## [2.53.0] - 2026-09-28

### Added
- **Comment link-stripper also catches a domain used as the author name.** Spammers commonly type their own domain into a comment's Name field ("spam-domain.example") so it reads like a link-shaped mention next to every comment they get approved, with or without an actual link in the body. Same toggle, same `transition_comment_status` hook: if `comment_author` contains a label + dot + a recognized TLD (a bounded list, filterable via `requestdesk_domain_like_tlds`) with no whitespace around the dot, it's replaced with a neutral placeholder ("Reader", filterable via `requestdesk_stripped_author_placeholder`). Requiring a recognized TLD (rather than "any word after a dot") is deliberate -- it's what keeps this from flagging an ordinary name typed without a space after a period, like "Mr.Anderson". Original name saved to comment meta `_requestdesk_author_name_original` before replacing.

## [2.52.0] - 2026-09-28

### Added
- **Claude AI catches the links the comment-strip regex can't.** `RequestDesk_Comment_Link_Stripper` now runs a second pass after its regex: if a Claude API key is configured (RequestDesk > Settings), the regex-stripped comment is handed to `RequestDesk_Claude_Integration::strip_remaining_links()`, which removes bare URLs and spelled-out/obfuscated domains ("example dot com") that were never wrapped in an `<a>` tag and so were never in the regex's reach. It's a light edit only -- link-shaped text removed, every other word left exactly as written -- and never blocks moderation: no key configured, a failed/timed-out request, or a response that comes back longer than what went in (a light edit should only shrink) all fall back to the regex-only result, logged but not surfaced to the moderator. Comment meta `_requestdesk_links_stripped_method` records which pass(es) actually changed the content (`regex` or `regex+claude`).

## [2.51.0] - 2026-09-28

### Added
- **Strip links from comments on approval.** New off-by-default toggle at RequestDesk > Settings > Plugin Settings > "Strip links from comments when approved". Hooks `transition_comment_status`, so it catches every path a comment reaches "approved" through -- a manual click in wp-admin, a bulk action, the REST API, or a plugin like Akismet auto-approving a returning commenter -- not just the individual Approve button. Any `<a>...</a>` phrase (tag and its anchor text both) is removed from the comment content; bare, un-linked URLs are left alone. The original content is kept in comment meta (`_requestdesk_links_stripped_original`) so a moderator can see what was removed. Pingbacks and trackbacks are exempt, since their content is itself the link back to the source post. See `includes/class-requestdesk-comment-link-stripper.php`.

## [2.50.1] - 2026-09-25

### Fixed
- **`/pull-posts` and `/pull-pages` page in a stable order.** Both ordered by `modified DESC` alone and walked the result with an offset. Many posts share one `post_modified` value, and MySQL returns tied rows in no fixed order, so each page query could shuffle the ties across a page boundary: one post falls off the end of a page and never appears, another appears on two pages. On Talk Commerce a 758-post pull returned 758 rows but only 753 distinct posts, and which five were missing changed from run to run. The RequestDesk `wordpress_rag_sync` job alerted for an hour on a post it could never fetch, then passed when the shuffle happened to include it. The order is now `modified DESC, ID DESC`, so every offset walk sees every post exactly once.

### Added
- **`/pull-posts` takes `ids` and `ids_only`.** `ids_only=true` returns just `id`, `published_date` and `modified_date` per post, cheap enough to list a whole site in a handful of calls. `ids=1007,154` returns exactly those posts (up to 100), ignoring `offset` and `modified_since`. Together they let the RequestDesk sync diff the site against its collection and re-fetch only what is missing, instead of alerting and waiting for the next full pass to happen to include the post.

## [2.50.0] - 2026-09-24

### Added
- **`POST /requestdesk/v1/post-author`** sets only the author of one post/page (`post_id`) or many (`post_ids`). `author` accepts a user ID, login, email, slug, or an exact display name; the user must be able to edit posts. It writes `post_author` directly, so title, content, status, categories and `post_modified` are untouched and no save hooks run (unlike `/publish`, which rewrites the whole post). Each post is read back and reported as `author_before` / `author_after` / `ok`; `dry_run` reports without writing. Built to reassign 37 Content Cucumber posts whose author was a deleted user, which left an empty author link that failed accessibility `link-name` checks.
- **`POST /requestdesk/v1/image-alt`** sets alt text on images inside one post/page: `{post_id, images: [{src, alt}], dry_run}`. It edits the matching `<img>` tags with `WP_HTML_Tag_Processor`, updates `htmlAttributes.alt` on GenerateBlocks media blocks so the editor does not flag them invalid, and fills an empty media-library alt when the attachment really is that image. The rest of the content is untouched; a revision is saved first. Site images (`/wp-content/...`) match on path, so a production URL also matches a staging copy with a search-replaced host. Unmatched sources come back in `not_found`. `alt: ""` marks an image decorative.

## [2.49.0] - 2026-09-21

### Fixed
- **RequestDesk SEO meta is stored on publish, and wins over Yoast on the headless API.** `RequestDesk_Yoast_Meta` has made the `_requestdesk_*` values beat Yoast in Yoast's own printed tags since 2.47.0, but two pieces were missing, so on a headless site nothing RequestDesk sent ever reached a reader. First, `/publish` never registered `meta_title`, `meta_description` or `focus_keyphrase` as route args -- the REST controller strips unregistered args, so a caller sending them got `"success": true` and no stored value, with nothing in the response to say otherwise. They are now registered (aliases `seo_title` / `seo_description`), written to `_requestdesk_seo_title`, `_requestdesk_seo_description` and `_requestdesk_focus_keyphrase`, read back, and reported as `seo_meta_set` in the publish response. A field left out of an update leaves the stored value alone, the same asymmetry `content` and `tags` already have. Second, `get_seo_data()` in the headless API checked Yoast, then RankMath, then AIOSEO, and never looked at the `_requestdesk_*` namespace at all, so even a stored value lost to Yoast or to the title-plus-site-name fallback. It now reads RequestDesk first for title, description, keyphrase, canonical, and the OG and Twitter fields, applying the same one-way robots rule as the Yoast filter path -- RequestDesk can add a noindex and never lifts one. Talk Commerce post 8803 went live on 2026-09-21 with a 94-character SEO title and its 300-character excerpt as the meta description because of this.

## [2.48.2] - 2026-09-21

### Fixed
- **Scheduling works: `status=future` no longer publishes immediately.** Sending `status=future` with a future `post_date` to `/publish` set the post live that instant and answered `success`, with `post_date` echoed back as the current time rather than the time asked for. `wp_update_post()` carries a guard -- "Drafts shouldn't be assigned a date unless explicitly done so by the user" -- that fires when the row being updated is a draft whose `post_date_gmt` is still `0000-00-00 00:00:00`, which is every draft this connector creates. With `edit_date` absent it replaced the supplied date with `current_time('mysql')` and blanked `post_date_gmt`; core then read a date inside the next minute and demoted `future` to `publish`. The publish handler now sends `edit_date` whenever an explicit date is supplied, so the date sticks and the post stays scheduled. Content Cucumber post 23206 went live about twelve hours early this way on 2026-09-20, and two Talk Commerce posts did the same on 2026-09-01. Reproduced and verified on LocalWP against 2.48.0.

## [2.48.1] - 2026-09-18

### Fixed
- **Podcast player embeds survive a Connector publish.** `publish_content` ran the body through `wp_kses_post()`, and because Connector requests have no logged-in user, WordPress ran kses again on save. Both passes stripped every `<iframe>`, so audio-only Talk Commerce episode posts went live with no Transistor player (#455 Jason Greenwood). Iframes whose src host is `share.transistor.fm`, YouTube or Vimeo are now allowed for the duration of the publish; any other iframe is removed before kses runs.

## [2.48.0] - 2026-09-17

Client-install hardening. Everything here came out of the technical deficiency audit in `docs/audits/2026-09-17-technical-deficiency-audit.md`, which read 2.47.3 against the question "what happens when this runs on a site that is not Content Cucumber".

### Security
- **Audit Capture is now a site-module module.** It registered `cc-audit/v1/request` with no key, no nonce and no rate limit on every install, and every call created a published post and sent mail to the site's admin. It also put an "Audit Requests" menu and a shortcode headed "Your Content Cucumber audit" on client sites. It now loads only where site modules are on.
- **AEO endpoints check the post, not the role.** `check_aeo_permissions()` asked for `edit_posts`, so a Contributor could write FAQ schema, including its links, onto anyone's published page. A route that names a post now requires `edit_post` on that post.
- **"Enable Headless API" works.** The switch was written by the settings page and read by nothing: unticking it saved, said so, and left all eight routes serving. `register_routes()` now returns early when it is off.
- **Deleting the plugin removes it.** New `uninstall.php` drops the three tables, deletes the nineteen options (four hold API keys) and clears the scheduled events. Deactivation now clears all four hooks, not one. Content (posts and the SEO values an editor typed) is deliberately left alone.

### Fixed for client sites
- **Content Cucumber's HubSpot portal and form no longer ship as defaults.** They were written into the site's options at activation and hardcoded in the hero shortcode, the hero settings page, the enhanced-homepage template and the lead-magnet importer, so a client using any of those sent their own leads into Content Cucumber's CRM. All five now default to empty, the hero renders no form until the ids are set, and the lead-magnet importer reads the portal from its CSV like the contact-page importer already did.
- **Content Cucumber's business numbers no longer ship as defaults.** "60,000 + Projects Delivered", "55 Million + Words Written" and "4.9/5" were seeded as the client's stats and re-injected whenever the setting was empty. The stats bar now starts empty and renders nothing until the site owner fills it in.
- **`rd_event` no longer claims `/events/` on every install.** Public registration and the archive now happen only on site-module installs; elsewhere the post type is admin-only, so activating the plugin adds no URL. The loader comment claiming it registered no public URL has been corrected.
- **A Yoast client site keeps its own identity.** With no mode chosen, non-site-module installs now default to "Yoast wins" instead of "RequestDesk wins", which had been replacing the site's configured Yoast Organization name and description with the WordPress site title and tagline. Content Cucumber still defaults to RequestDesk wins, and the setting still offers all three choices.

### Migration
- **Sites that already have Content Cucumber's values get them cleared once.** Changing the defaults only helps a fresh install, and every site that activated an earlier build carries the seeded HubSpot portal, form and stats in its database. On first load after the update, a non-site-module install clears those three values when they still match the seeded ones exactly, leaving anything the site owner typed untouched, and logs what it cleared.

### Performance
- **No database write on an anonymous pageview.** `get_aeo_data()` inserted a row when none existed and was called from `wp_head`, so viewing a post wrote to the database. Front-end paths now use a new read-only `get_aeo_data_readonly()`; the insert stays on the write paths. The plugin already documented this hazard in `class-requestdesk-frontend-qa.php` without fixing the emitter it described.

### Notes
- Known and deferred: the per-post SEO override values `RequestDesk_Yoast_Meta` reads are written only by four files the plugin has never loaded (`seo-core`, `seo-meta-boxes`, `yoast-importer`, `yoast-import-page`). Until those are loaded and tested, "RequestDesk wins" affects site identity and the FAQ, not per-post titles and descriptions. See finding B4 in the audit.
- The pre-release test pass and the weekly audit are written down in `docs/TESTING.md`; the harness lives in `tests/`.

## [2.47.3] - 2026-09-17

### Added
- **RequestDesk SEO off, for clients who keep Yoast.** AEO Settings, "When Yoast SEO Is Active" has a third choice. With it selected RequestDesk adds nothing to the page head on a Yoast site: no FAQ or case study node in Yoast's graph, no changed titles, descriptions, canonicals or social tags, no site identity, and no standalone schema blocks. Publishing, the REST API and stored FAQ data keep working, so switching back restores the output without re-entering anything.

### Fixed
- **PHP deprecation notices on every publish.** `/publish` passed optional fields that were left out (`featured_image`, `slug`, `excerpt`, dates) to WordPress sanitizers as null, which logs "Passing null ... is deprecated" on PHP 8.1+. Those fields are now read as strings.

### Notes
- Found and built during the pre-install test pass for Support for Stepdads (plain WordPress, Twenty Twenty-Five, Yoast SEO free 28.5, site modules off).

## [2.47.2] - 2026-09-17

### Fixed
- **Home page described Content Cucumber on every site.** Without Yoast, the front page printed a ProfessionalService block whose `knowsAbout` and service catalog are Content Cucumber's own (Growth Marketing, HubSpot Implementation, Loop Marketing, Live Event Content). It now prints only on site-module installs, the same gate the Yoast integration already used. Other sites print no ProfessionalService block.

### Notes
- Found in the plain-install test (Twenty Twenty-Five, site modules off) before the Support for Stepdads install. Present since the block was added; not new in 2.47.

## [2.47.1] - 2026-09-17

### Fixed
- **Settings page PHP warnings on a fresh install.** RequestDesk, Settings read `api_key`, `debug_mode` and `default_post_status` without checking they exist, so a site that had never saved the form logged eight "Undefined array key" warnings on every visit (and showed them on screen where `WP_DEBUG_DISPLAY` is on). Missing keys now read as empty, off and `draft`, the same defaults the plugin uses elsewhere.

### Notes
- Found while testing 2.47.0 on a plain WordPress install (Twenty Twenty-Five, Yoast SEO free 28.5, site modules off) before the Support for Stepdads install. The warnings predate 2.47.0; nothing else changed.

## [2.47.0] - 2026-09-16

### Changed
- **RequestDesk wins over Yoast SEO by default.** With Yoast active, each page still carries one set of meta tags and one schema graph (Yoast prints them), but RequestDesk's values replace Yoast's wherever RequestDesk has one:
  - Meta (`RequestDesk_Yoast_Meta`, new): SEO title, meta description, canonical and og:url, robots noindex/nofollow, og:title, og:description, og:image, twitter title/description/image, from the `_requestdesk_*` post meta. Yoast-style `%%variables%%` in stored values go through `wpseo_replace_vars`. A single post with no description in RequestDesk or Yoast falls back to the excerpt. RequestDesk only adds a robots restriction and never lifts a noindex set elsewhere.
  - Schema (`RequestDesk_Yoast_Schema`): the Organization and WebSite nodes take the WordPress site title and tagline, RequestDesk's social profiles are merged into sameAs, and the logo fills in when Yoast has none. On site-module installs the Organization also carries `ProfessionalService`, `knowsAbout` and the service `hasOfferCatalog` that used to print as a separate front-page block. The case study's `about` and `review` replace Yoast's on its Article.
- **Setting:** AEO Settings, "When Yoast SEO Is Active": RequestDesk wins (default) or Yoast wins. Yoast wins is the 2.46.0 behavior: RequestDesk only adds its FAQ and case study nodes to Yoast's graph and changes none of Yoast's values.

### Removed
- The 2.46.0 "Yoast SEO Compatibility" checkbox (`schema_standalone_with_yoast`), which printed RequestDesk's standalone schema blocks beside Yoast's graph. That setup is the duplicate-entity problem, so it is no longer offered.

### Why
The point of running the connector on a Yoast site is for RequestDesk to own the SEO and identity. 2.46.0 did the opposite and deferred to Yoast. On contentcucumber.com an outside AEO review then found two Organization and two WebSite nodes on one `@id` and FAQPage declared twice, which left answer engines choosing between competing descriptions of the business.

### Notes
- Verified on a local copy of contentcucumber.com with Yoast free 28.5: `schema-identity-check.py` over 46 sitemap pages, zero duplicate `@id`, zero doubled singleton types, one Organization description. RequestDesk title, description, canonical, og:url, og:image and noindex each rendered once and won over Yoast. Switching to Yoast wins through the settings form restored Yoast's values. With Yoast deactivated the output matched 2.45.0.
- Without Yoast nothing in this release runs.
- Yoast Premium was not tested; the filters used are shared by free and Premium.

## [2.46.0] - 2026-09-16

### Added
- **Yoast SEO compatibility for schema.** With Yoast SEO (free or Premium) active, the connector no longer prints its own `application/ld+json` blocks next to Yoast's graph. The FAQPage goes into Yoast's `@graph` through `wpseo_schema_graph_pieces` as its own node (`<permalink>#requestdesk-faq`, `isPartOf` Yoast's WebPage), so the page carries one connected graph. Case study Article (site-module installs) is added the same way (`#requestdesk-case-study`), or its `about` and `review` are merged into Yoast's Article when Yoast prints one for that post type. The home-page ProfessionalService block is not printed on a Yoast site, since Yoast's Organization node is the site entity.
- **Setting:** AEO Settings, Schema Markup Generation, "Yoast SEO Compatibility". Unchecked by default, which defers to Yoast. Checking it prints the old standalone blocks even with Yoast active.

### Why
Installing the connector on a Yoast site (Support for Stepdads, t2373) stacked a second, disconnected schema graph beside Yoast's on every post with FAQ data and on the home page.

### Notes
- Without Yoast nothing changes. On a local WordPress with no Yoast, 2.45.0 and 2.46.0 rendered byte-identical HTML for a post with FAQ data and for the home page.
- A post that already has a Yoast FAQ block keeps only Yoast's FAQ (Yoast turns the WebPage node into FAQPage), so the page never carries two FAQPages.
- Deferral applies only on a request where Yoast built its graph. If Yoast's JSON-LD is switched off (`wpseo_json_ld_output`), the connector prints its standalone blocks as before, so the FAQ is not lost.
- Meta tags: the connector prints no title, description, canonical, robots, Open Graph or Twitter tags of its own (`RequestDesk_SEO_Core` is not in the load list), so there is nothing to duplicate Yoast's. Checked on the rendered page with Yoast active, one of each.
- `RequestDesk_AEO_Core::__construct()` takes an optional `$register_hooks` (default true) so the graph builder can read FAQ data without adding a second `wp_head` callback mid-`wp_head`. `RequestDesk_Case_Study::build_schema()` is the shared schema builder.

## [2.45.0] - 2026-09-14

### Added
- **`rd_event` post type.** One conference or show: start and end dates, venue and address, who is recording, our role, organizer, speakers, the page lead and body, banner and background video, events-list copy for before and after, the form (booking while upcoming, always, or none), and an optional homepage takeover. Headless only, like `rd_video`: an admin screen with no front-end URL, archive or rewrite rules. The admin list shows dates and a derived status (upcoming, past, homepage, recap owed) and flags in red any event missing a start date or city.
- **`GET /requestdesk/v1/headless/events`** (`when` = all, upcoming or past; `per_page` up to 100) and **`GET /requestdesk/v1/headless/events/<slug>`** (includes the rendered body). Upcoming events come back soonest first, then past events most recent first.

### Why
Talk Commerce kept its events in a TypeScript array and one hand-built Astro page per event, and computed the homepage headline from that array at build time. The headline changed only on a deploy, so eTail Boston stayed on the homepage after the show ended. Reading events from WordPress per request means an event added in wp-admin appears with no deploy and leaves the homepage the day after it ends.

### Fixed
- **`rd_video` and `rd_video_placement` never registered (since 2.43.0).** `requestdesk_init()` constructs the module classes inside the `init` action, and the video class hooked its registration onto `init` from there. A callback added at the priority WordPress is already running is skipped, so the post type and taxonomy silently did not exist: no Videos admin screen on any site, while `/headless/videos` answered with an empty list. Both `RequestDesk_Video` and `RequestDesk_Event` now register directly when `init` has already started. Found on Content Cucumber local, where `post_type_exists('rd_video')` returned false with the class loaded.

### Notes
- Upcoming or past is never stored. It is derived from `end_date` on every read, in UTC, and the event counts as past from the day after its end date.
- An event with no start date or city is left out of the API, so a half-filled draft cannot reach a page with no dates.
- Registered in the shared list, not `$cc_only_files`, for the same reason as `rd_video`: no public URL of any kind.
- `RequestDesk_Event::save_values()` applies the editor's sanitizing rules, so an importer seeding events goes through the same path as the meta box.
- **For themes that render WordPress directly:** `RequestDesk_Event::next_homepage_event($today = null, $require_image = false)` returns the next upcoming takeover event, and `format_date_range()` formats dates the same way the Astro side does. contentcucumber.com's `event-feature` homepage section uses it (with `$require_image`) in place of the hand-written eTail Boston block that stayed up after the show.
- Homepage takeover gained a headline and an image field; the API's `hero` now carries `headline` (short name and dates when empty), `image` (falls back to the featured image) and `paragraphs` (the blurb split on blank lines). The admin list flags a takeover event with no image, since image blocks pass over it.
- The body comes back without `wptexturize`, so migrated copy keeps its straight quotes and hyphens.
- **Headless read routes accept the main RequestDesk key as well as the headless key.** The main key already authorizes every write route, so refusing it on reads protected nothing, and on a site with a separate headless key (Talk Commerce) tooling holding the main key could create events but not read them back.
- **`POST /requestdesk/v1/events`** creates or updates one event by slug, with the same API key as `/publish`. Body: `slug`, `title`, optional `content` (omit to keep the body), `status` (default draft), and `meta` keyed as in `RequestDesk_Event::fields()`; only the keys sent are written, and an unknown key is rejected with a 400 rather than ignored. The response returns the event as the headless API shows it (`null` if it still lacks a start date or city). Events live in the database, which some sites never push to production, so this is how an event reaches a live site without wp-admin. It shipped late: the post type went out with a read API only.
- **Events are public posts.** Each event is a page at `/events/<slug>/`, rendered by the theme's single template, with an `/events/` archive (`rewrite` uses `with_front => false` so a `/blog/%postname%/` structure does not prefix it). Rewrite rules flush once per plugin version on `wp_loaded`, after every plugin has registered its types. The API returns each event's `permalink`. This replaces the headless-only registration, which gave an event no page on a site that renders WordPress directly.

## [2.44.0] - 2026-08-30

### Added
- **SEO tab on the RequestDesk Settings screen** with a Default OG image field. The `requestdesk_seo_settings` option had no admin screen because `class-requestdesk-seo-core.php` is not in the load list; the cucumber-gp-child theme (1.2.42) now reads `default_og_image` from it for every social-preview fallback, so the field needed a home. Saves merge into the existing option.

## [2.43.0] - 2026-08-20

### Added
- **`rd_video` post type and the `rd_video_placement` taxonomy.** A video library: a title, a YouTube id, an optional caption line, and the placements it belongs to. Headless only. `public => false` with `show_ui => true`, so it has an admin screen and no front-end URL, no archive, and no rewrite rules at all.
- **`GET /requestdesk/v1/headless/videos`.** Takes `placement`, `per_page`, `orderby`, `order`. Default order is `menu_order ASC`, so the running order on a page is set by dragging rows in the admin rather than by editing code. Same API-key auth as the other headless routes.

### Why
Video ids were hardcoded in arrays inside individual Astro pages. Four pages on Talk Commerce held their own copy of the same iframe and the same ids, and they had already drifted apart: different heights, different `allow` lists, and only some marked `loading="lazy"`. Adding one video meant a code change and a ten minute container build.

Placement is a taxonomy rather than a field on the page so the relationship points the right way. A page asks for a term and gets whatever currently carries it, so putting a video on a second page is a checkbox instead of a deploy.

### Notes
- Registered in the shared list, not `$cc_only_files`. The case-study incident in 2.37.1 was a CPT registering a public archive on a site with no content for it; this one registers no public URL of any kind, so an install that never adds a video gets an empty admin screen and nothing more.
- Pasted URLs are normalized to the bare 11-character id on save (`watch?v=`, `youtu.be/`, `/embed/`, `/shorts/`, `/live/`). YouTube answers a malformed embed with a silently broken player rather than an error, so the id is cleaned on the way in rather than trusted.
- The API drops any video with an empty id, so a draft saved before the id was pasted cannot reach a page as an empty player.

## [2.35.0] - 2026-08-01

### Changed
- **The plugin is one tree again.** Between 2.25.0 and 2.35.0 this repo sat at 2.24.1 while Content Cucumber's LocalWP copy grew eleven versions of work, because CC deploys through LocalWP and never reads this repo. Nothing surfaced the split: the shared plugin kept working at Talk Commerce, and CC kept shipping. Everything CC's tree had — the AEO Q&A write path (`/aeo-qa`), the curated-pairs protection from 2.32.1 / 2.33.2, Content Audit, Promote, Admin Columns, QR Redirect, the case-study wizard updates — is now here. The seven case-study seed JSONs that existed only in this repo were kept.
- **CC-only modules are gated at require time.** `content-audit`, `promote`, `admin-columns`, and `qr-redirect` load only when `requestdesk_is_cc_site()` passes, so Talk Commerce doesn't sprout a `/go` redirect or a Promote button it has no use for. The gate is on the `require` rather than inside each class because the `$aeo_classes` loop in `requestdesk_init()` is already `class_exists()`-guarded, and QR Redirect self-instantiates on require. Enable elsewhere with `define('REQUESTDESK_CC_FEATURES', true)`.
- **`sync-all.sh` refuses to clobber a newer destination.** It is an `rsync --delete`; running it any time in the last six weeks would have silently destroyed all eleven versions above. It now compares `REQUESTDESK_VERSION` at both ends and stops if the destination is ahead. `FORCE_SYNC=1` overrides for a deliberate rollback.

### Added
- **`GET /requestdesk/v1/aeo-status`.** Q&A coverage across a post type in one call: per-post `qa_count`, `manual_qa_count`, `needs_faq`, which schema the post currently emits (`FAQPage` / `QAPage` / `none`), AEO score, and when it was last optimized — plus site-level `total_published`, `total_missing`, and `total_curated`. Takes `post_type`, `missing_only`, `per_page`, `page`. Same API-key auth as the rest of the AEO routes.

### Why
`/aeo-data/{id}` answers "what does post N have." Nothing answered "which posts still need work," so finding the gaps meant walking the archive one post at a time. First run on this site: **667 of 750 published posts carry no FAQ schema, and 14 have hand-curated Q&A.** That gap is the thing a backfill is aimed at, and `missing_only=true` is what lets it skip the 83 posts already covered.

`manual_qa_count` is reported separately on purpose. 2.32.1 and 2.33.2 were both about not letting the extractor trample curated pairs; a backfill driven off this endpoint needs to see which posts an editor already touched so it can leave them alone.

## [2.34.0] - 2026-07-30

### Added
- **QR Redirect (`/go`).** One permanent short URL sitting behind every printed QR code, so a code printed for eTail Boston can be repointed to ShopTalk (or anything else) later without a reprint. New class `RequestDesk_QR_Redirect` (`includes/class-requestdesk-qr-redirect.php`) plus a **Settings → QR Redirect** screen. `/go` answers the `default` row; `/go/<key>` answers a named row, which is how a second printed asset gets its own tracking without a second redirect. Default destination is `https://contentcucumber.com/conference-coverage/video/`, and an unmatched key always falls back to `default` — a scanned code must never 404, because a dead QR on a sticker someone kept is worse than no QR.
- **Per-event attribution from a static code.** The redirect appends `utm_source=qr` and `utm_medium=print`, plus `utm_campaign` from the row's Campaign field and `utm_content` for named keys. Changing the campaign value when the destination is repointed keeps each event's scans separated in GA4 even though the printed code never changed. Params already present on the destination URL are never overwritten.

### Safety
- **302, deliberately, and never 301.** A 301 is cached by the browser permanently, so anyone who scanned at one event would keep landing on that event's page forever after a repoint, with the stale mapping living on their device where it cannot be corrected. The redirect also sends `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` and `Pragma: no-cache` so no intermediary (Flywheel edge, CDN, corporate proxy) can cache it either, and `X-Robots-Tag: noindex, nofollow` so the redirect URL never gets indexed in place of its destination.
- **Resolves on `init` at priority 0**, matching on `REQUEST_URI`, rather than registering a rewrite rule. Rewrite rules require a flush that breaks quietly whenever permalinks are re-saved or the site is migrated — which for a URL printed on physical assets would be a silent, unrecoverable failure. Admin, cron, REST, AJAX and WP-CLI requests return early, and matching is on the first path segment only (so `/golf` still 404s).
- **Invalid destinations are rejected, not saved.** A URL that fails `wp_http_validate_url()` raises a settings error instead of being written, because saving a broken destination silently kills every printed code in circulation.

## [2.32.1] - 2026-07-17

### Fixed
- **Auto-optimize erased manually-authored Q&A on every publish/update (critical).** `optimize_post()` regenerates `ai_questions` by *extracting* Q&A from the post body, and for posts not written in Q&A form the extractor returns nothing — so on each `publish_post` / `save_post` (auto-optimize is on by default) it wrote an empty array over any Q&A added via the admin meta box or the `/aeo-qa` endpoint. This silently wiped the Q&A pushed to a post seconds after publishing it (and was the real reason a promoted post showed no FAQPage schema on the front end — not a display-setting difference). Fix: `optimize_post()` now preserves every pair tagged `source: manual`, keeping them and appending only non-duplicate extracted pairs, so hand-authored Q&A survive optimization. Manual Q&A must be re-added to any post where a publish already cleared them.

## [2.32.0] - 2026-07-17

### Added
- **Promote to Live (per-post).** A "Promote to Live" row action on the Posts list and a button in the post editor push a *single* post from this (Local) site to the live site — the granular opposite of a full Magic Sync, which overwrites the entire live database to ship one blog change. v1 **updates an existing live post in place**: it pushes title + content (with `.local`→`.com` URL rewrite) + excerpt + the AEO Q&A pairs by the same post ID, and preserves the live post's status, URL, date, author, taxonomy, and featured image. New class `RequestDesk_Promote` (`includes/class-requestdesk-promote.php`).
- **Promote settings.** New "Promote to Live" settings card: **Live Site URL** and **Live API Key** (the live site's RequestDesk API key — often identical if live was cloned from Local). Stored as `requestdesk_settings['promote_target_url']` / `['promote_api_key']`.

### Safety
- **Identity guard.** Promote refuses to run unless it confirms — via the connector's new API-key'd `GET /post-identity/{id}` endpoint — that a post exists at that ID with a **matching slug**, and it preserves that post's live status. Deliberately uses the `requestdesk/v1` namespace rather than public `wp/v2`, because production locks `wp/v2` down (a theme filter returns 401) while allowing this namespace. This makes it impossible to overwrite the wrong live post or silently create a duplicate. If the live post doesn't exist at that ID, it aborts (v1 does not create new live posts).
- **Deferred, by design:** creating brand-new posts on live, sideloading images newly uploaded on Local (existing images resolve via URL rewrite; the promote warns if a post references local upload URLs), and re-linking Polylang (Spanish) translations.

## [2.31.0] - 2026-07-17

### Added
- **Headless AEO Q&A write access.** New REST endpoint `POST /wp-json/requestdesk/v1/aeo-qa/{post_id}` writes hand-authored FAQ Q&A pairs to a post from RequestDesk / MCP / any API client — the programmatic equivalent of the "AEO Q&A Pairs" admin meta box, no wp-admin login required. Payload: `{ qa_pairs: [{question, answer, confidence?}], mode?: "replace"|"append" }`. Authenticated by the existing RequestDesk API key (`X-RequestDesk-API-Key` header or `api_key` param), the same key the connector sync API uses.

### Fixed
- **AEO endpoints were browser-only.** `check_aeo_permissions()` previously required `current_user_can('edit_posts')` — a cookie session — so `optimize-content` and `aeo-data` could never be driven headlessly (the code even carried a "you might want to tie this to the RequestDesk API key system" TODO). It now accepts **either** a logged-in editor **or** a valid RequestDesk API key.
- **Manual Q&A never emitted `<head>` schema.** The admin meta-box save handler wrote `ai_questions` (visual block) but never regenerated `faq_data`, so hand-entered Q&A rendered visually yet emitted no FAQPage JSON-LD. The new write endpoint regenerates `faq_data` on every write, keeping the visual block and the head schema in sync.

### Why
FAQ Q&A could only be added by a human typing into the wp-admin meta box — no API, no MCP, and the one automated endpoint was locked behind a browser login. This closes that gap so Q&A can be written at scale from tooling, with the schema kept correct automatically.

## [2.24.1] - 2026-06-24

### Fixed
- **Brand Assets menu 404 + parent-menu hijack.** The Brand Assets submenu registered at `admin_menu` priority 10, but because the module instantiates at file-load it fired *before* the main RequestDesk menu was built — so its parent (`requestdesk-aeo-analytics`) didn't exist yet. WordPress then made Brand Assets the first submenu (so clicking "RequestDesk" landed on it) and generated a malformed `/wp-admin/requestdesk-brand-assets` URL that 404'd. Registering at priority 11 guarantees the parent exists first; the parent now lands on the AEO Dashboard and Brand Assets resolves to the correct `admin.php?page=requestdesk-brand-assets`.

## [2.24.0] - 2026-06-24

### Added
- **Bundled demo ads.** Two demo creatives ship inside the plugin (`assets/img/demo-ads/`): an 1980s-mullet-teen banner (1200×300) and sidebar (300×600), each labeled with its pixel size. A **"Load demo ads"** button on the Brand Assets page sideloads them into the Media Library, flags them in rotation with the right placement, and links them to the homepage — idempotent (dedupes by a `_rd_demo_ad` marker). Instant, self-contained way to see the rotator working with no manual seeding.

### Why
The ad system was untestable without hand-seeding an asset. Shipping the demos in the module means the feature works out of the box: install, click "Load demo ads," turn on auto-insert / drop the widget, and the rotator is live. The two demo sizes double as the starting size registry (1200×300 banner, 300×600 sidebar).

## [2.23.0] - 2026-06-24

### Added
- **Ad click + impression tracking.** Every ad link routes through a cache-proof click endpoint (`/?rd_ad_click=ID`) that increments a click counter then 302-redirects to the offer — stamping **UTM params** (`utm_source=contentcucumber`, `utm_medium=<placement>_ad`, `utm_campaign=brand_assets`, `utm_content=<id>`) so GA attributes it too. Impressions fire via a `navigator.sendBeacon` to admin-ajax when ads render (survives caching).
- **Per-ad stats in the hub.** Each Brand Assets card shows lifetime **views · clicks · CTR**.
- **Sponsored toggle.** Per-asset "Sponsored" checkbox adds `rel="sponsored nofollow"` to that ad's link (FTC / paid-partner ads).

### Why
Phase 3 (final) of ads-on-blog-posts. Clicks can't be counted at render time because the page HTML is cached — the redirect endpoint is the cache-proof path, and it doubles as the UTM tagger so the same click shows in GA. Impressions via beacon give a real denominator for CTR. Counters live in post meta (lifetime totals); date-range reporting via an events table is the Phase 4 upgrade.

## [2.22.0] - 2026-06-24

### Added
- **Auto-insert banner ads into blog posts.** A `the_content` filter drops a random banner ad after the Nth paragraph of single posts (never pages, archives, feeds, or secondary queries). Configured on the Brand Assets page under **Blog Post Ads**: on/off + "after paragraph N" (posts shorter than N paragraphs are skipped). The inserted slot is the same cache-safe placeholder the rotator JS fills client-side.
- **Per-post opt-out.** A **RequestDesk Ads** meta box on the post editor with "Hide auto-inserted ads in this post" (`_rd_hide_ads`).
- In-content spacing class `.rd-ad-incontent`.

### Why
Phase 2 of ads-on-blog-posts. Hand-placing a shortcode in every post doesn't scale — flip auto-insert on once and every qualifying post gets a banner, with a per-post escape hatch. Sidebar ads stay manual via the widget (one placement, one widget area). Click + impression tracking is Phase 3.

## [2.21.0] - 2026-06-24

### Added
- **Ad placements (banner vs sidebar).** Each rotation asset now has an **Ad placement** select — Any / Banner only / Sidebar only — so a sidebar slot pulls sidebar-shaped creatives and a banner slot pulls banner-shaped ones instead of one flat pool. The rotation pool is bucketed by placement (`banner`, `sidebar`, `all`); an "Any" asset fills either slot.
- **Placement-aware widget + shortcode.** `[requestdesk_random_ad placement="banner|sidebar|all"]` and the widget's new **"Pull from"** dropdown (defaults to Sidebar) each draw from the matching bucket. The localized pools are bucketed so a page can show a banner slot and a sidebar slot drawing from different shapes, all still cache-safe.

### Why
Phase 1 of ads-on-blog-posts. "Banner" and "sidebar" are different shapes; a single rotation pool would squish a wide banner into a sidebar. Tagging each ad with where it belongs lets one engine feed both slots correctly. (Auto-insertion into post bodies and click/impression tracking land in Phases 2-3.)

## [2.20.0] - 2026-06-24

### Added
- **Random Ad rotator.** Turns the Brand Asset Hub into an ads database. Each asset card gets an **"Include in ad rotation"** toggle; opted-in assets form the ad pool. Three placements share one engine: a classic **WP_Widget** ("RequestDesk: Random Ad", droppable in any widget area or the block widget editor as a legacy widget), the **`[requestdesk_random_ad count="1"]` shortcode**, and the widget's own title/count form.
- **Cache-safe random pick.** The eligible-ad pool is localized to the page and the random selection happens in the browser (`assets/js/ad-rotator.js`), so the ad rotates on every page view even behind full-page caching. The first pool item renders server-side as a no-JS fallback. New `assets/css/ad-rotator.css`.

### Why
A static "grab the banner" library is half the ask — the other half is putting an ad on the site that changes on its own. Backing the rotator with the same Media-Library-flagged assets means the ads database and the brand-asset library are one thing; opting an asset into rotation is a checkbox, not a separate upload. Client-side selection is the standard for ad rotators on cached WordPress sites (server-side random gets frozen by the page cache).

## [2.19.0] - 2026-06-24

### Added
- **Brand Asset Hub.** New "Brand Assets" admin page (RequestDesk → Brand Assets) — a grab-and-go library for promo banners, logos, mascots, and brand images. A brand asset is just a Media Library attachment flagged for the hub, so its hosted URL (`wp-content/uploads/...`) is already stable and public; no new storage. Each asset card serves four one-click copies: **Download** (file URL), **Image URL** (for emails), **Embed code** (`<a href="LINK"><img src="URL" alt="ALT" width height></a>` — the affiliate/partner-banner pattern that links back to the offer), and **Shortcode**. Per-asset "Links to" URL + alt text are editable inline.
- **`[requestdesk_brand_asset id="123"]` shortcode** (with optional `link`, `class`, `width` overrides) renders the linked banner into any page or post.
- New module `RequestDesk_Asset_Hub` (`includes/class-requestdesk-asset-hub.php`) + `assets/css/asset-hub.css` + `assets/js/asset-hub.js`. AJAX mark/save/remove, all nonce-protected and `manage_options`-gated.

### Why
Promo banners and brand images were living in a scratch folder (`generated_imgs/`) with no stable home, so reusing them on partner sites, guest posts, emails, or internal CC pages meant hunting down the file and hand-writing the embed each time. The hub gives every asset one stable URL and a copy-paste embed, the same way affiliate programs hand partners a banner. CC-gated via `requestdesk_is_cc_site()` (flip the guard at the bottom of the module to share it with other connector sites).

## [2.16.5] - 2026-05-21

### Added
- **Case Study "Completion" admin column.** New column on Posts → Case Studies surfaces missing fields per row as small chips (photo, industry, platform, service, outcome, stat, excerpt, body, AEO). Rows with all required fields show a green "complete" badge. Drives the production push: at a glance Brent can see which case studies still need work without clicking into each post.
- Helper `RequestDesk_Case_Study::get_completion($post_id)` returns `['complete' => bool, 'missing' => [...]]` and is also reusable from templates / REST endpoints later.

### Why
Case studies need finishing work (photos, AEO summaries, etc.) and there was no surface that showed gaps without opening each post one at a time. Photo-per-card is the visual lift Brent wants on the archive — the column makes "what's missing across the catalog" a single glance instead of a clicking exercise.

## [2.16.4] - 2026-05-21

### Security / Scoping
- **CC-only modules gated by host.** `RequestDesk_Partner` (cc_partner CPT, "CC Partners" admin menu, partner importer) and `RequestDesk_Case_Study` (cc_case_study CPT, "Our Work" admin menu, case-study importer) previously instantiated unconditionally on every site that loaded the plugin. On non-CC sites (e.g. Talk Commerce) this exposed the import UI loaded with CC's partner/case-study data files (which ship inside the plugin), one click away from importing CC content into another site's DB.
- Added `requestdesk_is_cc_site()` helper in `requestdesk-connector.php`. Returns true on `contentcucumber.com`, `www.contentcucumber.com`, or `contentcucumber.local`. Override with `define('REQUESTDESK_CC_FEATURES', true|false)` in `wp-config.php` for staging or future-site cases.
- Bottom-of-file instantiations in `class-requestdesk-partner.php` and `class-requestdesk-case-study.php` now wrapped in the gate.

### Why
Reading the code confirmed every consumer of this plugin (TC and any other site running it) had the full CC partner roster sitting in `includes/data/import/partners/*.json` plus a working admin import page. Not actively leaking, but one mis-click away. Gating the instantiation kills the exposure without touching the data files — those still ship as code so a future CC reinstall can replay them.

## [2.16.0] - 2026-05-14

### Added
- **Audit Capture module** — new `class-requestdesk-audit-capture.php`:
  - Registers a `cc_audit_request` CPT for logging audit requests from newsletter button clicks. Admin UI under "Audit Requests" menu.
  - Settings submenu sets the notification email for new requests.
  - Public landing-page shortcode `[cc_audit_landing]`. Reads `?em=` and `?dom=` query params from the URL: when both are present, captures the click directly with no form; when only email is present, prefills it on a single-field URL form; with neither, shows a two-field fallback.
  - REST endpoint `POST /wp-json/cc-audit/v1/request` for programmatic submission with `{email, url, source}`.
  - Sends a plain-text notification email with a deep link to the CPT record on every new capture.
- Documentation in `docs/audit-capture.md` covering the WP setup steps, HubSpot smart-content button HTML for has-domain and no-domain audiences, REST contract, and fulfillment loop.

### Why
Newsletter subscribers know their email is already on file; making them refill a form to request an audit is needless friction. The button now carries identity into the URL, and subscribers with a known company domain submit with zero clicks past the email button itself. v1 is deliberately MVP — capture + notify, manual audit fulfillment via Claude Code. HMAC link signing, automated audit pipeline, and HubSpot timeline events are tracked as v2 work.

## [2.15.2] - 2026-05-11

### Performance
- **`comparison-table.css` no longer enqueues on every page.** The previous unconditional enqueue in `requestdesk-connector.php` loaded the stylesheet site-wide regardless of whether the page used the `[requestdesk_comparison_table]` shortcode. The shortcode class (`class-requestdesk-comparison-table.php` line 50) already enqueues the stylesheet on-demand when the shortcode renders. The blanket hook was dead weight, render-blocking on every page that did not need it. Removed.
- **`frontend-qa.css` is now conditionally enqueued.** Previously loaded on every singular page (`is_single() || is_page()`). Now checks the AEO `auto_display_qa_frontend` setting AND that the current post has `aeo_data['ai_questions']` registered before enqueueing. Front page is also skipped (matches the existing skip in `auto_append_qa_to_content`). Saves one render-blocking CSS request on every page that does not actually render Q&A content.

### Why
Caught by the contentcucumber.com 2026-05-09 SEO audit, mobile PSI Performance 47, 15 render-blocking stylesheets in `<head>`. These two plugin stylesheets were the easiest to scope back without removing functionality. Removing them from pages that do not need them does not affect rendering on pages that do.

## [2.15.1] - 2026-05-10

### Fixed
- **Duplicate FAQPage JSON-LD on every page where Frontend QA auto-display is enabled.** `RequestDesk_Frontend_QA::render_qa_pairs()` (class-requestdesk-frontend-qa.php) was emitting a JSON-LD `<script>` containing FAQPage AFTER the visible Q&A HTML in the document body. `RequestDesk_AEO_Core::output_schema_markup()` (class-requestdesk-aeo-core.php line 302, hooked to `wp_head`) was already emitting the same FAQPage in the document `<head>` from the same `aeo_data['faq_data']` post meta. Pages ended up with two byte-identical FAQPage scripts, which AI crawlers and Google treat as a structured-data inconsistency.
- **Fix:** removed the JSON-LD `<script>` block at the end of `render_qa_pairs()`. Visible Q&A HTML retains its Schema.org microdata (`itemtype="https://schema.org/Question"` / `Answer`), so AI crawlers and Google extract the same data from the rendered DOM. AEO Core's `wp_head` emission becomes the single source of FAQPage schema.

### Caught by
- contentcucumber.com 2026-05-09 SEO audit. `/contact/` had two byte-identical FAQPage scripts (one in head from AEO Core, one in body from Frontend QA). Affected every page with `auto_display_qa_frontend = true` AND `aeo_data['faq_data']` set.

## [2.14.0] - 2026-04-22

### Added
- **IndexNow submission** — new module `class-requestdesk-indexnow.php`:
  - Auto-generates a site-wide IndexNow key on first activation (UUID v4, stored in `wp_options`)
  - Serves the key verification file at `/{key}.txt` via `template_redirect`
  - Auto-submits URLs to `api.indexnow.org` on post publish and update (hooked on `transition_post_status`)
  - Admin settings page under RequestDesk → IndexNow (enable toggle, post-type selector, key file test, regenerate key)
  - Bulk-submit button for one-shot submission of all published URLs (batches of 1,000 with 2-second pacing)
  - Submission log (last 50 entries) with timestamp, URL count, HTTP response code, and trigger type
- Reaches Bing, Yandex, Seznam, and Naver immediately via the IndexNow aggregator; Google has stated they are evaluating the protocol

### Notes
- IndexNow spec allows 10,000 URLs/day per key; plugin batches + paces to stay safely within limits
- Key file must be publicly reachable on the origin for engines to validate submissions (works behind Cloudflare which passes through by default)

## [2.5.0] - 2026-02-03

### Added
- External Services section in readme.txt for WordPress.org compliance
- Privacy section documenting data handling practices
- PHP 7.4 minimum requirement specification

### Changed
- Prepared for WordPress.org plugin directory submission
- Removed external auto-updater (now uses WordPress.org updates)
- Made templates generic for wider use (removed company-specific references)
- Updated version compatibility (Tested up to WordPress 6.7)

### Removed
- External auto-updater system (class-requestdesk-plugin-updater.php)
- Company-specific content from templates

## [2.4.0] - 2025-12-09

### Added
- **AI-First Schema Markup System** - Automatic content type detection with confidence scoring
- Product/Review schema with WooCommerce integration
- LocalBusiness schema with address/hours detection
- Video schema with YouTube/Vimeo/HTML5 auto-detection
- Course schema with LearnDash/LifterLMS/Tutor LMS integration
- Breadcrumb schema (always recommended for AI)
- Schema Types settings section in AEO Settings
- Detection sensitivity control (40%/60%/80% confidence thresholds)

### Changed
- Enhanced Claude AI prompts for smarter schema suggestions
- Schema types can be individually enabled/disabled

## [2.3.22] - 2025-11-21

### Fixed
- **Critical:** "Generate Q&A Pairs" button not working in post editor
- Missing JavaScript file `assets/js/aeo-admin.js` that prevented AJAX functionality
- Claude model integration with real API model IDs

### Added
- Complete `aeo-admin.js` with proper AJAX handlers for Q&A generation
- Comprehensive debug logging for troubleshooting
- Error handling and user feedback for failed operations

## [2.3.16] - 2025-11-20

### Fixed
- "Enable auto-updates" toggle button not working
- Translation loading issues in auto-update action handlers

### Added
- Proper action handlers for enable/disable auto-update actions
- Success/error notices for auto-update toggle actions

## [2.3.15] - 2025-11-20

### Added
- **Frontend Q&A Display System** - Complete public-facing Q&A pairs display
- `[requestdesk_qa]` shortcode with customizable options
- Optional automatic Q&A display at end of posts/pages
- Full admin control panel for frontend Q&A configuration
- Template functions: `requestdesk_display_qa_pairs()`, `requestdesk_get_qa_pairs()`, `requestdesk_has_qa_pairs()`
- Responsive design with mobile-friendly, dark theme support
- Automatic FAQ schema markup for SEO
- Confidence filtering for Q&A pairs

## [2.3.14] - 2025-11-20

### Fixed
- **Critical:** "133 characters of unexpected output" activation error
- WordPress 6.7.0+ compatibility for translation loading
- Lazy-loaded plugin version data to prevent early translation loading

## [2.3.11] - 2025-11-20

### Fixed
- Auto-updater now safely initializes after activation completes
- Added activation completion flag to prevent early auto-updater initialization

## [2.3.6] - 2025-11-20

### Added
- Auto-update system for plugin updates

## [2.3.1] - 2025-11-13

### Fixed
- `Undefined property: RequestDesk_API::$namespace` error
- WordPress REST route registration compliance
- Empty namespace error for `/update-featured-image` endpoint

### Changed
- All REST routes now use consistent namespace management
- Standardized routes to use `$this->namespace` for maintainability

## [1.1.0] - 2025-10-xx

### Added
- Configurable API key authentication
- Admin interface for API key configuration
- API key validation with clear error messages

### Security
- Exact API key matching with `hash_equals()` for timing attack protection
- Enhanced security warnings for debug mode

### Changed
- **Breaking:** API keys must now be configured in WordPress admin

## [1.0.0] - 2025-10-xx

### Added
- Initial release
- Basic post creation via REST API
- Secure API key authentication
- Category and tag support
- Sync history tracking
- Debug mode for testing
