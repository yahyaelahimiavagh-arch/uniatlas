# G1 — Floating Glass reference inventory (initial)
2026-12-12 · source checkpoint 24ccfb5 · planning only

## Exact references recovered
Both original attachments were recovered from the owner's Library and verified byte-for-byte against the approved master plan SHA-256 values.
- Full: UniAtlas نسخهٔ ۲ (شیشهای).html · 200029 bytes · 94f6f6995344b2b782c132df871732f432ad3c908191957209417a7723b49b01
- Lite: UniAtlas-Glass-Lite.html · 134129 bytes · 8aade24279f9a70647cb38688ea689bcd429a8b081e986fb539a29b7a35aa31e
These files are prototypes, not production code. Do not copy their sample content, simulated auth, illustrative maps or scripts into production. Full requests external fonts; Lite has no link tags. Exact files remain in the Library; no prototype deployment or redistribution. Static HTML/CSS inspection succeeded. Browser navigation was blocked by administrator policy in this environment; reference screenshots not captured. Do not bypass policy or claim visual parity.

## Shared observed tokens (provisional)
| Token | Light | Dark |
|---|---|---|
| Background | #f3f5fb | #05070b |
| Secondary background | #e7ecf8 | #0a1020 |
| Ink | #0d1226 | #f1f4fc |
| Muted | #4b5573 | #9ba6c2 |
| Glass | rgba(255,255,255,.62) | rgba(255,255,255,.055) |
| Strong glass | rgba(255,255,255,.88) | rgba(255,255,255,.09) |
| Edge | rgba(255,255,255,.95) | rgba(255,255,255,.14) |
| Border | rgba(13,18,38,.11) | rgba(255,255,255,.11) |
| Link | #2547cf | #9bbcff |
| Violet | #7a3dff | #8b6bff |
| Blue | #2f6bff | #5a9bff |
| Cyan | #0fb2d3 | #4fe3ff |
| Pink | #ff5fae | #ff6fb5 |
| Shadow | 0 22px 50px -20px rgba(38,50,120,.30) | 0 26px 60px -22px rgba(0,0,0,.7) |

Shared reference values: max content 1180px; glass blur 18px saturate 1.5; motion cubic-bezier(.16,1,.3,1), reduced-motion media rules. Observed radius vocabulary includes 13, 16, 22, 24, 28, 30, 36px and pill. Full typography declarations use Bricolage Grotesque, Inter and Vazirmatn with system fallbacks; Lite does not request external fonts. Use existing system/local fonts first. No font purchases. Final component-specific token extraction, contrast and responsive screenshots remain open.

## Initial route and action matrix
This is a source-level inventory, not visual or functional acceptance. Web routes from validAppRoute/renderRoute, native from validPublicRoute/main.dart. Full and Lite prototypes contain seven views (home, topics, universities, services, metro, forms, tools); settings/account actions are distinct from those view IDs. Production has more routes and state; all must survive.
| Area | Production web / native | Preserve |
|---|---|---|
| Shell | header, desktop nav, five dock destinations / _dock [4,5,0,1,3] | original logo, search, account, settings, back, safe areas, keyboard, RTL |
| Home | home / _homeChildren | facts, notices, opportunities, calendar, workspace, quick access, universities, tools, official services, guides, community |
| Topics/detail | topics, topic/:id, article/:slug / _openTopic, _open | data sources, review dates, loading, error, save, return |
| Universities | universities, university/:id / _openDirectory, _openUniversity | actual directory, photos/logos, filters, website, campuses |
| Metro | metro / resource tab 4 | real line/marker/map, station details, favorites, filters, offline fallback |
| Forms | forms, forms/:id (13 allowlisted IDs) / resource tab 5 | real templates, edit/print/share, links and persistent navigation |
| Tools | toolkit/check,budget,dates,saved / _openToolkit | current private/guest workspace guards, calculators, dates, exports, bookmarks |
| Services | services / OfficialServicesPanel | S1–S6 journey, housing filters, progress, local copy, preferred sources, transport/calculator, glossary, guides, PDF/date presets |
| Account | separate public account entry / _openAccount | existing Google and guest flow, authorization, sessions, sync, privacy, export/deletion; no new UI auth bypass |
| Settings | settings / _settings | language, audience, notice center, preferences, about, links and reminders |
| Deep links | validated routes / validPublicRoute, parseIncomingPublicLink | public scope, reject invalid/private incoming links |
| State variants | all | five locales TR EN FA AR RU, RTL FA AR, guest/account unavailable, online/offline/loading/error/empty, stale notices, reduced motion, contrast and layout |

Next G1: capture reference + current runtime screenshots in authorized browser/device environment at mobile/desktop widths and both themes; enumerate every nested component/control and all five locale states; reconcile existing shared design tokens and native shell; then bounded G2/G3 implementation. Do not change visual production code before reference and action inventory acceptance. F0–F5 and S1–S6 remain active/open as recorded separately.

## Candidate shell slice (103)
Exact Lite reference hash rechecked; shell rules implemented as opt-in candidate preview, not production-default. Web `?ua_glass=full` or `?ua_glass=lite` scopes CSS to actual header/search/desktop nav/dock, logical moving selection with CSS :has fallback, bounded blur and reduced motion/transparency fallback. Flutter `--dart-define=UA_GLASS_PREVIEW=full` or `lite` uses real header/dock and clipped BackdropFilter or opaque surface, per-item gradient. Current native scaffold does not extend content behind dock/header; moving native indicator, dark theme and persistent effects setting remain pending. No visual acceptance or screenshot claim. Keep default unchanged until G1/G2/G3 verification.
