# Automatio for Krayin CRM

Ask an AI agent beside a lead or a person. It opens real web pages, answers with the addresses it used, and you keep the answer as a note on the record.

![An answer beside a lead](docs/answer.png)

- **Ask a question**: `What does this company sell, and where are its offices?` The button "Add the company" puts the name and the place of the company into the question.
- **Check a text**: paste a text, and the agent says which statements public sources confirm.
- **Read a page**: get the text of a public page.
- **Save as a note**: the answer becomes a normal Krayin note, with its sources.

## Install

In the folder of Krayin (2.1.5 or newer, PHP 8.2 or newer):

```
composer require automatio/krayin
php artisan optimize:clear
```

1. Make a key at [automatio.ai](https://automatio.ai/integrations?tab=api-keys): tick "Agent runs", limit it to "Web & SEO" and "Browser", and set a spend budget. An account is free to start with 1,000 credits, no card. Paid plans start at $18 a month ([prices](https://automatio.ai/pricing)).
2. In Krayin open **Settings > Automatio**, paste the key and press "Check and save". The check is free.
3. Open a lead or a person, open **Ask Automatio** and ask. A question takes a few minutes, and the panel shows the credits it used.

![A saved note](docs/note.png)

## Who may use it

Roles with all rights can use it at once. For other roles there are two rights: "Automatio: ask beside a record" and "Automatio: API key". A user who sees only own leads in Krayin can ask only beside those, and saving a note needs Krayin's own right to create activities.

## What is sent

Only what a person writes in the panel goes to Automatio, never the record itself. Names, mail addresses and phone numbers of persons are not added by the button. The key is stored encrypted in Krayin's database and is never sent to the browser. See [privacy](https://automatio.ai/privacy).

The answer is written by an AI agent. Check it before you use it.

## Remove

`composer remove automatio/krayin`. Before that, "Remove the key" under Settings > Automatio deletes the key. Notes stay.

## Work on it

`tests/browser.mjs` works the package in a real Krayin in a real browser, with `tests/demo.php` for made-up records and `tests/fake-api.mjs` in place of Automatio. See `.github/workflows/ci.yml` for the steps.

Help: support@automatio.ai or an [issue](https://github.com/automatio-co/krayin-automatio/issues). Licence: MIT. Automatio OÜ, Tallinn, Estonia.
