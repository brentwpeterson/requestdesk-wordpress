# 2026-12-10 delta technical deficiency audit (5092114..origin/main)

Brent-start step 6.96 (row t2971), Monday row rolled forward to Thursday. Previous pass: `2026-12-09-technical-deficiency-audit.md`.

**Scope.** `git fetch`, then `git log 5092114..origin/main`: no new commits. No plugin source changed on main since 2.72.0, so there is no new released code to review and no new findings.

**Unreleased, not audited.** Remote branches not merged to main: `feature/event-pricing-expires`, `feature/video-grid`, `fix/faq-question-shape`, `fix/qa-tap-targets`. They get the delta audit the week they merge.

## Against earlier findings

**Fixed:** none.

**Still open, not re-verified line by line:** L18, M9, R-1 to R-7 (2026-11-29), D-1 to D-10, G-1 to G-3, and all 11-16 items (B1, H1-H8, M1-M26, L1-L26).

**Open longest:** B1 and H1-H8 (2026-09-17 / 2026-11-16).

## Test pass (part 1) and live-site audit (part 3), same run

- **Test pass not run.** The wprequestdesk test bed is still absent on the Mac Mini: `~/LocalSites` holds only `contentcucumber` and a config backup (fix rows t4263, t3699).
- **Live-site audit** (`live-technical-audit.py https://contentcucumber.com`, 102 URLs x mobile and desktop): 18 findings (2 high, 15 med, 1 low), the same counts as 2026-12-09.
  - **Still high:** `/events/etail-boston/` canonicals to `/etail-boston/` (and its sitemap URL redirects there); mixed content on `/blog/content-marketing-goals/`.
  - **Trend** (week from 2026-12-04 against week from 2026-11-27): mobile `/blog/` perf 67 -> 100, LCP 5.3s -> 1.2s; mobile `/` perf 99 -> 98, LCP 2.0s -> 2.3s.
  - **Speed:** ten origin fetches between 3.74s and 4.91s on a cache MISS (slowest: mobile `/events/etail-boston/` 4.91s), against 3.54s to 5.07s on 2026-12-09.
  - **Med:** four desktop pages rate AVERAGE in real-user field data (`/`, `/blog/`, `/blog/why-nobody-is-reading-your-content/`, `/pricing/`).
  - **Low:** no `x-frame-options` header.
