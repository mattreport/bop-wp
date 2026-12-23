=== Buddy Ol’ Pal ===
Contributors: mattreport
Tags: community, bbpress, buddypress, membership, forum
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turns bbPress and BuddyPress into one members-only community with spaces, a feed, profiles, messages and a library.

== Description ==

**This is an early alpha release.** Only use it on experimental projects, not on a live site or with real members. We're looking for contributors on [GitHub](https://github.com/mattreport/bop-wp).

Buddy Ol’ Pal joins bbPress and BuddyPress into one community that looks and works like a modern community app. Install it on a new WordPress site, answer four short questions, and your community is open.

* **Spaces and a feed.** Posts from every space in one feed, with replies, likes, pins, saved posts and search.
* **Profiles and people.** Photos, headlines, a member directory, @mentions, notifications and private messages.
* **A library.** Mark any post or page "Members" and it moves into the community's Library, locked for everyone else.
* **Simple joining.** Name, email, password, one confirmation email.
* **Made for phones.** A bottom tab bar, full-screen writing, and one tap between spaces.
* **Private by default.** Visitors, search engines, feeds and the REST API don't see posts or members.

The setup guide installs what's missing. bbPress and BuddyPress are required and free. Two more are optional:

* **LifterLMS** gives every course its own discussion, and memberships can unlock the Library.
* **Gravity Forms** with its User Registration add-on gives you your own Join form, with a paid level if you connect a payment add-on.

== Installation ==

1. Under Plugins → Add Plugin → Upload Plugin, choose the zip file, then activate it.
2. The setup guide opens. It installs bbPress and BuddyPress if they're missing.
3. Choose a name and colors, pick your first spaces, and decide who can join.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes. The community has its own top bar and doesn't use your theme's styles. If you prefer your theme's header and footer around it, choose that under Community. The rest of your site stays as it is.

= I already use bbPress. What happens to my forums? =

They become spaces and keep their posts and addresses. Everyone has to log in to read them.

= What happens if I deactivate the plugin? =

Spaces, posts, profiles and messages stay in bbPress and BuddyPress. Posts and pages you marked for members become public, because this plugin is what locks them. Set them to Private or Draft first.

= Are uploaded files private? =

No. Someone with a file's direct address can open it, even if the post it's in is locked.

= Can I change the templates? =

Yes. Copy a file from the plugin's templates/bbpress folder to buddy-ol-pal/bbpress in your theme, or from templates/buddypress to buddy-ol-pal/buddypress.

== Credits ==

A plugin by Matt Medeiros. Check out [the WP Minute](https://thewpminute.com/) to listen to his podcast.

== Changelog ==

= 0.1.3 =
* Fixes the account menu block, which was missing from the editor before WordPress 7.0.
* Counting new posts stays quick in large communities. Posts older than 30 days no longer count as new.
* Adds likes, levels and spaces to WordPress's personal data export and erase tools, and suggested privacy policy text.
* Opening a post now clears all its notifications. A reply's stayed unread unless you clicked that one.
* Removes a member's likes when their account is deleted.
* Adds a setting to delete everything the plugin stored when you delete the plugin.
* Supports right-to-left languages and reduced motion.
* The Community menu now sits below WordPress's own menu items.

= 0.1.2 =
* Fixes broken member photos in private messages on slow connections. Initials show instead.

= 0.1.1 =
* Fixes community pages that could slide sideways on phones.

= 0.1.0 =
* First release.
