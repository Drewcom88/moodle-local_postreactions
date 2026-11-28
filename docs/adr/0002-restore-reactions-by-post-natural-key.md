# Restore Reactions by matching each post's natural details

A local plugin can only attach backup data at the course-module level, which core restores before the forum's own posts; and the restore's old-to-new id mappings are dropped before any `after_restore` hook runs. So there is no point at which this plugin can translate a backed-up post id to its restored id. We therefore back up each Reaction with its post's natural details — discussion name, author, subject, created and modified times, all of which forum restore keeps unchanged — map users while parsing (users are restored first), and after the restore attach each Reaction to the single post in the restored forum matching those details. We rejected reconstructing mappings by insertion order (fragile across core changes) and parsing the forum's own backup XML ourselves (couples us to mod_forum's backup format).

## Consequences

- A Reaction whose post cannot be matched exactly once — e.g. two posts by the same author in the same discussion with identical subject and timestamps — is skipped rather than risk attaching it to the wrong post.
- Backups carry a little redundant post metadata alongside each Reaction.
