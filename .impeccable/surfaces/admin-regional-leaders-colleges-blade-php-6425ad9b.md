---
version: 1
slug: "admin-regional-leaders-colleges-blade-php-6425ad9b"
primary_target: "resources/views/admin/regional-leaders/colleges.blade.php"
related_targets: ["resources/views/admin/regional-leaders/index.blade.php"]
---

# Admin: kelola kampus per pimpinan wilayah

Scope: `admin/regional-leaders/{regional_leader}/colleges` plus the campus count and entry button in the PW list. Mode: Operate. Primary user: operator input data. Task: put many campuses into one PW quickly and see the consequences before saving. Constraints: one campus has at most one PW; moving from another PW is allowed after confirmation. Visual world: incumbent Sneat admin (Bootstrap 5), unchanged. Interactive mockup approved by the user.

## Direction contract

THESIS: The page is one flat checklist that previews its own consequences; the category default of a dual-list picker or a long multiselect is refused. Grouping by province was built and rejected by the user as confusing: do not bring it back.

OWN-WORLD: Sneat as shipped: white card on the grey body, maroon only for the primary action, checked state and active filter. Three quiet change tags: green added, amber moved, grey released.

STORY: The operator sees which campuses are in this PW, ticks campuses (or filters a province and ticks all shown), reads what will be added, moved or released, then saves.

FIRST VIEWPORT: Title with PW name and back button, search and province filter, status filters with counts, then one flat list with this PW's campuses first and the rest alphabetical; province is a plain column. A sticky bar at the bottom holds the change summary, Batalkan and Simpan.

FORM: Flat checklist with sticky change bar. seed: none (pinned) "Halaman berisi daftar kampus dengan kotak centang, pencarian, filter provinsi, dan pilih semua"

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
