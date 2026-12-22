# Audit, architecture and checklist

## Audit of the static site (22 December 2026)

One page (`index.html`), one stylesheet, one script, no local images. The second HTML file, "Stambros Architects – Homepage Design---.html", is a different design that is not live. It was not used.

| Section | Was | Now managed in |
|:--|:--|:--|
| Header, footer links | Fixed links | Menus, Settings |
| Hero, About, Approach, Values, Team, Call to action | Fixed text, Unsplash images | Homepage |
| Services (6 cards) | Fixed cards linking to #contact | Services |
| Selected work (5 cards) | Fixed cards linking to #contact | Portfolio |
| Project enquiry planner, contact form | Opened an email to `REPLACE_WITH_OFFICIAL_EMAIL` | Leads (each form sends by itself); texts in Homepage |
| Contact details, WhatsApp button | Fixed text | Settings |
| Title, description, sharing data, schema | Fixed | Homepage, Settings |

Findings:

- Both forms on the live site write to a placeholder address, so enquiries are lost.
- The canonical address uses `www.stambrosgroup.com`, whose certificate is not valid. The new site uses `APP_URL` everywhere.
- The old schema named a site search and a `logo.png` that do not exist. Both were left out.
- Placeholder notes are visible to visitors: under the projects and under the map. They were kept as they are and can be edited in Homepage.
- All project pictures are stock photos.
- The PIN code is 431005 on the live page and 431001 in the other design. The coordinates are the city centre, not the office. Please confirm both.
- The Privacy and Terms links have no pages behind them.

## Architecture

- `config/sections.php` lists the page section types and their fields. Each has a view in `resources/views/site/sections`. Section edits are saved as a draft and published separately.
- `app/Admin/Resources` describes the simple modules; `ResourceController` provides list, form, save, delete and restore for all of them.
- `app/Services/Crm/LeadService` is the only place that creates, moves, assigns and converts leads.
- `app/Services/Seo` builds metadata, schema, sitemap and redirects for every page.
- `app/Bootstrap/HandleExceptions` lets Laravel 8.58 start on PHP 8.1.
- A service or project gets its own page only when it has page text. Empty pages would harm the site in search.

Differences from the suggested tables: notes, calls and meetings share `lead_activities`; planned meetings are `follow_ups`; all private files share `documents`; landing pages are `pages` with the type "landing".

## Checklist

"Tables ready" means the database part exists but there is no screen yet.

**Phase 1, foundation:** done. Audit, 60 tables, login, password reset, 6 roles, activity log, login history. Open: two-factor login; a screen for editing role permissions and viewing login history.

**Phase 2, dynamic website:** done. Homepage, pages, services, menus, settings, media library, preview.

**Phase 3, CRM:** done. Enquiry capture with source, leads, filters, bulk actions, pipeline, follow-ups, reminders, notifications, duplicates, CSV export, clients, private files, conversion to project. Open: file upload on the public form (it would change the design); notification preferences per role; lead source reports.

**Phase 4, journal and SEO:** partly done. Done: articles, categories, tags, authors, scheduling, contents list, SEO fields with preview and checklist, sitemap, robots.txt, schema, redirect manager. Open, tables ready: SEO audit tool, keyword planner.

**Phase 5, projects:** partly done. Done: portfolio, basic client projects, project files. Open, tables ready: tasks, milestones, site visits, quotations with PDF.

**Phase 6, advanced:** partly done. Done: testimonials, team. Open, tables ready: careers. Open: analytics and reports, Google Search Console, GA4, PageSpeed, WhatsApp Business API.

**Phase 7, launch:** open. Performance measurement on the real server, security review, move from GitHub Pages.
