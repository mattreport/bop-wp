# Buddy Ol’ Pal

**Turn your WordPress website into a community hub.** Buddy Ol’ Pal joins bbPress and BuddyPress into one members-only community, styled like a modern community app.

[Live demo](https://buddyolpal.com/demo) · [Website and video](https://buddyolpal.com/) · [FAQ and support](https://buddyolpal.com/faq) · [Report a bug](https://github.com/mattreport/bop-wp/issues)

> **Early alpha.** Only use it on experimental projects, not on a live site or with real members.

[![The community home: spaces on the left, the feed in the middle, newest members on the right](https://buddyolpal.com/video/poster.jpg)](https://buddyolpal.com/)

## What members get

- Spaces, and one feed with the posts from all of them: replies, likes, pins, saved posts and search
- Profiles, a member directory, @mentions, notifications and private messages
- A Library of posts and pages that are locked for everyone else
- A phone layout with a bottom tab bar

Visitors see a front door and a Join form. The conversations stay out of search engines, feeds and the REST API.

## Try it first

[Open the live demo](https://buddyolpal.com/demo). It runs a sample community with LifterLMS courses in your browser, on WordPress Playground, and logs you in as the admin. It takes about half a minute to load, and nobody else sees what you do there.

## Install it

You need WordPress 6.7 or newer and PHP 8.1 or newer.

1. Download [buddy-ol-pal.zip](https://github.com/mattreport/bop-wp/releases/latest/download/buddy-ol-pal.zip) from the latest release.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**, choose the zip file and activate it.
3. The setup guide opens. It installs bbPress and BuddyPress if they're missing, then asks for a name and colors, your first spaces, and who can join.

Change any of it later under **Community**, or **Settings → Buddy Ol’ Pal**.

## Works with

| Plugin | Needed? | What it does here |
| --- | --- | --- |
| [bbPress](https://wordpress.org/plugins/bbpress/) | Required, free | Spaces, posts and replies |
| [BuddyPress](https://wordpress.org/plugins/buddypress/) | Required, free | Profiles, mentions, notifications and messages |
| [LifterLMS](https://wordpress.org/plugins/lifterlms/) | Optional | Gives every course its own discussion; memberships can unlock the Library |
| [Gravity Forms](https://www.gravityforms.com/) and its User Registration add-on | Optional, paid | Your own Join form, with a paid level if you connect a payment add-on |

## Before you deactivate it

Spaces, posts, profiles and messages stay in bbPress and BuddyPress. **Posts and pages you marked for members become public**, because this plugin is what locks them. Set them to Private or Draft first. Uploaded files are never private: anyone with a file's direct address can open it.

## Contribute

Try it on a test site, [report what breaks](https://github.com/mattreport/bop-wp/issues), or send a pull request. There is no build step: clone this repository into `wp-content/plugins/` and activate it.

Before you send a pull request:

- `composer install && composer lint` checks WordPress's coding standards. `composer fix` corrects most of what it finds.
- `bash tests/run.sh` tries the whole plugin on a new WordPress in a real browser. [tests/README.md](tests/README.md) says what it needs.

GitHub runs both on every pull request, except the Gravity Forms tests, which need the paid plugin.

### How the code fits together

`buddy-ol-pal.php` loads only the admin screens until setup is finished and both required plugins are active. Then it loads the community:

| File | Job |
| --- | --- |
| `inc/helpers.php` | Settings, addresses, the paid level, colors |
| `inc/dependencies.php` | The plugins it builds on and their state |
| `inc/setup.php`, `inc/configure.php` | The setup guide, and what it changes in bbPress and BuddyPress |
| `inc/settings.php`, `inc/admin.php` | The Community screen |
| `inc/frame.php` | The page around the community: its own top bar, or the theme's header and footer |
| `inc/board.php` | Spaces, feeds, likes and pins, on bbPress |
| `inc/profiles.php` | Profiles, mentions and messages, on BuddyPress |
| `inc/signup.php`, `inc/accounts.php` | Joining, logging in, the account menu |
| `inc/library.php` | Members-only posts and pages |
| `inc/privacy.php` | Exporting and erasing personal data; likes of deleted accounts |
| `inc/course-spaces.php` | Who may open a course's space; runs without LifterLMS too, so they stay closed |
| `inc/lifterlms.php` | Course spaces and the Courses page, with LifterLMS |
| `inc/gravityforms.php` | The Join form and payments, with Gravity Forms |

Templates in `templates/bbpress` and `templates/buddypress` can be overridden from a theme's `buddy-ol-pal/bbpress/` and `buddy-ol-pal/buddypress/` folders. A theme's plain `bbpress/` and `buddypress/` folders are skipped: they are made for those plugins' own look.

## License

GPL-2.0-or-later.

## Credits

A plugin by Matt Medeiros. Check out [the WP Minute](https://thewpminute.com/) to listen to his podcast.
