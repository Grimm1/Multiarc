# Processing Additional Languages

MultiArc uses the WordPress `multiarc` text domain. Translations are stored in `languages/` as GNU gettext PO source files and compiled MO files.

## Existing Localizations

The repository currently includes source translations for:

- German: `languages/multiarc-de_DE.po`
- Spanish: `languages/multiarc-es_ES.po`
- French: `languages/multiarc-fr_FR.po`
- Italian: `languages/multiarc-it_IT.po`

Each locale must use its WordPress locale name, such as `pt_BR`, `nl_NL`, or `ja`.

## Generate the POT Template

Run this command from the plugin directory when translatable strings have changed:

```text
wp i18n make-pot . languages/multiarc.pot --domain=multiarc --exclude=node_modules,assets,vendor,tests
```

`generate-pot.php` is an optional helper script that invokes a local `wp-cli.phar` file. It is not required when WP-CLI is installed globally.

Review the generated POT before distributing it. The template header should use UTF-8 and `X-Domain: multiarc` or an equivalent text-domain header.

## Create a New Translation

1. Copy `languages/multiarc.pot` to `languages/multiarc-<locale>.po`.
   - Use `languages/multiarc-fr_FR.po` as an example.
2. Set `Language` in the PO header to the locale, for example `pt_BR`.
3. Set `X-Domain` to `multiarc`.
4. Translate each `msgid` by filling in its `msgstr`.
5. Compile the PO file into MO format.

With WP-CLI:

```text
wp i18n make-mo languages
```

The result should include a file named `languages/multiarc-<locale>.mo`.

Poedit, gettext tools, and other translation editors can also produce the MO file. Most editor workflows provide an option such as **Compile to MO**.

## Update an Existing Translation

1. Regenerate `languages/multiarc.pot`.
2. Merge the new template with the existing locale PO file:

```text
msgmerge --update languages/multiarc-fr_FR.po languages/multiarc.pot
```

The equivalent operation is usually **Update from POT** in Poedit.
3. Translate newly added or changed strings.
4. Remove obsolete entries only after confirming they are no longer referenced.
5. Compile the updated PO file to MO.

Do not hand-edit the POT or MO files unless the translation tool is unavailable.

## Add the Locale to a Release

Include all of these files in the plugin package:

```text
languages/multiarc.pot
languages/multiarc-<locale>.po
languages/multiarc-<locale>.mo
```

WordPress loads the text domain as `multiarc` during `plugins_loaded`. Make sure filenames use the exact locale that WordPress uses for the site. For example, `languages/multiarc-de_DE.mo` is used for a German site configured as `de_DE`.

## Translation Guidelines

- Preserve placeholders exactly, including `%d`, `%1$s`, and HTML tags.
- Keep gettext comments and source references when using merge tools.
- Translate visible labels and server-facing messages, not PHP variable names or URLs.
- Use a consistent term for RCON, monitor preset, gametype, and server.
- Test translation files on a WordPress site configured with that locale.
- Verify escaped strings such as JavaScript labels and HTML attributes still contain valid markup.

## Quality Checks

Before releasing a locale:

1. Compile the PO file successfully.
2. Open the WordPress admin pages and frontend shortcodes under the target locale.
3. Check the server form, RCON console, CSS editor, validation messages, and uninstall prompts.
4. Confirm there are no raw gettext template strings such as `msgid` text being shown in the UI.
5. Recompile after any final source or translation changes.
