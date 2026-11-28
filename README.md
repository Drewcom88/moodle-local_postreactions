# Post reactions (local_postreactions)

[![Moodle Plugin CI](https://github.com/Drewcom88/moodle-local_postreactions/actions/workflows/ci.yml/badge.svg)](https://github.com/Drewcom88/moodle-local_postreactions/actions/workflows/ci.yml)

Lets people react to individual forum posts with a small, fixed set of emoji — a lightweight alternative to replying.

At the bottom-left of every forum post is a **+** button. It opens a strip of reactions; choosing one adds it to the post. Each reaction used on a post appears beside the **+** as a chip: the emoji with a small count overlapping its bottom-right corner. Clicking a chip adds or removes your own reaction of that type, and hovering or focusing it shows who reacted.

![Reactions on a forum post](docs/screenshots/reactions.png)

| Choosing a reaction | Who reacted | On a phone |
|---|---|---|
| ![The reaction picker](docs/screenshots/picker.png) | ![A chip's tooltip](docs/screenshots/tooltip.png) | ![The picker at phone width](docs/screenshots/mobile.png) |

## Features

- Eight reactions, always in this order: 👍 thumbs up, ✅ tick, ❤️ heart, 🧑‍🎓 student, 👩‍🎓 woman student, 😊 smile, 🤔 thinking, 👎 thumbs down.
- Each person may hold several reactions on a post, but at most one of each type.
- Counts above nine are shown as "9+"; the tooltip always gives the exact number and who reacted, for example "Heart (4): You, Alice Smith and 2 others".
- Your own reactions carry a barely visible highlight in your theme's colour.
- Reacting follows the forum's own rules for replying: it is unavailable in locked discussions, after the cut-off date, in announcements forums for students, and wherever you cannot reply. Reactions are still shown, read-only.
- Fully keyboard operable and screen-reader friendly (toolbar navigation with arrow keys, Escape to close, announced changes), checked with axe.
- Works in every core forum type and display mode, including inline replies and nested views.
- Reactions are logged as events, included in backups with user data, covered by the Privacy API, and cleaned up when posts, forums, courses or users are deleted.

## Requirements

Moodle 4.5 to 5.3, with any PHP version those releases support. Tested on PostgreSQL and MariaDB.

## Installation

Install into `local/postreactions` (on Moodle 5.1 and later, `public/local/postreactions`), then visit *Site administration > Notifications*. See [Installing plugins](https://docs.moodle.org/en/Installing_plugins).

## Configuration

- **Site-wide:** *Site administration > Plugins > Local plugins > Post reactions > Enable reactions* (on by default).
- **Per forum:** each forum's settings have a *Reactions > Enable reactions* option (on by default). Turning it off hides reactions in that forum but keeps them.

## Capabilities

| Capability | Purpose | Default |
|---|---|---|
| `local/postreactions:react` | Add and remove reactions on forum posts | Student, Non-editing teacher, Teacher, Manager |
| `local/postreactions:viewreactors` | See who reacted, not just how many | Student, Non-editing teacher, Teacher, Manager |

Guests can never react.

## Not included

Reactions are shown only on forum discussion pages in the web interface. They do not appear in the discussion list, forum summary report, email digests or the Moodle mobile app, and other people's reactions appear on reload rather than live.

## Credits

Emoji graphics are from [OpenMoji](https://openmoji.org/) – the open-source emoji and icon project, licensed under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).

## Licence

© 2026 Obline Education <https://obline.org>

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version. See <https://www.gnu.org/licenses/>.

Bug reports: <https://github.com/Drewcom88/moodle-local_postreactions/issues>
