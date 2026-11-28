# Forum Reactions

A Moodle plugin that lets people respond to individual forum posts with a small, fixed set of emoji, as a lightweight alternative to replying.

## Language

**Reaction**:
One person's choice of one Reaction type on one Post. A person may hold several Reactions on the same Post, but at most one of each Reaction type.
_Avoid_: Like, vote, rating

**Reaction type**:
One of the fixed emoji a Reaction can be, always presented in this order: thumbs up, tick, heart, student, woman student, smile, thinking, thumbs down. The set and its order are fixed by the plugin, not configurable.
_Avoid_: Emoji (when meaning the concept rather than the glyph), icon

**Reactor**:
A person who has placed a Reaction on a Post.

**Post**:
A single message in a core Moodle forum discussion, of any forum type. The thing a Reaction is attached to.

**Reaction bar**:
The row at the bottom-left of a Post containing the add button followed by its Chips.

**Chip**:
The display of one Reaction type on one Post: the emoji with its count overlapping its bottom-right corner (counts above nine shown as "9+"). Shown only when the count is at least one; given a barely-visible highlight when the viewer is one of its Reactors. Activating a Chip toggles the viewer's own Reaction of that type.

**Picker**:
The horizontal strip of all Reaction types revealed by the add button.

**Rating**:
Moodle core's existing grading-oriented assessment of forum posts. Entirely separate from Reactions; Reactions never affect grades.

## Relationships

- A **Post** has zero or more **Reactions**
- A **Reaction** belongs to exactly one **Reactor** and has exactly one **Reaction type**
- A **Chip** summarises all **Reactions** of one **Reaction type** on one **Post**
- Reacting follows the same availability as replying: not possible on a locked discussion or after the forum's cut-off date
- Reactions are available on a forum only when enabled both site-wide and for that forum (on by default)

## Example dialogue

> **Dev:** "If Alice adds a heart to a Post she already thumbed-up, does the thumbs-up go away?"
> **Domain expert:** "No — she now holds two **Reactions** on that **Post**. Clicking her highlighted heart **Chip** again removes just that one."

## Flagged ambiguities

- "Rating" vs "Reaction": Moodle forums already have **Ratings**; these are a different feature and the terms must never be mixed.
