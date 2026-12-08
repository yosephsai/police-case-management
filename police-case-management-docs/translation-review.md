# Translation Review Guide (Afaan Oromoo and Amharic)

## Status

Every interface string now passes through Laravel's `__()` helper and has an entry in `lang/om.json` and `lang/am.json`. The first 62 entries (navigation, login, dashboard) were written earlier. **All other entries, about 535 per language, are machine-drafted (2026-12-08) and need review by a fluent speaker** before anyone calls the translations finished. The same applies to `lang/{om,am}/validation.php` and `lang/{om,am}/passwords.php`.

To see only the drafted entries:

```bash
git diff 947b701 -- lang/om.json lang/am.json
```

## How to review (no programming needed)

1. Open `lang/om.json` or `lang/am.json`. Each line is `"English text": "translation"`.
2. Change only the text on the right-hand side. Never change the English key on the left.
3. Keep every placeholder exactly as written: `:name`, `:count`, `:status`, `:date`, `:number`, `:size`, `:max`, `:current`, `:last`, `:id`, `:permission`. You may move a placeholder within the sentence.
4. Run `php artisan test --filter=TranslationCoverageTest`. It fails if a string is missing or a placeholder was changed.

## Terms to check first

These carry police or legal meaning. Confirm them with the assignment provider:

| English | Draft Afaan Oromoo | Draft Amharic |
|---|---|---|
| Complaint | Komii | አቤቱታ |
| Case | Dhimma | ጉዳይ |
| Evidence / chain of custody | Ragaa / sansalata eegumsa | ማስረጃ / የጥበቃ ሰንሰለት |
| Lead Investigator / Lead Detective | Qorataa Hogganaa | መሪ መርማሪ |
| Assistant Investigator | Qorataa Gargaaraa | ረዳት መርማሪ |
| Investigation Supervisor | To'ataa Qorannoo | የምርመራ ተቆጣጣሪ |
| Station Commander | Ajajaa Buufataa | የጣቢያ አዛዥ |
| Submitted to Prosecutor | Abbaa Alangaatti Dhiyaate | ለዐቃቤ ሕግ ቀርቧል |
| Pending Court Proceedings | Adeemsa Mana Murtii Eegaa Jira | የፍርድ ቤት ሂደት በመጠባበቅ ላይ |
| Further Investigation Required | Qorannoo Dabalataa Barbaachisa | ተጨማሪ ምርመራ ያስፈልጋል |
| Concluded | Xumurame | ተጠናቋል |
| Victim / Suspect / Witness | Miidhamaa / Shakkamaa / Ragaa Ba'aa | ተጎጂ / ተጠርጣሪ / ምስክር |

## What stays in English

- Stored records: audit-log details, status-history notes and generated case titles are saved once, in English, so the record does not change with the viewer's language.
- CSV export column headers, so exported files keep a stable format.
- Case and complaint reference numbers, and data entered by staff.

## Adding new interface text

Wrap it in `__('...')` (Blade: `{{ __('...') }}`) and add the same key to both JSON files. `TranslationCoverageTest` lists any you missed. Strings used by `public/js/app.js` belong in `resources/views/partials/js-translations.blade.php` and are read with `t('...')`.
