# TimerNotesBundle

A [Kimai](https://www.kimai.org) plugin to write the details of what you are doing while the timer runs, not only
when you start it, and to move on to the next task in one step. In the toolbar of every page, the running time gets
an element of its own (in Kimai it is part of the stop button, so a click on the time stops the timer), and three
buttons follow the stop button:

- **Note** (speech bubble): a quick box to add a timestamped note to the description;
- **Edit** (Kimai's edit icon): Kimai's full edit dialog of the running entry (begin, customer, project, activity,
  description, tags...). Saved with an empty end, the timer keeps running;
- **Next** (step forward): stop the timer and start a new entry, in one step. It sits next to Kimai's *Recent
  activities* button, which restarts one of your recent entries in the same way.

## Next

The next button opens Kimai's form for a new entry while the timer runs (Kimai shows its start button only when no
timer runs). Saving the new entry starts its timer and stops the running one, which ends exactly when the new one
begins: when you opened the form, or the begin you typed. Without the plugin, Kimai would stop it at the moment you
saved, so the two entries would overlap.

The button appears only with Kimai's default of one running entry per user (`timesheet.active_entries.hard_limit: 1`),
where starting a timer stops the running one. The plugin applies the same end time whenever a new running entry
stops the previous one, wherever it is started (form, API, mobile app); with more running entries allowed, nothing
changes.

## Notes

The note button opens a small box with the description of the running entry and a new line that already starts
with the current time:

```
Homepage layout
10:12 hero section, two variants
10:47 feedback from Anna: smaller logo
11:05 ▌
```

Type the note and press **Enter**: the line is appended to the description and the timer keeps running.

- **Shift+Enter** starts another line, **Esc** or *Cancel* closes the box without saving.
- The time alone, with nothing typed after it, is not saved.
- The whole description can be edited in the box, e.g. to fix a typo in an earlier note.
- A click elsewhere closes the box, unless a note has been typed (so it is not lost).
- The lists reload after saving, and the description shows one note per line.

![The note box under the running timer](screenshots/note-box.webp)

## Edit

The edit button opens the same dialog as *Edit* on the entry's row in *My times*, without looking for the row.
Leave the end empty to keep the timer running; fill it in to stop the timer at that time.

![Kimai's edit dialog of the running entry](screenshots/edit-dialog.webp)

Without the plugin, a running entry can only be edited from its row in *My times*: the toolbar has the stop button
only.

## Requirements

Kimai 2. Tested with 2.69.0. The buttons appear for users who may edit their own timesheets
(`edit_own_timesheet`); the next button also needs `create_own_timesheet`.

## Installation

The plugin directory must be called `TimerNotesBundle`:

```sh
cd /path/to/kimai/var/plugins
git clone https://github.com/6801318d8d/TimerNotesBundle.git
cd /path/to/kimai
bin/console kimai:reload --env=prod
```

With the official Docker image (replace `kimai` with the name of your container):

```sh
git clone https://github.com/6801318d8d/TimerNotesBundle.git
docker cp TimerNotesBundle kimai:/opt/kimai/var/plugins/
docker exec kimai chown -R www-data:www-data /opt/kimai/var/plugins/TimerNotesBundle
docker exec -u www-data kimai /opt/kimai/bin/console kimai:reload --env=prod
```

Run `kimai:reload` as `www-data`: run as root, it leaves cache files that the web server cannot write, and the API
answers with errors.

Mount `/opt/kimai/var/plugins` on a volume, otherwise the plugin is lost when the container is recreated.

To update it, run `git pull` in the plugin directory (or copy the new version over it) and run `kimai:reload`
again. To remove it, delete the `TimerNotesBundle` directory and run `kimai:reload` again.

## How it works

Through `ThemeEvent::STYLESHEET` and `ThemeEvent::JAVASCRIPT` the plugin adds a small style and script to every
page of a logged-in user. The script adds the buttons to the toolbar's timer menu (Kimai shows and hides them with
the running timer) and reads the running entry from `GET /api/timesheets/active` when one is clicked. The note box
saves the description with `PATCH /api/timesheets/{id}`; these API calls use the session of the page, as Kimai's
own frontend does, so no API token is needed. After saving it triggers Kimai's `kimai.timesheetUpdate` event, which
reloads the lists. The edit button opens `/timesheet/{id}/edit` with Kimai's own modal plugin, which then works as
for any other entry; the next button opens `/timesheet/create` the same way. The running time is moved, not
copied, so Kimai keeps updating it. On the server, a listener of `TimesheetStopPreEvent` sets the end of an entry
that a new running entry stops to the begin of the new one.

Times are those of the browser's clock (`HH:MM`). The description is stored as plain text, one note per line; Kimai
keeps the line breaks in its views, with or without Markdown enabled for descriptions.

The labels are translated (English and Italian; the buttons use Kimai's own translations). Nothing else is stored
by the plugin.

It hooks into Kimai's frontend (toolbar markup and JavaScript plugins), which is not a public API: a future Kimai
version may break it. In that case the buttons do not appear or the browser console shows an error; remove the
plugin and please open an issue.

## Changes

- 1.2.1: listed among the installed plugins (System > Plugins, `bin/console kimai:plugins`, `/api/plugins`):
  Kimai loaded it but did not list it.
- 1.2.0: next button (stop the timer and start a new entry in one step; the stopped entry ends when the new one
  begins); the running time in an element of its own, out of the stop button.
- 1.1.0: edit button (Kimai's full edit dialog of the running entry); the note button shows a speech bubble
  instead of a pen.
- 1.0.0: note button.

## License

MIT
