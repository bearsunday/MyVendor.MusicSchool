# MyVendor.MusicSchool

## Description

A small music school's tool for guardians, teachers and the office: weekly lessons, make-up lesson booking, lesson notebooks, recitals, tuition records and trial lesson requests.
Guardians, teachers and the office sign in and see only what is theirs; trial lesson requests need no sign-in. The screens are in Japanese.
The stories and their rules are in [stories.md](stories.md).

**[Try it in your browser](https://bearsunday.github.io/MyVendor.MusicSchool/play/)** — PHP compiled to WebAssembly runs the app, and the data stays in your browser. [Reset](https://bearsunday.github.io/MyVendor.MusicSchool/play/?reset) puts the sample data back. The [site](https://bearsunday.github.io/MyVendor.MusicSchool/) also has the Story Docs, the API docs and the ALPS diagram.

The sign-in forms of the demo are filled with sample IDs. Elsewhere, every person signs in with the password `music-fake`:

| Who | ID |
|---|---|
| Guardian | phone number `090-1111-2222` |
| Teacher | teacher ID `tc-01` |
| Office | `office` |

The sample dates are moved to the current week when the demo opens, so the schedule and the make-up slots are never empty. A browser that kept its data from an earlier visit is moved again on its next visit.

## Setup

Requires PHP 8.5 or later and Composer.

```bash
composer install
composer sqlite:up    # var/db/music.sqlite3 with sample data moved to this week
```

## Usage

```bash
composer serve        # http://127.0.0.1:8080/ on var/db/music.sqlite3
composer serve:fake   # http://127.0.0.1:8081/ on the Fake data in var/fake, today fixed to 2026-12-22
composer tests        # coding standard, static analysis and the tests
```

`MUSIC_ALLOWED_ORIGIN` turns on the same-origin check of the page forms; set it to your origin when you serve the app elsewhere. `MUSIC_DB_DSN` chooses another database. `MUSIC_DEMO_LOGIN=1` fills the sign-in forms with the sample IDs.

The browser demo is built from `app.phar`: `composer sqlite:wasm`, `composer install --no-dev --no-scripts`, `composer compile:wasm`, then `npm ci && npm run smoke && npm run build` in `wasm/`. `.github/workflows/pages.yml` does this and publishes the site.

`composer run-script --list` shows the other commands.

## Documentation

| What | Where |
|---|---|
| Stories and rules | [stories.md](stories.md) |
| Flows, one per story | [Flows](https://bearsunday.github.io/MyVendor.MusicSchool/tags.html), from `tags.html` |
| Vocabulary (ALPS) | [ALPS diagram](https://bearsunday.github.io/MyVendor.MusicSchool/alps.html), drawn from [alps.json](alps.json) with `asd --label title alps.json` |
| How each rule is built | [kata.md](kata.md) |
| Wireframes | [Wireframes](https://bearsunday.github.io/MyVendor.MusicSchool/mock/), from `mock/html/` |
| Fake data and JSON Schemas | `var/fake/`, `var/json_schema/` (`php bin/gen-fake.php`, `php bin/gen-schemas.php`) |
| Recorded runs of the stories | `tests/Story/golden/`; `composer story:accept` after reading `var/tmp/story-received/` |
| Story Docs | [Story Docs](https://bearsunday.github.io/MyVendor.MusicSchool/storydoc/); `composer story:docs` generates `docs/stories/` (run `./vendor/bin/story-screens` first for the screenshots) |

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](https://github.com/bearsunday/BEAR.Kata) — implementation patterns with source and tests
- [Building an app from user stories](https://github.com/bearsunday/BEAR.Kata/blob/1.x/docs/ja/story-driven.md) (Japanese)
- Icons: [Lucide](https://lucide.dev/), ISC License ([templates/partial/LICENSE-lucide.txt](templates/partial/LICENSE-lucide.txt))
