=== SPOSCOR Table Tennis ===
Contributors: powereight, freemius
Tags: table tennis, ping pong, sports, scoreboard, tournament
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish table tennis results on WordPress. Game-by-game scoreboard for singles and doubles, standings and brackets. Requires SPOSCOR Core.

== Description ==

SPOSCOR Table Tennis is a dedicated table tennis plugin built on top of SPOSCOR Core. It adds table tennis scoring — game by game, 11 points, two clear points from 10-10, best of 5, 7 or 3 games — so you can publish your results quickly and have them look good.

Made for table tennis clubs, school teams, local leagues and tournament organizers who want a simple, professional way to show match results on a WordPress site.

= Why SPOSCOR Table Tennis? =

* Five minutes to publish. Enter the game scores and paste a shortcode.
* Correct table tennis scoring: 11 points, and from 10-10 the game goes on until one side is two points ahead.
* Best of 5, best of 7 or best of 3 games. Set it for the site, and change it for a tournament or a single match.
* Singles and doubles. Enter one name per side or two.
* Mobile-first admin. Enter scores at the table on your phone, one-handed.
* Shows how the points went, not just the final score, for people who could not watch.
* Clean display that fits any theme.
* Teams without the paperwork (Pro). Paste each season's members once, then tap players instead of typing names.

= Features =

* Unlimited matches
* Game-by-game scoreboard (11 points, two-point margin from 10-10, best of 5, 7 or 3 games)
* Games that were not played are hidden once the match is decided
* Match flow chart: press plus or minus at the table and each rally is recorded, then drawn as one bar per rally
* Score entry that saves as you press, so nothing is lost if the page is reloaded
* Singles and doubles, with player affiliations
* Player colors and logos (emoji or image)
* 6 display themes (Light / Dark / Mono / Pro / Studio / Minimal)
* Multilingual: English, Japanese, Spanish

= Pro Features ($39/year) =

* Unlimited tournaments (leagues and knockout brackets)
* Teams with a season member list: pick the team and tap the players when entering a match
* Roster page shortcode with optional player photos and a team introduction, in the same design as your scorecards
* Team season stats: paste the season totals you keep in a spreadsheet; shown on the roster page and with [sposcor_stats team=""]
* Link buttons: make three default buttons on the Settings page (live stream, tickets, schedule…), then show them on any match or tournament, or change them there
* Tournament matches side by side, by date, with the next match marked
* Standings tables
* Tournament entry lists, filled by pasting from a spreadsheet or from a team's members
* Full design customization (colors and sizes)
* OBS streaming view for live broadcasts
* Priority support

= Requires SPOSCOR Core =

This plugin needs the free "SPOSCOR Core" plugin to work, version 1.2.3 or later. Install and activate SPOSCOR Core first.

= Pricing =

SPOSCOR Table Tennis comes in two plans: a free version (everything under Features) and Pro at $39/year, which adds tournaments, standings tables, entry lists, teams and roster pages, full design customization and OBS streaming.

== Installation ==

1. Install and activate the free "SPOSCOR Core" plugin.
2. Upload the SPOSCOR Table Tennis plugin to /wp-content/plugins/, or install it from the Plugins screen.
3. Activate SPOSCOR Table Tennis through the Plugins screen.
4. Go to Table Tennis, add a match, enter the game scores, and paste the shortcode into any post or page.

== Frequently Asked Questions ==

= Does this work on its own? =

No. SPOSCOR Table Tennis requires the free SPOSCOR Core plugin, which provides the shared engine and settings.

= How is a game decided? =

11 points win a game. From 10-10 a two-point margin is needed, with no upper limit (12-10, 15-13 and so on). The match is best of 5 games by default; best of 7 and best of 3 can be chosen for the site, a tournament or a single match.

= Can I record singles as well as doubles? =

Yes. Each side has two name fields. For singles, fill in the first one and leave the second empty — the scoreboard, the streaming view and the tournament cards all adjust on their own.

= Can I record a team match (for example four singles and one doubles)? =

Not as one combined match yet. Record each singles and doubles match on its own. Team matches may come in a later version.

= What is the match flow chart? =

Instead of only the final score, it shows who won each rally as a row of small bars, so a run of points or a comeback is easy to see. It is built from the plus and minus buttons on the score fields, so there is nothing extra to fill in. If you type a score in directly, the order of the rallies is unknown and no chart is drawn for that game.

= Can I run a league or tournament? =

Yes, with the Pro plan, which adds unlimited tournaments, standings tables and knockout brackets.

= What shortcodes are available? =

[sposcor_scorecard id="123"] shows the full match card. [sposcor_result id="123"] shows the top of the match card with a View Details button. Tournament, standings, roster and streaming shortcodes come with Pro.

= How do I hide the tournament name above the standings or match cards? =

Add `header="hide"` to the shortcode, for example `[sposcor_tournament id="123" header="hide"]` or `[sposcor_standings tournament="123" header="hide"]` (Pro). This hides the tournament name and the info bar (dates, format, status); the refresh buttons stay. To hide or restyle only one part, use the CSS classes `.sposcor-t-title`, `.sposcor-t-info` and `.sposcor-t-status`. If it does not work, check that the quotes are straight (") and not curly (”): put the shortcode in a Shortcode block instead of a Paragraph block.

== Screenshots ==

1. Game-by-game scorecard on the front end, including a deuce game.
2. Game info: date, start time, venue, status and scoring system.
3. Player settings: names, affiliation, team color and logo.
4. Score entry: press plus or minus for each rally and see the match flow as you go.
5. Display settings for one game: show, hide and reorder sections.
6. Settings page: scoring system, sections and six built-in themes.
7. Scorecard with a background image (Pro).
8. League match cards in grid and strip layouts, with auto-refresh (Pro).
9. Team page with member photos and season stats (Pro).
10. Tournament editor: dates, format, points and match cards (Pro).
11. Team editor: members, paste a member list and season stats (Pro).
12. Tables: rankings, plain tables and awards pasted from a spreadsheet (Pro).
13. Design settings: colors, sizes, backgrounds and a live preview (Pro).
14. League standings in the table tennis style: wins, losses and games won–lost (Pro).
15. Ranking table made from pasted data: wins, win rate and club wins (Pro).

== Changelog ==

= 1.3.0 =
* Changed (Pro): standings follow the ITTF style: W, L and Games (games won–lost). Teams are ranked by wins, then game difference. There are no draws and no points settings.
* Improved (Pro): League standings and the results grid show every team before the first game, with the scheduled date in each pairing that has not been played yet. Placeholder names such as TBD are not listed as teams.
* New (Pro): Duplicate a tournament from the tournament list. Settings, teams and match cards (pairings, dates and venues) are copied; results and links to match pages are not.
* Changed: the notice about SPOSCOR Core appears only on the Plugins screen and SPOSCOR screens, and can be dismissed.
* Fixed (Pro): a message shown on the standings of a tournament-format event was partly in Japanese.
* Fixed: the settings page showed an old version number next to its title.
* Fixed (Pro): wording on the tournament screen now fits each sport. The note about score entry no longer talks about innings, and the option to hide columns lists only the columns this sport uses.

= 1.2.1 =
* Improved: the match edit screen no longer loads every tournament when it opens.

= 1.2.0 =
* New (Pro): Tables. Paste a table from Excel or a spreadsheet and show it as a ranking (top players or teams per category), a plain table, or awards (MVP, best players and more, with photos from Team Management). Shortcode: [sposcor_table id=""]. Sample sheets and a live preview on the edit screen are included.
* New (Pro): Tables tab in the design settings. By default tables match your site design; turn it off to give tables their own colors and presets.
* Fixed (Pro): in a tournament where the same two teams meet more than once, creating a match from a later match card no longer takes over an earlier match and changes its date.
* Changed (Pro): the sample sheets and sample data for Tables now match each sport.

= 1.1.2 =
* Fixed (Pro): in `[sposcor_teams]` for doubles tournaments, all cards use the same wide photo frame, so names and records line up.

= 1.1.1 =
* Changed (Pro): the win mark (▲) on tournament match cards uses the "Score color (runs)" setting, and the main text color on a background image.
* New (Pro): on the Background Image tab, choose the text colors used on the image (main text, and faded text for the losing side and captions).
* Changed (Pro): team and player cards show the photo as it is, without the team-color layer or the large short name.
* New (Pro): in `[sposcor_teams]`, players and pairs show the player's photo from the team roster (two photos for a pair), their club's logo, and the club name under the player names. Clubs and players are matched by name with Team Management.
* Fixed (Pro): team cards line up evenly, even when some teams have no record yet, and long short names no longer overflow the card.
* Fixed (Pro): team cards no longer link to a team page that cannot be opened (when another SPOSCOR sport plugin is older).
* Fixed: saving a match that belongs to a tournament no longer replaces the player (or pair) name on the tournament card with the club name. Players of the same club stay separate in the standings.
* Changed (Pro): photos on team and player cards sit in a square frame, so square photos fit without being cut off. Doubles show two squares side by side.

= 1.1.0 =
* New (Pro): the design settings are arranged in tabs (Presets, Colors, Size & Text, Background Image, Sections, Buttons) with the most used settings first, and a live preview that shows the scorecard, result card, standings, tournament or team with the settings on the page before you save. Your current theme, presets and buttons are kept.
* New (Pro): background image behind the score area and on tournament match cards, with a dark layer, its position (center, top, bottom, left, right) and repeat. A featured image on a match or its tournament is used first.
* New (Pro): italic score numbers.
* New (Pro): team pages. Every team gets its own page (/table-tennis-team/team-name/) in the same style as the match pages, with the roster, team photo, introduction and season stats. The permalink is shown under the team name.
* New (Pro): team cards. `[sposcor_team_card id=""]` shows one team, and `[sposcor_teams tournament=""]` shows the teams in a tournament (add `order="standings"` to sort by the standings, `header="hide"` to hide the header). Cards link to the team page.
* Changed (Pro): the team screen shows all its shortcodes at the top, and the featured image (team photo) box sits under Publish.
* Changed (Pro): a shortcode placed alone in a paragraph or in code formatting is shown correctly.
* Changed: shorter Spanish labels for the refresh buttons.

= 1.0.1 =
* Security: all HTML output is escaped when it is printed, and the tournament match-format setting is saved only after checking the nonce and the user's permission. Removed leftover debug code.

= 1.0.0 =
* First release. Game-by-game table tennis scoreboard (11 points, two-point margin from 10-10) with best of 5, 7 or 3 games, singles and doubles, the match flow chart, and score entry with plus and minus buttons.
* Pro: tournaments and standings, teams with season member lists, roster page, team season stats, tournament entries, link buttons, side-by-side tournament layout, full design customization and the OBS streaming view.

== Upgrade Notice ==

= 1.1.0 =
New design settings with a live preview, background images, team pages and team cards (Pro). Your current theme, presets and buttons are kept. Update SPOSCOR Core to 1.2.7 so live matches keep your colors when they refresh.

= 1.0.0 =
First release.
