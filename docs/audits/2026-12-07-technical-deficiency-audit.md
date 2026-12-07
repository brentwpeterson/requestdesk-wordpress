# 2026-12-07 delta technical deficiency audit (542759a..c153822)

Brent-start step 6.96 (row t2971), Monday run. Previous pass: `2026-12-04-technical-deficiency-audit.md`.

**Scope.** `git fetch` then `git diff 542759a..origin/main`. The only commits since 2.72.0 are 9218b31 and c153822, which add the 2026-11-29 and 2026-12-04 audit files. No plugin source changed, so there is no new code to review and no new findings.

## Against earlier findings

**Fixed:** none.

**Re-checked this pass:**
- **L18** (stale metadata): `readme.txt:6` still says `Stable tag: 2.42.0`; `requestdesk-connector.php:6` says `Version: 2.72.0`.
- **M9** (no current release artifact): newest version tag is still `v2.47.0`.

**Still open, not re-verified line by line:** R-1 to R-7 (2026-11-29), D-1 to D-10, G-1 to G-3, and all 11-16 items (B1, H1-H8, M1-M26, L1-L26).

**Open longest:** B1 and H1-H8 (2026-09-17 / 2026-11-16).

## Test pass (part 1) and live-site audit (part 3), same run

- **Test pass not run.** The wprequestdesk test bed is still absent on the Mac Mini: `~/LocalSites` holds only `contentcucumber` and a config backup, and `~/Local Sites` does not exist (fix rows t4263, t3699).
- **Live-site audit** (`live-technical-audit.py https://contentcucumber.com`, 102 URLs x mobile and desktop): 18 findings (2 high, 15 med, 1 low), against 21 (3 high, 17 med, 1 low) on 2026-12-04.
  - **Cleared:** the `/events/slightly-off-commerce/` canonical high and its sitemap redirect; the desktop `/blog/` perf med (now perf 99, LCP 0.7s, CLS 0.00); the mobile TBT med on `/blog/why-nobody-is-reading-your-content/` (now 43ms).
  - **Still high:** `/events/etail-boston/` canonicals to `/etail-boston/` (and its sitemap URL redirects there); mixed content on `/blog/content-marketing-goals/`.
  - **Trend to watch:** the RequestDesk daily job shows desktop `/blog/` perf 98 -> 87 and LCP 0.7s -> 2.3s (week from 2026-12-01 against week from 2026-11-24), while today's single PageSpeed run scored it 99. Mobile `/blog/` went 66 -> 100.
  - **Speed:** ten origin fetches between 3.08s and 4.14s on a cache MISS (slowest: desktop `/growth-marketing/` 4.14s), down from 4.2s to 7.3s on 2026-12-04.
  - **Med:** four desktop pages rate AVERAGE in real-user field data (`/`, `/blog/`, `/blog/why-nobody-is-reading-your-content/`, `/pricing/`).
  - **Low:** no `x-frame-options` header.
