# 2026-12-09 delta technical deficiency audit (d39fa5b..origin/main)

Brent-start step 6.96 (row t2971), Monday row rolled forward to Wednesday. Previous pass: `2026-12-08-technical-deficiency-audit.md`.

**Scope.** `git fetch`, then `git log d39fa5b..origin/main`: no new commits. No plugin source changed on main since 2.72.0, so there is no new released code to review and no new findings.

**Unreleased, not audited.** Two new remote branches arrived with the fetch and are not on main: `feature/video-grid` (2.73.0 event price removal after the show ends, 2.74.0 curated video grid shortcode; 6 files, +454/-6, mostly `includes/class-requestdesk-video.php`) and `fix/faq-question-shape` (FAQ extraction keeps only one-sentence questions; `includes/class-requestdesk-content-analyzer.php`, +64/-1). They get the delta audit the week they merge.

## Against earlier findings

**Fixed:** none.

**Still open, not re-verified line by line:** L18, M9, R-1 to R-7 (2026-11-29), D-1 to D-10, G-1 to G-3, and all 11-16 items (B1, H1-H8, M1-M26, L1-L26).

**Open longest:** B1 and H1-H8 (2026-09-17 / 2026-11-16).

## Test pass (part 1) and live-site audit (part 3), same run

- **Test pass not run.** The wprequestdesk test bed is still absent on the Mac Mini: `~/LocalSites` holds only `contentcucumber` and a config backup (fix rows t4263, t3699).
- **Live-site audit** (`live-technical-audit.py https://contentcucumber.com`, 102 URLs x mobile and desktop): 18 findings (2 high, 15 med, 1 low), the same counts as 2026-12-08.
  - **Still high:** `/events/etail-boston/` canonicals to `/etail-boston/` (and its sitemap URL redirects there); mixed content on `/blog/content-marketing-goals/`.
  - **Trend:** the RequestDesk daily job shows `/blog/` recovered on both devices (week from 2026-12-03 against week from 2026-11-26): desktop perf 92 -> 99, LCP 1.5s -> 0.9s; mobile perf 66 -> 100, LCP 5.4s -> 1.2s. The mobile `/` slip reported 2026-12-08 is flat this week at 98 / 2.3s.
  - **Speed:** ten origin fetches between 3.54s and 5.07s on a cache MISS (slowest: mobile `/events/etail-boston/` 5.07s), against 3.95s to 6.23s on 2026-12-08.
  - **Med:** four desktop pages rate AVERAGE in real-user field data (`/`, `/blog/`, `/blog/why-nobody-is-reading-your-content/`, `/pricing/`).
  - **Low:** no `x-frame-options` header.
