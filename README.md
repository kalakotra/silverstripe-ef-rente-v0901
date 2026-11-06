# V0901 – Beitragserstattung bei Aufenthalt im Ausland

Form module for the e-formulare.de PDF filler (`kalakotra/pdf-editor`).
Fills DRV form **V0901** *Antrag auf Beitragserstattung bei Aufenthalt im Ausland / Claim for refund of
contributions for persons residing outside Germany* (V0901-00, Version 20021 - ENG, 14 pages, 233 widgets)
and stamps the claimant's signature.

Requires the pdf-editor app base classes (`app\forms\basemodel\*`, `app\models\FormSubmission`).

## Installation

pdf-editor `composer.json`:

```json
"repositories": [
    { "type": "git", "url": "https://github.com/kalakotra/silverstripe-ef-rente-v0901" }
],
"require": {
    "kalakotra/silverstripe-ef-rente-v0901": "^1.0"
}
```

```bash
composer update kalakotra/silverstripe-ef-rente-v0901
vendor/bin/sake db:build --flush
```

`db:build` is mandatory: `DBClassName` is an enum, without it the new steps load as the base `MultiFormStep`
("Please define at least one $next_steps").

## CMS setup (PDFMultiFormPage)

| Tab | Setting |
|---|---|
| PDF | `PDF File` (slot `PDFFile`) = original **V0901_englisch.pdf** (fillable, German/English, from deutsche-rentenversicherung.de) |
| Form | `Form Class Name` = **Beitragserstattung bei Aufenthalt im Ausland (V0901)** |
| Customising | `SignaturePositionX/Y` – leave empty; module default is X 76 mm / Y 254 mm on the last page |

Single document: no further PDF slots are used. `Custom Field Mapping` is not needed.

## Flow

| Step | V0901 | Branching |
|---|---|---|
| 1 | Ziffer 1 – Antragsart, Versicherungsnummer, Kennzeichen | |
| 2 | Ziffer 2 – versicherte Person, Ausreise, letzte Adresse in Deutschland | survivor claim → 3, otherwise → 5 |
| 3 | Ziffer 3 – Hinterbliebene (Antragsteller) | only Ziffer 1.2 |
| 4 | Ziffer 3.1 – weitere Hinterbliebene (3.1.1, 3.1.2) | only Ziffer 1.2 |
| 5 | Ziffer 4 – Antragstellung durch Vertreter | |
| 6 | Ziffer 5.1 – Versicherungsverlauf | issued + complete → 8 ("weiter bei Ziffer 6"), otherwise → 7 |
| 7 | Ziffer 5.2–5.4 – fehlende Zeiten (max. 5), freiwillige Beiträge, Kindererziehung (V0800 notice) | |
| 8 | Ziffer 6.1–6.2 – Versicherung / Aufenthalt im Ausland (2 entries each) | |
| 9 | Ziffer 6.3–6.4 – aktuelle Versicherung im Ausland | |
| 10 | Ziffer 7, 8 – Ehescheidung, bisherige Leistungen | survivor claim → 11, otherwise → 12 |
| 11 | Ziffer 9 – Tod der versicherten Person | only Ziffer 1.2 |
| 12 | Ziffer 11 – Zahlungsweg (IBAN/BIC check digits validated) | |
| 13 | Ziffer 10 Erklärung, Ziffer 12 notice, Ziffer 13 Anlagen, Ort | |
| Preview | E-Mail, Unterschrift, AGB | |

Not filled on purpose: Ziffer 6.5 (seal of a foreign insurer) and Ziffer 12 (`AW_P_DATEN_1..4`,
`VERS_DATEN_SONST_1`, official confirmation of personal data). Step 13 tells the claimant to have the printed
form stamped by an official agency before sending it.

## How it works

- **`Submission::$field_mapping`** – `'PDF field' => 'DbField'` or `'PDF field' => 'Method:DbField:Arg'`.
- **`Submission::$state_map`** – checkboxes are button groups with named on-states on *one* PDF field,
  resolved by `StateValue:DbField:PdfField`. PDF quirks: `AW_ANTRAGSART_1` survivor state and the `"nein "` state
  of `AW_VV_1`/`AW_VV_2` end with a space; `Q_PAF_Vers_Geschlecht` is capitalised (`Männlich`), the survivor
  genders are lowercase; `AW_EIGENSCHAFT_1` has `Bevollmächtigter`.
- **`Submission::$field_conditions`** – declarative dependency rules mirrored by display-logic. Used to (1) clear
  hidden values when a step is saved, (2) validate `conditional_required` fields only while visible, (3) clean the
  record in `onBeforeWrite()` (incl. whole-step gates for the survivor steps and 5.2–5.4).
- **`Form::getActiveSteps()`** – submission and preview only use steps on the current path.
- **Fixed 10 pt font** in every text field: each step field has a max length matching its printed box
  (single line ≈ 30 characters, multiline boxes 2–5 lines).
- `LeadingBreak` – `VERS_LASTADR_1`, `BANK_1`, `BANK_2` and `KONTO_ANSCHRIFT_1` overlap the row above in the PDF;
  a leading line break moves the value into the visible part of the box.
- `PostalCity` – "Postleitzahl, Wohnort" is one PDF field. `IbanDigits` – `IBAN_1` has `DE` pre-printed.
- **Fonts**: pdftk drops ž, ć, č, đ, š in its own appearance generation, so `fonts/LiberationSans-Regular.ttf`
  (SIL OFL 1.1) is passed as `replacement_font`. If pdftk rejects it, values are transliterated to ASCII.
- Dates are 8-char comb fields → `DateFormating:Field:dmY`; Versicherungsnummer/Kennzeichen/BIC → `Compact`.
- Signature: hidden textarea filled by jSignature, validated server-side in `Form_Preview::validateStep()`,
  stamped on the last page next to "Unterschrift der antragstellenden Person".

## Translations

`lang/*.yml`: ar, bg, bs, cs, de, en, es, fr, it, pl, ro, ru, tr, uk. Every label is a literal
`_t(__CLASS__ . '.Field', 'German default')`; options use `<StepClass>.<Field>.<value>`, empty option
`DEFAULT_SELECT`. Official German terms (Versicherungsverlauf, Versorgungsausgleich, Vormund, Betreuer …) are
kept in parentheses where the DRV expects them.

## License

BSD-3-Clause, see [LICENSE](LICENSE). `fonts/LiberationSans-Regular.ttf`: SIL Open Font License 1.1
(`fonts/LICENSE-LiberationSans.txt`).
