# Native device performance acceptance

Candidate: 0.11.32+63. These are targets, not measured results.

Use a physical Samsung A56 or comparable Android phone. Debug APK is useful
for functional tests, not representative of release frame timing. Build profile
mode from the exact candidate commit using the existing bootstrap and Flutter
SDK. Do not publish or change signing/auth gates to run these checks.

## Baseline and scenarios

- Record device model, Android version, refresh rate, build commit, network
  type, and whether data/image caches are cold or warm.
- Cold launch with existing preferences: capture time to first frame and
  first usable home content separately (three runs).
- Repeat Home → Topics → Forms → Metro → Home ten times. Confirm persistent
  dock, scroll/search state, and no repeated catalog/guide requests solely
  due to tab switching.
- Open every topic image and advance each carousel. Test in airplane mode
  after a successful data load; fixed bundled images need no CDN requests.
- Open inline and full-screen map, zoom/pan and return. Test a known marker,
  a missing marker, favorites, GPS denial and offline export in a browser.
- Open university list, scroll and refresh. Check logos and campus credits.
- Switch away briefly then return, repeat after 60 seconds, and test date
  rollover separately. Expired notices must not reappear.

## Local developer measurements

Use Flutter DevTools Performance view on a profile run. Capture frame timing
(build and raster), jank counts, and memory before/after the loop. At 60 Hz
the frame budget is approximately 16.7 ms; note device refresh rate if higher.
For Android memory, capture `adb shell dumpsys meminfo com.elahimiavagh.uniatlas`
before and after scenarios, recording total PSS and graphics/native memory.
Use DevTools network inspector to count public API requests, not account
tokens or private payloads. Avoid sending GPS coordinates, credentials,
private form content, or account records in reports.

Acceptance: no broken navigation, no unexpected full-screen loading during
warm tab switches, no repeated fixed-image downloads, no unbounded memory
growth across repeated cycles, and no visible persistent frame stutter.
Record actual timings and regressions before declaring these targets met.
