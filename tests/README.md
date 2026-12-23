# Tests

These install the plugin on a new WordPress and use it in a real browser: the setup guide, joining, posting, the Library, LifterLMS, Gravity Forms, other themes, and deleting the plugin. GitHub runs them on every push and pull request.

## Run them

You need PHP 8.1 or newer, [WP-CLI](https://wp-cli.org/), Node, and MySQL or MariaDB with a user who may create databases.

```bash
npm install --prefix tests
(cd tests && npx playwright install chromium)
DB_USER=wp DB_PASSWORD=wp bash tests/run.sh
```

**They test the last commit, not your uncommitted changes.** To test something else, give `run.sh` a zip. The whole run takes about 10 minutes. Run one at a time: a busy computer makes pages slow enough to fail checks.

| Stage | What it covers |
| --- | --- |
| 1 | Installing on a new site, and the setup guide |
| 2 | Joining, posting, replies, likes, profiles, messages, and what visitors can't see |
| 3 | Settings, the Library's locks, the account menu block, new-post counts, personal data |
| 4 | LifterLMS: course spaces, and memberships as the paid level |
| 5 | Gravity Forms: the Join form and payments |
| 6 | Sites that already have a forum, other themes, plain addresses, deleting the plugin |
| `check` | WordPress.org's Plugin Check |

Stages 2 to 5 continue on the site stage 1 made, so run them in order.

## Settings

| Variable | What it does | Without it |
| --- | --- | --- |
| `ONLY` | Stages to run, such as `"1 2 3"` | All |
| `WP_VERSION` | WordPress version, such as `6.7` | Newest |
| `DB_USER`, `DB_PASSWORD`, `DB_HOST` | Database log-in | `wp`, `wp`, `localhost` |
| `PORT` | Port for the test site; stage 6 uses the next one | `8160` |
| `BOPAL_TESTS` | Folder for the sites, logs and `shots/`, the screenshots | `bopal-tests` in the temporary folder |
| `CHROME` | A Chrome to use instead of Playwright's | Playwright's |
| `GF_ZIPS` | Folder with `gravityforms.zip` and `gravityformsuserregistration.zip` | Stage 5 is skipped |

Gravity Forms is a paid plugin. Its zips don't belong in this repository, so GitHub skips stage 5. Run it yourself if you change `inc/gravityforms.php` or how people join.

## Try things by hand

`bash tests/site.sh NAME PORT ZIP` makes one site and leaves it running. Log in as `admin` with `admin-pass-local`. **Running it again with the same name starts over:** it deletes that site and empties its database, `bopal_NAME`.
