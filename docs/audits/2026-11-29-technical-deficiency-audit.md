# 2026-11-29 delta technical deficiency audit (82565a7..542759a)

Brent-start step 6.96 (row t2971), Monday step. Last full audit is `2026-11-16-technical-deficiency-audit.md`; deltas followed on 2026-11-19 (Offers) and 2026-11-23 (Glossary). This pass covers 2.70.0 to 2.72.0 (research library, `/podcast-meta` player field). Line references are to 542759a.

**Scope and method.** Read-only review of `git diff 0cbaeed..542759a`: 6 files, +1187/-10. `includes/class-requestdesk-research.php` (new, 1079 lines) read in full; the diffs to `class-requestdesk-aeo-core.php`, `class-requestdesk-api.php`, `class-requestdesk-yoast-schema.php`, `requestdesk-connector.php` and `CHANGELOG.md` read, plus the `/podcast-meta` handler. R-1 was checked by running WordPress core `wp_kses_bad_protocol` on the input. R-3 and R-4 were checked against core source. Nothing was run on a WordPress install.

**Client-install context.** `class-requestdesk-research.php` is in `$cc_only_files`, so R-1 to R-6 reach Content Cucumber only. The `/podcast-meta` change ships to every install.

## Checked and clean

- **`/research` REST routes are gated on the main API key** with `hash_equals`, and refuse when no key is set (`class-requestdesk-research.php:1027-1054`).
- **Admin routing and import handlers** check `manage_options` and a nonce (`:749-751`, `:855-857`). The meta box save checks nonce, autosave and `edit_post` (`:399-402`).
- **Live routing refuses with nothing published** (`:755-758`). Rewrite flush is flag-gated, no per-pageview flush (`:123-134`).
- **SQL in `archive_orderby`** interpolates class constants and `$wpdb` table names only (`:579-585`).
- **`/podcast-meta` `transistor_share_id`** is limited to 6-16 alphanumerics and the iframe is built server side (`class-requestdesk-api.php`, podcast-meta handler). No caller HTML reaches the page. Dry run and read-back apply.
- **`set_qa_pairs` refactor** keeps the REST response body and the post-type check.

## Findings

| ID | Sev | File:line (542759a) | Evidence | Why it matters | Suggested fix |
|---|---|---|---|---|---|
| R-1 | medium | `includes/class-requestdesk-research.php:913`, `:953-961` | `content` goes through `wp_kses_post` before the `cc-asset:` replacement runs. `cc-asset` is not an allowed protocol, so `cc-asset:chart.png` becomes `chart.png`, and the `strpos($content, 'cc-asset:')` test then fails. | The documented body-image import does not work. Images are never sideloaded, the post keeps a bare relative `src`, and nothing is reported. | Replace `cc-asset:` references before filtering, or allow the protocol for this one call. |
| R-2 | medium | `:993-995`, `:1019` | The sideload dedupe marker is `md5($ref)`. For a file in `assets/`, `$ref` is the bare filename. | A second item naming `cover.jpg` or `report.pdf` gets the first item's attachment. A corrected file re-imported under the same name is ignored. | Mark on the file's content hash, or on slug plus filename. |
| R-3 | medium | `:935-946`, `:464`, `:436` | When a named media file cannot be resolved, the thumbnail is skipped silently and a `pdf` or `sponsor_logo` filename is saved as is. `esc_url_raw('report.pdf')` returns `http://report.pdf`, so `problems()` sees a PDF. | A missing file produces a broken download link and a clean pre-ship check. | Return an error or add a problem row when a named file does not resolve. |
| R-4 | low | `:772-784`, `:871` | The inbox, `assets/`, `imported/` and `failed/` sit in public uploads with no deny rule or index file. | Draft JSON and report files are fetchable by anyone who guesses the filename. | Move the inbox outside the web root or write deny and index files. |
| R-5 | low | `:963-969` | A FAQ error returns `WP_Error` after the post, terms and fields are already written. | The caller sees a failure while the item exists, possibly published. | Validate FAQ before the write, or report it as a problem on a successful result. |
| R-6 | low | `:270-272`, `:163`, `:635` | Meta is registered with `show_in_rest`, but the post type does not support `custom-fields`, so core REST does not expose `meta`. No `sanitize_callback` is set, and standalone JSON-LD is encoded with `JSON_UNESCAPED_SLASHES`. | The REST registration does nothing today. Adding `custom-fields` support later would let unfiltered values reach a script block. | Drop `show_in_rest`, or add sanitize callbacks and stop unescaping slashes. |
| R-7 | low | `:1057` | `rest_list` takes 200 posts and omits `future` and `trash`. `count` is the returned number. | Newsletter items accumulate weekly; the list truncates with no signal, and a future-dated item is missing. | Paginate, report the total, include `future`. |

Severity counts: critical 0, high 0, medium 3 (R-1 to R-3), low 4 (R-4 to R-7).

## Against earlier findings

**Fixed:** none seen. The delta does not touch `class-requestdesk-offer.php`, so D-1 (Contributor `/go` open redirect) is unchanged; no D-2 (headless read key writes posts) code appears in the API diff.

**Still open, not re-verified line by line this pass:** D-1 to D-10, G-1 to G-3, and all 11-16 items (B1, H1-H8, M1-M26, L1-L26).

**Worsened or extended:**
- **L18** (stale metadata): `readme.txt:6` still says `Stable tag: 2.42.0`, against 2.72.0.
- **M9** (no current release artifact): newest version tag is still `v2.47.0`.

**Open longest:** B1 and H1-H8 (2026-09-17 / 2026-11-16).

## Test pass (part 1) and live-site audit (part 3), same run

- **Test pass not run.** The wprequestdesk test bed is absent on the Mac Mini: `~/LocalSites` holds only `contentcucumber` and a config backup, and `~/Local Sites` does not exist (fix rows t4263, t3699).
- **Live-site audit:** (`live-technical-audit.py https://contentcucumber.com`, 102 URLs x mobile and desktop): 22 findings (4 high, 16 med, 2 low), against 23 (4 high, 17 med, 2 low) on 2026-11-23. The 4 highs are the same: mobile `/blog/` (perf 66, LCP 5.6s, CLS 0.25), the two `/events/` URLs that canonical to the non-`/events/` address, and mixed content on `/blog/content-marketing-goals/`. The daily-job trend (week of 2026-11-23 against 2026-11-16, 3 of 7 days) shows mobile `/blog/` 69 -> 67, LCP 5.0s -> 5.6s.
