# Local plugin that injects the Reaction bar client-side

Core `mod_forum` offers no extension point for adding content to each Post, so we ship as a `local_` plugin: a server-side output hook loads an AMD module on forum discussion pages, which locates each Post in the DOM by its post id and renders the Reaction bar from a Mustache template, with all reads and writes going through the plugin's own external functions. We rejected a theme template override (ties the feature to one theme and breaks when core forum templates change) and patching core (incompatible with plugins-directory distribution).

## Consequences

- We depend on the forum's post DOM markers (post region / post id attributes) staying stable across Moodle 4.5–5.3; CI Behat runs on every supported version guard this.
- Reaction bars appear after page load rather than being server-rendered; posts added dynamically (inline replies, nested view) must be picked up too.
- The Moodle mobile app does not run this JavaScript and needs separate support if ever wanted.
