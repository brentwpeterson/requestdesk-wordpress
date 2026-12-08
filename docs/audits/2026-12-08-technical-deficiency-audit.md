# 2026-12-08 delta technical deficiency audit (580e597..origin/main)

Brent-start step 6.96 (row t2971), Monday row rolled forward to Tuesday. Previous pass: `2026-12-07-technical-deficiency-audit.md`.

**Scope.** `git fetch`, then `git log 580e597..origin/main`: no new commits. No plugin source changed since 2.72.0, so there is no new code to review and no new findings.

## Against earlier findings

**Fixed:** none.

**Still open, not re-verified line by line:** L18, M9, R-1 to R-7 (2026-11-29), D-1 to D-10, G-1 to G-3, and all 11-16 items (B1, H1-H8, M1-M26, L1-L26).

**Open longest:** B1 and H1-H8 (2026-09-17 / 2026-11-16).

## Test pass (part 1) and live-site audit (part 3), same run

- **Test pass not run.** The wprequestdesk test bed is still absent on the Mac Mini: `~/LocalSites` holds only `contentcucumber` and a config backup (fix rows t4263, t3699).
- **Live-site audit** (`live-technical-audit.py https://contentcucumber.com`, 102 URLs x mobile and desktop): 18 findings (2 high, 15 med, 1 low), the same counts as 2026-12-07.
  - **Still high:** `/events/etail-boston/` canonicals to `/etail-boston/` (and its sitemap URL redirects there); mixed content on `/blog/content-marketing-goals/`.
  - **Trend to watch:** the RequestDesk daily job shows desktop `/blog/` perf 98 -> 92 and LCP 0.7s -> 1.7s (week from 2026-12-02 against week from 2026-11-25), better than yesterday's 87 / 2.3s; today's single PageSpeed run scored it 100. Mobile `/` slipped 99 -> 97, LCP 2.0s -> 2.6s.
  - **Speed:** ten origin fetches between 3.95s and 6.23s on a cache MISS (slowest: mobile `/events/etail-boston/` 6.23s), against 3.08s to 4.14s on 2026-12-07.
  - **Med:** four desktop pages rate AVERAGE in real-user field data (`/`, `/blog/`, `/blog/why-nobody-is-reading-your-content/`, `/pricing/`).
  - **Low:** no `x-frame-options` header.
