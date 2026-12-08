# Publishing a program / course

Every row in Website Setup → Programs (and Program Categories / Program
Focuses) has a **Status** field. `Active` = shows on `/courses`, on its
category's `/programs/{slug}` page, in the category filter pills, and in
the homepage "Four ways to learn" counts. `Inactive` = invisible
everywhere on the public site, but the record and all its content stay in
place.

## How to switch a course on

1. Website Setup → Programs → edit the course.
2. Enter the real fee, age range, grade, lessons/duration and any other
   details that were left as placeholders.
3. Set **Status** to `Active`.
4. If this is the first course in its category, also check the category
   (Website Setup → Program Categories) and its focus area (Program
   Focuses) are both `Active`.
5. Let the Online chat know, so it can re-check the live site and help
   with the course copy if needed.

As of the December 2026 website fix list (v2), only the **Scratch
Beginner Course** and the 6 **Homeschooling** grade cards (Pre-K &
Kindergarten, Grade 1–5, all "Coming Soon") are published. Everything else
(Candle Making, Coding Basics, AI Sparklab, Advanced Maths, Advanced
English, Mathematics Confidence Pathway, Science Lab Juniors, Canva &
Digital Content Creation) is hidden until the founder confirms its fee and
details and switches it on as above.

## Homepage stat cards

The 4 counter cards under the hero banner ("12+", "10+", etc.) are hidden
behind a flag in `resources/views/frontend/home.blade.php` — look for the
`@if (false)` right before `<!-- FACILITES_AREA::START -->` and flip it to
`@if (true)` (or remove the `@if`/`@endif` pair) once the winter courses
have launched and there's a real, current count worth showing per
category.
