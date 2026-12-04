# 2026-12-04 delta technical deficiency audit (542759a..9218b31)

Brent-start step 6.96 (row t2971), Monday step rolled forward to Friday. Previous pass: `2026-11-29-technical-deficiency-audit.md`.

**Scope.** `git fetch` then `git diff 542759a..origin/main`. The only commit since the last audit is 9218b31, which adds the 2026-11-29 audit file. No plugin source changed, so there is no new code to review and no new findings.

## Against earlier findings

**Fixed:** none.

**Re-checked this pass:**
- **L18** (stale metadata): `readme.txt:6` still says `Stable tag: 2.42.0`; `requestdesk-connector.php:6` says `Version: 2.72.0`.
- **M9** (no current release artifact): newest version tag is still `v2.47.0`.

**Still open, not re-verified line by line:** R-1 to R-7 (2026-11-29), D-1 to D-10, G-1 to G-3, and all 11-16 items (B1, H1-H8, M1-M26, L1-L26).

**Open longest:** B1 and H1-H8 (2026-09-17 / 2026-11-16).

## Test pass (part 1) and live-site audit (part 3), same run

- **Test pass not run.** The wprequestdesk test bed is still absent on the Mac Mini: `~/LocalSites/wprequestdesk` does not exist and `~/Local Sites` does not exist (fix rows t4263, t3699).
- **Live-site audit** (`live-technical-audit.py https://contentcucumber.com`, 102 URLs x mobile and desktop): 21 findings (3 high, 17 med, 1 low), against 22 (4 high, 16 med, 2 low) on 2026-11-29.
  - **Cleared:** the mobile `/blog/` high. Mobile `/blog/` now scores perf 99, LCP 1.2s, CLS 0.00 in PageSpeed. The daily-job trend (week of 2026-11-28 against 2026-11-21, 6 and 4 days of data) shows mobile `/blog/` 68 -> 82, LCP 5.1s -> 3.2s.
  - **Still high:** `/events/etail-boston/` and `/events/slightly-off-commerce/` canonical to the non-`/events/` address (and both sitemap URLs redirect there); mixed content on `/blog/content-marketing-goals/`.
  - **New med:** desktop `/blog/` perf 83, LCP 2.6s, CLS 0.11; mobile TBT 224ms on `/blog/why-nobody-is-reading-your-content/`.
  - **Speed:** ten origin fetches between 4.2s and 7.3s on a cache MISS (slowest: mobile `/events/slightly-off-commerce/` 7.33s), each 0.55s to 1.04s once cached.
  - **Low:** no `x-frame-options` header.
