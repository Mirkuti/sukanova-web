# SukaNova — web

The SukaNova vinegar-fermentation monitor as a Laravel site. Same Firebase
project, same ESP32, same numbers as the Flutter app in `../vinegarr`.

## Running it

```bash
composer install
php artisan key:generate
php artisan serve
```

Open <http://127.0.0.1:8000> and sign in with the same Firebase account you
use on the phone. No database to migrate: sessions are files, and every
piece of real data lives in Firebase.

## How it talks to Firebase

The phone uses the Firebase SDK and holds an open socket. PHP cannot, so
this speaks REST:

| Concern | How |
| --- | --- |
| Sign in | Identity Toolkit `:signInWithPassword`, in `FirebaseAuthClient` |
| Session | The returned ID token in the Laravel session, refreshed by `EnsureSignedIn` before it expires |
| Reads/writes | Realtime Database REST (`<node>.json`), in `FirebaseRtdb` |
| Live readings | The browser polls `/live` on the device's own reporting interval |

Every database call carries the signed-in user's ID token as `auth`, so
**your existing Realtime Database rules apply unchanged**. Nothing here
needs a service account.

`FIREBASE_DATABASE_SECRET` in `.env` is deliberately empty. Setting it
makes every request a database admin and bypasses those rules entirely.
Leave it empty unless you know you need it.

## Layout

```
app/Domain/         The business rules, ported from the Dart domain layer
app/Services/       Firebase REST clients + the repository over them
app/Http/           Controllers, and the auth gate
resources/views/    Blade: one file per screen
public/css/app.css  The brand palette and every component
public/js/          nav.js (curved bar), live.js (polling), tour.js (coachmarks)
```

## Responsive behaviour

Three layouts, in `public/css/app.css` under RESPONSIVE:

| Width | Layout |
| --- | --- |
| < 640 | One phone column, curved bottom bar, tiles 2-up. The design as drawn for the app. Below 380 the gutter and a few type sizes give way first. |
| 640–1023 | Same column at 640–760px, tiles 4-up, alerts 2-up. Bottom bar stays — a tablet is held like a phone. |
| ≥ 1024 | Sidebar on the left, dashboard in two columns, alerts full width beneath. Bottom bar hidden. |

The desktop sidebar also carries Notifications, the tutorial and Sign out,
which on a phone live behind the header icons and inside Settings.

Two things to know if you touch this:

- **`nav.js` measures pixels.** From 1024px up the bar is `display:none`
  and measures 0, which would draw a path of NaNs that stays wrong after
  the window is narrowed again, so `draw()` returns early at zero width.
  A `ResizeObserver` catches the bar coming back, which a `resize` event
  alone does not.
- **The dashboard's DOM order is the phone order** — banners, hero, lock,
  tiles, numbers, alerts. The desktop columns are a CSS grid over that
  order, not a reshuffle, so the two never disagree about what comes
  first.
- **Icon spans are pinned to 1em and the page is `overflow-x: hidden`.**
  Material Symbols are addressed by ligature, so the markup holds the
  literal words `notifications`, `local_fire_department` and so on. Until
  the font arrives the browser lays that text out, and a 120px word where
  a 24px glyph belongs pushes the page wider than the viewport.
  `font-display: block` does not help — invisible text still takes its
  full width. The browser then keeps that scroll offset after the font
  swaps in, which is what makes the whole layout look shifted left with a
  dead strip down the right. Do not remove the `width: 1em` on
  `.material-symbols-rounded`.
- **Grid tracks are `minmax(0, 1fr)`, never a bare `1fr`.** A bare `1fr`
  carries an implicit `auto` minimum, so a row of tiles whose combined
  min-content width exceeds the column pushes out of its container
  instead of shrinking.

`app/Domain` is a line-by-line port of
`lib/features/fermentation/domain/` plus the two presentation view models
that hold wording and chart maths. It imports nothing from Laravel, so it
is unit-testable on its own — the same reason the Dart version is pure.

## What matters if you change the numbers

The dispense lock is **in the ESP32 firmware**, judged on pH alone so it
holds with the Wi-Fi down. The site only reports it. These values are
mirrored in three places and must not drift apart:

| | Firmware | Flutter | Here |
| --- | --- | --- | --- |
| unlock | `UNLOCK_PERCENT 95.0` | `isReadyForBottling` | `SensorReading::isReadyForBottling()` |
| scale start | `PH_START 6.50` | `phStart` | `SensorReading::PH_START` |
| scale target | `PH_TARGET 3.00` | `phTarget` | `SensorReading::PH_TARGET` |

95% is pH 3.175 or lower. `tests/Unit/SensorReadingTest.php` pins that
figure, along with the Dart suite's own reference cases. If the phone and
this site ever disagree on screen, that test file is where to look first.

Readiness is pH only. **Maturity** carries a temperature penalty on top
and is a different number — at 36 °C it caps at 75%. Mixing the two up is
what made the ready-to-bottle alert unfirable in the app.

## Known gaps against the phone app

- **Push notifications.** The phone raises a system notification through
  `flutter_local_notifications`. A web page cannot do that from the
  server, so alerts are written to the Firebase log and shown in-app
  only. The phone remains the primary notifier.
- **Alert de-duplication is per browser session.** The "don't nag" flags
  live in the session because a PHP request has nowhere else to keep
  them, so two people signed in on two machines can each be told once
  about the same threshold crossing.
- **Live updates are polled, not pushed**, on the device's reporting
  interval floored at 3 s (`config/sukanova.php`).
- **Calibration page** is not ported. It was unreachable dead code in the
  app, so there was nothing to clone.

## One thing worth doing in Firebase

Add an index to the history node, or every Analytics load makes Firebase
sort the whole node in memory:

```json
{
  "rules": {
    "fermentation": {
      "history": { ".indexOn": "timestamp" }
    }
  }
}
```

`FermentationService::last24Hours()` falls back to filtering in PHP if the
ordered query is refused, so the page works either way — it is just
slower and ships more data than it needs.

## Tests

```bash
php artisan test
```

63 tests. The unit tests carry the Flutter suite's reference figures
verbatim, so a change on one side that the other does not follow shows up
as a failure rather than as two apps quietly disagreeing in front of a
panel.
