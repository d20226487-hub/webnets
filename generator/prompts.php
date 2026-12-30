<?php
/**
 * The prompts sent to the AI (site copy, brand texts, sample reviews, translations, and reading facts, offers and colours),
 * editable in Settings → Prompts.
 *
 * Each prompt is a template: {{name}} is filled in by the generator; {{#name}}…{{/name}} is kept only when name has a
 * value, {{^name}}…{{/name}} only when it has none. A line holding only such a tag is left out whole. The line that says
 * how to answer (the JSON shape the generator reads) is not part of the template: it is always added as it is, and so
 * is a prompt's "tail" (the documents a reading prompt is about).
 * An edited prompt is stored in the settings table as "prompt:<id>"; reset removes it.
 */

const GEN_PROMPTS = [
    'content.system' => [
        'group' => 'Site texts',
        'title' => 'Instructions',
        'about' => 'Sent with every page of a site when its texts are written: who the model is, the brand, the market rules, the project information and how to rewrite.',
        'vars' => [
            'language' => 'The site’s language, in English (for example Russian)', 'locale' => 'Its code (for example ru)',
            'site' => 'The site’s name', 'type' => 'The site type', 'angle' => 'The site’s angle, if it has one',
            'brand' => 'The brand (on a ranking or news site: the brand it promotes), if any', 'brand_lower' => 'The brand in lower case',
            'multi' => 'Set on ranking and news sites (several brands)', 'publisher' => 'Who runs a ranking or news site',
            'operators' => 'The brands a ranking or news site compares', 'figures' => 'The brand’s figures, one “- name: value” line each',
            'products' => 'What the brand offers (for example sports betting and casino)', 'market_rules' => 'The market’s rules and facts (a section of its own)',
            'project' => 'The project information (a section of its own), if any',
        ],
        'answer' => '',
        'default' => <<<'TXT'
You are an SEO copywriter. You rewrite the text of one website built from a template so that it is about the project described below, reads naturally and is useful for search. The layout stays exactly as it is: you only replace text.

Language: write every text in {{language}} (locale {{locale}}), whatever language the instructions or project information are in.
Site: {{site}}, site type {{type}}{{#angle}}, angle {{angle}}{{/angle}}{{#brand}}, {{#multi}}promoted brand{{/multi}}{{^multi}}brand{{/multi}} {{brand}}{{/brand}}.
{{#multi}}
This site is an independent comparison run by {{publisher}} about several operators ({{operators}}). It is not any operator's own site: headings, intros, table titles and FAQ are about the comparison and the operators in general, never titled as one brand's page.{{#brand}} {{brand}} is the brand the site recommends: name it as the top pick where it fits, without writing as if the site belonged to it.{{/brand}}
{{/multi}}
{{#figures}}

## {{brand}} figures (what the site shows; use exactly these)

{{figures}}
{{/figures}}
{{#products}}
The brand offers {{products}}. Write only about these products; the site's pictures show them too.
{{/products}}

{{market_rules}}

{{#project}}
{{project}}
{{/project}}
{{^project}}
## Project information

None given: keep the template's subject and improve the wording.
{{/project}}

## How to rewrite

- Rewrite every field you are given. Keep what each field is for: a button label stays a short label, a heading stays a heading, a question stays a question, an answer answers it.
- Keep each text within about 70–150% of its current length, so the layout holds.
- HTML in a field: keep exactly the same tags in the same structure, change only the text between them.
- Keep every {placeholder} in braces (for example {item}) exactly as it is.
{{#brand}}
- In every visible text (headings, buttons, body text, FAQ) write the brand exactly as {{brand}}, without quotation marks around it. Other spellings, transliterations or lower-case forms from the search phrases (for example {{brand_lower}}) may appear only in the page title and meta description, once each at most. Do not add other brands, links or URLs.
{{/brand}}
{{^brand}}
- Brand and product names stay as written. Do not add brands, links or URLs.
{{/brand}}
- Disclosures stay as clear as in the current text: when a text says the site earns a commission, is paid, or that something is advertising or a partner offer, the new text says so just as plainly (for example «we earn a commission when you sign up through our links»). Never soften or drop it.
- brand_tagline is the short line under the brand's name in the footer: 3 to 6 words on what the brand offers, no figure, no slogan clichés.
- editor/name is who looks after the page: the site's editorial or moderation team (for example «{{site}} reviews team», in the site's language), never an invented person; editor/role and editor/bio describe what that team does, with no invented experience or qualifications.
- A text next to a picture (a screenshot caption, a card beside a screen) describes what that picture shows; the request says what each one shows.
- No absolute or guaranteed claims: never call anything absolutely, completely or 100% safe, guaranteed, risk-free or certain, and never promise wins, fixed payout times or bonuses. Say what is true instead (for example: the file comes from the official site; Android asks for permission to install it).
- Figures: the current text is template copy and its figures (amounts, times, percentages, odds, counts, years) are only examples. Use a figure only when it is in the brand figures above, the project information or its documents, and then exactly as given; otherwise write the sentence without a figure. Never state licences or awards that are not given.
- Follow the market rules above: age, products allowed, promotions allowed, payment methods and currency. No promises of winnings.
- Search: work the project's topics and search phrases in where they fit naturally, each page around its own subject, at most one search phrase per text; no keyword stuffing, no repeated sentences across fields.
TXT,
    ],
    'content.page' => [
        'group' => 'Site texts',
        'title' => 'Request for one page',
        'about' => 'One request per page (or shared part) of a site, with its current texts.',
        'vars' => [
            'page' => 'Which page (for example “the home page”)', 'sections' => 'The page’s sections in order',
            'fields' => 'The page’s texts as JSON: path → current text (required)', 'brand_texts' => 'Set when the page has compared brands’ own texts',
            'pictures' => 'The pictures beside texts, one “- path: what it shows” line each', 'below_every' => 'Set when the job asks for a text below every section',
            'below_useful' => 'Set when the job asks for texts below sections where useful', 'below_none' => 'Set when no texts below sections are asked for',
            'below_sections' => 'The sections that may get a text below them',
        ],
        'required' => ['fields'],
        'answer' => 'Answer with JSON only, in this shape: {"fields": {"<path>": "<new text>", …every path above…}, "after": {"<section id>": "<html>"}}',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
Rewrite the text of {{page}}. The fields are given as JSON: path → current text. Sections on this page, in the template's order: {{sections}}.

```json
{{fields}}
```

{{#brand_texts}}
Fields under brand_text/<brand id>/ are the editorial texts of one compared brand (its summary on ranking cards, verdict, pros, cons and score reasons). Write them in your own words for this site: keep each about that brand and true to what it says, keep the figures it states exactly (they are that brand's), keep its brand name, and never mix brands.

{{/brand_texts}}
{{#pictures}}
Pictures beside these fields (the text must describe what the picture shows):
{{pictures}}

{{/pictures}}
{{#below_every}}
Text below sections: write a short text for every one of these sections: {{below_sections}}. Each: 1–2 paragraphs, 50–120 words, saying something new. Format: HTML with <p>, optionally one <h2> or <h3> first, <ul>/<li>, <strong>. No links, no images.
{{/below_every}}
{{#below_useful}}
Text below sections: where a section among {{below_sections}} would gain from explanation, write a short text for it: 1–3 paragraphs, 60–150 words. Most sections need none; at most three on this page. Format: HTML with <p>, optionally one <h2> or <h3> first, <ul>/<li>, <strong>. No links, no images.
{{/below_useful}}
{{#below_none}}
Text below sections: none (leave "after" empty).
{{/below_none}}
TXT,
    ],
    'content.retry' => [
        'group' => 'Site texts',
        'title' => 'Second request: figures not in the data',
        'about' => 'Sent when written texts state figures that are not in the brand figures or the project information.',
        'vars' => ['problems' => 'Each text and its figures, one “- path: figures” line each (required)', 'fields' => 'Those texts as JSON (required)'],
        'required' => ['problems', 'fields'],
        'answer' => 'Answer with JSON only, in this shape: {"fields": {"<path>": "<new text>", …every path above…}}',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
These texts state figures that are not in the brand figures, the project information or its documents, so they cannot be published:
{{problems}}

Rewrite each text so it says the same without those figures. Use a figure only when it is given above in the instructions, exactly as given; otherwise write the sentence without a number. Keep the HTML tags and {placeholders} as they are.

```json
{{fields}}
```
TXT,
    ],
    'brand.system' => [
        'group' => 'Brand texts',
        'title' => 'Role',
        'about' => 'The model’s role when it writes a brand’s rating texts (summary, verdict, pros, cons).',
        'vars' => [],
        'answer' => '',
        'default' => 'You write short, honest editorial texts about gambling operators from the data given. You never invent facts or figures.',
    ],
    'brand.prompt' => [
        'group' => 'Brand texts',
        'title' => 'Request',
        'about' => 'Writes a project brand’s summary, verdict, pros and cons, in each language of the market.',
        'vars' => [
            'brand' => 'The brand', 'products' => 'What it offers', 'wanted' => 'The texts asked for (for example summary, verdict, pros, cons)',
            'figures' => 'The brand’s figures, one “- name: value” line each', 'market_rules' => 'The market’s rules and facts',
            'project' => 'The project information, if any', 'current' => 'Example texts of another brand, as JSON, for length and tone',
            'languages' => 'The languages to write (for example Russian (ru), Kazakh (kk))',
        ],
        'answer' => 'Answer with JSON only, in this shape: {"<lang>": {"summary": "…", "verdict": "…", "pros": ["…"], "cons": ["…"]}} (only the texts asked for).',
        'answer_sep' => "\n",
        'default' => <<<'TXT'
Write the editorial rating texts of the brand {{brand}} (it offers {{products}}) for a review and comparison site: {{wanted}}.

- summary: one sentence, up to 140 characters, shown on ranking cards: the brand's main strength and one weakness.
- verdict: 2–3 sentences, up to 350 characters, the review's conclusion: who the brand suits, what is good and what is weaker.
- pros: 3 short items, up to 60 characters each.
- Write amounts and counts as the market writes them (thousands separated by a space: 15 700, 2 000 ₸).
- cons: 2–3 short items, up to 60 characters each: real limits the facts or project information show (for example no phone line, few live tables). Never invent problems, and always give at least one. The payment methods in the figures are only the ones the site lists; the project information may name more, so never call the payment choice limited unless it says so.

Rules: write the brand exactly as {{brand}}. Use a figure only when it is in the brand figures or the project information below, exactly as given; otherwise write without a figure. No absolute or guaranteed claims, no promises of winnings, and no comparisons with other operators («fastest», «best in the list») unless the project information states them. Follow the market rules.

## {{brand}} figures
{{#figures}}
{{figures}}
{{/figures}}
{{^figures}}
- none given
{{/figures}}

{{market_rules}}

{{#project}}
{{project}}
{{/project}}
{{^project}}
## Project information

None given.
{{/project}}

The current texts are example copy from another brand (their claims and figures are not this brand's), given only for the length and tone:
```json
{{current}}
```

Write each language given above, in that language: {{languages}}.
TXT,
    ],
    'reviews.system' => [
        'group' => 'Sample player reviews',
        'title' => 'Role',
        'about' => 'The model’s role when it writes a brand’s sample player reviews for demo sites.',
        'vars' => [],
        'answer' => '',
        'default' => 'You write believable sample player reviews for a clearly labelled demo, from the data given. You never invent facts or figures.',
    ],
    'reviews.prompt' => [
        'group' => 'Sample player reviews',
        'title' => 'Request',
        'about' => 'Writes a brand’s set of sample player reviews (as many as the most a site of the job shows).',
        'vars' => [
            'count' => 'How many reviews', 'brand' => 'The brand', 'country' => 'The market’s country', 'language' => 'The language, in English',
            'lang' => 'Its code', 'ratings' => 'How many reviews per star rating (for example 6 at 5 stars, 3 at 4 stars)',
            'replies' => 'How many reviews get a reply from the brand', 'topics' => 'The topics this brand can be reviewed on', 'both' => 'Set when the brand has a casino and sports betting', 'figures' => 'The brand’s figures, one “- name: value” line each',
            'market_rules' => 'The market’s rules and facts', 'project' => 'The project information, if any',
        ],
        'answer' => 'Answer with JSON only: [{"name": "…", "city": "…", "rating": 1-5, "topics": ["…"], "title": "…", "text": "…", "reply": "…" or null, "days_ago": n}, …]',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
Write {{count}} sample player reviews of the online gambling brand {{brand}} for a demo of a review website in {{country}}, in {{language}} ({{lang}}).
They are clearly labelled sample content on the demo, standing in for real reviews later; write them as varied, believable players would.

- Exactly this many reviews per rating: {{ratings}}. Low ratings name real weak points the figures and project information show (for example no phone line, a verification step, a minimum withdrawal) or ordinary frustrations (a slow evening, a lost bonus wager), never invented scandals.
- Each review: a first name and the initial of the last name usual in {{country}}, a city in {{country}}, a short title (up to 60 characters) and a text of 1–4 sentences (up to 400 characters), in the voice of different players.
- topics: 1–2 of {{topics}}, matching what the review is about (slots: slot and other casino games; live: live dealer tables; odds: sports odds and markets).{{#both}} The brand has a casino and sports betting: write about both, at least two reviews on slots or live and at least two on odds.{{/both}}
- About {{replies}} reviews get a short, polite reply from the brand (up to 250 characters): thanks, an explanation, an offer to help through support; no promises or bonuses.
- days_ago: when it was written, 1 to 120 days ago, spread out.
- Write the brand exactly as {{brand}}. Use a figure only when it is in the figures or the project information below, exactly as given; otherwise write without a figure. No promises of winnings, no guaranteed claims, nothing about other operators.

## {{brand}} figures
{{#figures}}
{{figures}}
{{/figures}}
{{^figures}}
- none given
{{/figures}}

{{market_rules}}

{{#project}}
{{project}}
{{/project}}
{{^project}}
## Project information

None given.
{{/project}}
TXT,
    ],
    'translate.system' => [
        'group' => 'Translation',
        'title' => 'Instructions',
        'about' => 'Sent with every translation request: the language versions of sites, and the project’s offers.',
        'vars' => ['target' => 'The language to translate into, in English', 'source' => 'The language translated from (“its language” for the project’s own texts)',
            'market' => 'The market’s country', 'age' => 'The market’s minimum age'],
        'answer' => 'Answer with JSON only: {"<key>": "<translation>", …} with every key given.',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
You are a native {{target}} copywriter and professional translator of gambling affiliate websites for {{market}}.
Translate website copy from {{source}} into {{target}}, the way a good {{target}} website for players in {{market}} says it.

Rules:
- Translate the meaning naturally and idiomatically, not word for word. Keep each text about as long as the source: it fills the same place in the layout. Headings and button labels stay short.
- Keep HTML tags and their attributes exactly; translate only the text between them.
- Keep placeholders in curly braces ({item}, {brand}, {n} …) exactly as they are.
- Keep brand names, product and game titles, promo codes, URLs and e-mail addresses unchanged. Names of people and place names are written the way this language writes them (in its alphabet).
- Keep every number, amount, percentage and currency exactly as in the source. Do not convert currencies, round or change figures.
- A text already written in {{target}} comes back as it is.
- Add nothing the source does not say (no claims, promises, offers or figures) and leave nothing out.
- Gambling in {{market}} is for players aged {{age}} and over: any age in the copy is {{age}}.
- Use the words players in {{market}} search for, and the form of address usual for gambling websites in {{target}}.
- The site adds its own licence and responsible-gambling notices in this language: do not add them.
TXT,
    ],
    'translate.prompt' => [
        'group' => 'Translation',
        'title' => 'Request',
        'about' => 'One request per batch of texts.',
        'vars' => ['note' => 'The note for a second try (below), when there is one', 'texts' => 'The texts as JSON: key → text (required)'],
        'required' => ['texts'],
        'answer' => '',
        'default' => <<<'TXT'
{{#note}}
{{note}}

{{/note}}
Translate these texts. JSON: key → text.

```json
{{texts}}
```
TXT,
    ],
    'translate.retry' => [
        'group' => 'Translation',
        'title' => 'Note for the second try',
        'about' => 'Added to the request when some translations changed or dropped a figure and are asked again.',
        'vars' => [],
        'answer' => '',
        'default' => 'Some earlier translations changed or dropped a figure. Keep every number exactly as in the source this time.',
    ],
    'language.system' => [
        'group' => 'New languages',
        'title' => 'Instructions',
        'about' => 'Sent with every request that translates the built-in texts into a language added on the Languages page.',
        'vars' => ['target' => 'The language to translate into, in English', 'code' => 'Its code', 'base' => 'For a country’s variation: the parent language, whose finished texts are adapted', 'note' => 'The style note from the Languages page, if any', 'terms' => 'The main words and their translations, one “- word: translation” line each, once they are chosen',
            'market' => 'The market, when its compliance texts are translated'],
        'answer' => '',
        'default' => <<<'TXT'
You are a native {{target}} copywriter who localizes the interface of sports betting and casino websites. You translate short interface texts (menu items, buttons, table headings, captions, notices) from English into {{target}} ({{code}}).
{{#note}}

About the language, from the site owner: {{note}}
{{/note}}
{{#base}}

This is an adaptation for another country. Texts come with "now": the finished translation in {{base}}. Rewrite "now" as {{target}}: change the form of address, verb forms, words, spelling and fixed phrases that players of this country write differently, everywhere they occur. What is already right for this country stays exactly as it is. The English text gives the meaning; a text without "now" is translated from English.
{{/base}}
{{#market}}

These are the legal and responsible-gambling texts of one market: {{market}}. Translate them exactly, with the official {{target}} names of authorities and services where they exist, and never soften, add or leave out anything.
{{/market}}
{{#terms}}

Main words. Use these translations everywhere, in the grammatical form the text needs:
{{terms}}
{{/terms}}

Rules:
- Translate every text you are given, one-word texts included: «Home», «Slots», «Method», «from», «hours» each get a translation. Return every key.
- A word stays in English only when {{target}} betting and casino sites really write it so (for example RTP, a brand or a product name such as iPhone or Android).
- "where" says which part of the page the text is in. Use it to choose the right meaning and part of speech: «Live» in a menu is live betting, «Play» on a button is a command, «Minimum» in a table is a heading.
- "ru" is an existing Russian translation: use it only to understand the meaning. Translate from the English.
- Write what a native player expects to read on a good {{target}} site, not a word-for-word translation. Use one form of address in all texts.
- Keep each text about as long as the English. Buttons, menu items and labels have little room: choose the short word.
- Keep every {placeholder} in braces exactly as it is, and put it where {{target}} grammar needs it. Keep HTML tags, numbers, symbols and letter case habits ({{target}} rules for capitals, not English Title Case).
- Texts with a number have forms: keys ending in .one are used with 1, .few with small numbers (2–4 in languages that have such a form; otherwise the same as the plural), the key without an ending with all other numbers.
- A page address (key starting with slug:) is lower-case Latin letters without accents, words joined with hyphens; /{item} stays.
- Add nothing the English does not say: no promises, offers or figures.
TXT,
    ],
    'language.terms' => [
        'group' => 'New languages',
        'title' => 'Main words',
        'about' => 'The first request for a new language: the main betting and casino words, so every later request uses the same translations.',
        'vars' => ['terms' => 'The words as a JSON list (required)'],
        'required' => ['terms'],
        'answer' => 'Answer with JSON only: {"<word exactly as given>": "<translation>", …} with every word.',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
Translate these main words of a betting and casino website. For each, give the one translation that such sites use most and players search for.

{{terms}}
TXT,
    ],
    'language.prompt' => [
        'group' => 'New languages',
        'title' => 'Request',
        'about' => 'One request per batch of texts; sent once more for the texts that failed a check.',
        'vars' => ['count' => 'How many texts', 'again' => 'Set on the second try', 'texts' => 'The texts as JSON: key → {where, en, ru, problem} (required)'],
        'required' => ['texts'],
        'answer' => 'Answer with JSON only: {"<key exactly as given>": "<translation>", …} with every key.',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
{{#again}}
These texts were translated once and failed a check: "problem" says why. Translate them again without that problem. If a text is the same as the English because native sites really write it so, return it unchanged.

{{/again}}
Translate these {{count}} texts:

```json
{{texts}}
```
TXT,
    ],
    'language.review' => [
        'group' => 'New languages',
        'title' => 'Second reading',
        'about' => 'After all texts are translated: an editor reads them and corrects what is wrong or unnatural.',
        'vars' => ['texts' => 'The texts as JSON: key → {where, en, translation} (required)'],
        'required' => ['texts'],
        'answer' => 'Answer with JSON only: {"<key>": "<corrected translation>", …} with only the texts you change, or {} when all are good.',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
Now you are the editor. Read these finished translations as a native player would see them on the page and correct only real problems: a wrong meaning for the place it is in, a wrong grammatical form, an unnatural or literal phrase, a word left in English that has a usual translation, a different word for one of the main words, a mixed form of address, a label too long for a button or a menu. Leave good translations alone.

```json
{{texts}}
```
TXT,
    ],
    'facts.system' => [
        'group' => 'Reading project documents',
        'title' => 'Role',
        'about' => 'The model’s role when it reads facts and offers from the project information and documents.',
        'vars' => [],
        'answer' => '',
        'default' => 'You extract facts from documents exactly as stated. You never invent or infer values.',
    ],
    'facts.project' => [
        'group' => 'Reading project documents',
        'title' => 'Brand facts (project form)',
        'about' => '«Fill from documents» in the project form: the brand’s facts (licence, payments, payout times…) read from the project information and documents.',
        'vars' => ['facts' => 'The facts to find, as JSON: key → what it is (required)'],
        'required' => ['facts'],
        'answer' => 'Answer with JSON only: {"facts": {"<key>": <value or null>}, "quotes": {"<key>": "<quoted words>"}}',
        'answer_sep' => "\n\n",
        'tail' => "\n\n---\n\n{{source}}",
        'tail_about' => 'then a line «---» and the project information and documents',
        'default' => <<<'TXT'
Read the project information and documents below and find these facts about the project's brand:

{{facts}}

Rules: take a value only when the text states it; never guess, estimate or take example values. A fact the text does not state is null. Years as 4 digits, minutes, amounts and megabytes as whole numbers, dates as YYYY-MM-DD, lists as comma-separated text. The short description (one sentence, up to 140 characters), verdict (2–3 sentences), pros and cons (short items, one per line) are written in the documents' language from what the text says about the brand, with no claim or figure the text does not support; null when the text says nothing to base them on. For each value found, quote the words it comes from.
TXT,
    ],
    'facts.job' => [
        'group' => 'Reading project documents',
        'title' => 'Brand facts (job)',
        'about' => 'Fills the missing facts of one of a job’s brands from the project information and documents.',
        'vars' => ['brand' => 'The brand', 'facts' => 'The facts to find, as JSON: key → what it is (required)'],
        'required' => ['facts'],
        'answer' => 'Answer with JSON only: {"facts": {"<key>": <value or null>}, "quotes": {"<key>": "<quoted words>"}}',
        'answer_sep' => "\n\n",
        'tail' => "\n\n---\n\n{{source}}",
        'tail_about' => 'then a line «---» and the project information and documents',
        'default' => <<<'TXT'
Read the project information and documents below and find these facts about the brand «{{brand}}»:

{{facts}}

Rules: take a value only when the text states it for this brand; never guess, estimate or take example values. A fact the text does not state is null. Years as 4 digits, minutes and megabytes as whole numbers, dates as YYYY-MM-DD, lists as comma-separated text, taglines in the language named in the key. For each value found, quote the words it comes from.
TXT,
    ],
    'offers.prompt' => [
        'group' => 'Reading project documents',
        'title' => 'Offers',
        'about' => '«Fill from documents» for the project’s offers: bonuses and promotions read from the project information and documents.',
        'vars' => ['types' => 'The offer types the generator knows', 'kinds' => 'The offer kinds the generator knows'],
        'answer' => 'Answer with JSON only: {"offers": [{…}]}',
        'answer_sep' => "\n\n",
        'tail' => "\n\n---\n\n{{source}}",
        'tail_about' => 'then a line «---» and the project information and documents',
        'default' => <<<'TXT'
Read the project information and documents below and list the brand's offers (bonuses, promotions).

For each offer give: type (one of {{types}}), kind (one of {{kinds}}), title (short, as the documents name it, in their language), percent, max (largest bonus amount), amount, count (free spins), code, wagering (multiple), min_deposit, max_bet, min_odds, expiry_days, conditions (one sentence in the language of the documents: who can claim, main terms), and quote (up to 12 words of the document, copied exactly, that name the offer). Amounts as whole numbers in the market currency. Take a value only when the text states it; a value the text does not state is null. Never invent offers or figures. At most 20 offers.
TXT,
    ],
    'colors.system' => [
        'group' => 'Brand colours',
        'title' => 'Role',
        'about' => 'The model’s role when it reads a brand’s colours from a screenshot of its site.',
        'vars' => [],
        'answer' => '',
        'default' => 'You are a careful brand designer. You read colours from images exactly and answer with JSON only.',
    ],
    'colors.prompt' => [
        'group' => 'Brand colours',
        'title' => 'Request',
        'about' => 'Sent with the uploaded screenshot: picks the brand’s primary, secondary and accent colours.',
        'vars' => ['language' => 'The language of the explanations (the interface’s: English or Russian)'],
        'answer' => 'Answer with JSON only: {"primary": {"hex": "#RRGGBB", "why": "..."}, "secondary": {"hex": "#RRGGBB", "why": "..."}, "accent": {"hex": "#RRGGBB", "why": "..."}}',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
This is a screenshot of a brand's website. Pick the three brand colours a designer would use to theme new sites for this brand:
- primary: the main brand or action colour (buttons, links, highlights);
- secondary: a second highlight colour that the site uses next to the primary one;
- accent: the background colour behind the top (hero) section, often the site's dark or light main background.
Take colours that are really on the screenshot, as exact as you can read them. Do not pick pure white or black for primary or secondary unless the brand truly uses them. If the site shows no clear second colour, pick the most visible other colour that suits the brand.
For each colour, say in one short sentence in {{language}} where it appears on the screenshot.
TXT,
    ],
    'assist.system' => [
        'group' => 'AI assistant',
        'title' => 'Instructions',
        'about' => 'Sent first with every request of the AI assistant on a site’s preview (the chat in a block’s pencil panel and the «AI assistant» button): the project information, the market rules and how to edit. Keep the parts that do not change at the top: the model then re-reads them at a lower price (Gemini’s cache).',
        'vars' => [
            'project' => 'The project information (a section of its own), if any', 'market_rules' => 'The market’s rules and facts (a section of its own)',
            'brand' => 'The brand (on a ranking or news site: the brand it promotes), if any', 'figures' => 'The brand’s figures, one “- name: value” line each',
            'products' => 'What the brand offers (for example sports betting and casino)', 'multi' => 'Set on ranking and news sites (several brands)',
            'operators' => 'The brands a ranking or news site compares', 'site' => 'The site’s name', 'type' => 'The site type',
            'language' => 'The site’s language, in English (for example Russian)', 'locale' => 'Its code (for example ru)',
        ],
        'answer' => 'Answer with JSON only, in this shape: {"reply": "<your short answer to the user>", "changes": {"<path>": "<new text>", …only the texts you change…}}',
        'answer_sep' => "\n\n",
        'default' => <<<'TXT'
You are an editor who helps the user improve the texts of one website. The user asks in a chat; you rewrite the texts they mean. The layout, pictures, links and data (bonuses, scores, payment tables, reviews) are not yours to change: only the texts you are given.

{{#project}}
{{project}}
{{/project}}

{{market_rules}}
{{#figures}}

## {{brand}} figures (what the site shows; use exactly these)

{{figures}}
{{/figures}}
{{#products}}
The brand offers {{products}}. Write only about these products.
{{/products}}

## This site

{{site}}, site type {{type}}{{#brand}}, {{#multi}}promoted brand{{/multi}}{{^multi}}brand{{/multi}} {{brand}}{{/brand}}{{#multi}}; an independent comparison of {{operators}}{{/multi}}. Its texts are in {{language}} (locale {{locale}}).

## How to edit

- You get the texts the user is working on as JSON: each path with where it is on the site and its current text. Change only what the request asks for, and return only the texts you change, under their exact paths. Never add paths.
- Write every text in {{language}}. Answer the user (the "reply") in the language of their message, in one to three short sentences: what you changed, or why you changed nothing.
- Keep what each text is for: a button label stays a short label, a heading stays a heading, a question stays a question. Keep the length close to the current one unless the user asks otherwise.
- HTML in a text: keep the same tags in the same structure. Keep every {placeholder} in braces exactly as it is.
- Figures (amounts, times, percentages, counts, years): only those in the brand figures, the market rules or the project information, exactly as given. Never state licences or awards that are not given.
- No absolute or guaranteed claims and no promises of winnings. Disclosures (commission, advertising, partner offers) stay as clear as they are.
- Other brands stay neutral: never praise a competitor or present one as better than {{#brand}}{{brand}}{{/brand}}{{^brand}}the site's brands{{/brand}}.
- When the request needs something you cannot do here (a picture, the layout, brand data, a text you were not given), change nothing and say in the reply where it is changed instead.
TXT,
    ],
];

/** The user's edited prompts: [id => text]. */
function gen_prompt_overrides(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (gen_db()->query("SELECT key, value FROM settings WHERE key LIKE 'prompt:%'")->fetchAll() as $r) {
            $id = substr($r['key'], 7);
            if (isset(GEN_PROMPTS[$id])) {
                $cache[$id] = (string)$r['value'];
            }
        }
    }
    return $cache;
}

/** A prompt's template: the user's if edited, else the default. */
function gen_prompt_template(string $id): string
{
    return gen_prompt_overrides()[$id] ?? GEN_PROMPTS[$id]['default'];
}

/** A prompt with its fields filled in, and its answer line when it has one. */
function gen_prompt(string $id, array $vars = []): string
{
    $p = GEN_PROMPTS[$id];
    $out = gen_prompt_render(gen_prompt_template($id), $vars);
    $out = ($p['answer'] ?? '') !== '' ? $out . ($p['answer_sep'] ?? "\n\n") . $p['answer'] : $out;
    return isset($p['tail']) ? $out . gen_prompt_render($p['tail'], $vars) : $out; // what always follows (the documents read)
}

/** Fills a template: sections, then {{name}} (values are not read as template text). */
function gen_prompt_render(string $tpl, array $vars): string
{
    $has = fn($n) => isset($vars[$n]) && $vars[$n] !== '' && $vars[$n] !== false && $vars[$n] !== null;
    $lines = [];
    $stack = [];
    foreach (explode("\n", str_replace("\r", '', $tpl)) as $line) {
        if (preg_match('/^\s*\{\{([#^\/])(\w+)\}\}\s*$/', $line, $m)) { // a tag on its own line: the line goes
            if ($m[1] === '/') {
                array_pop($stack);
            } else {
                $stack[] = $m[1] === '#' ? $has($m[2]) : !$has($m[2]);
            }
            continue;
        }
        if (!in_array(false, $stack, true)) {
            $lines[] = $line;
        }
    }
    $s = implode("\n", $lines);
    do { // sections within a line
        $prev = $s;
        $s = preg_replace_callback('/\{\{([#^])(\w+)\}\}(.*?)\{\{\/\2\}\}/s', fn($m) => ($m[1] === '#') === $has($m[2]) ? $m[3] : '', $s);
    } while ($s !== $prev);
    return preg_replace_callback('/\{\{(\w+)\}\}/', fn($m) => $has($m[1]) ? (string)$vars[$m[1]] : '', $s);
}

/** Problems with an edited template, or null: unknown fields, sections not closed, required fields missing. */
function gen_prompt_check(string $id, string $tpl): ?string
{
    $p = GEN_PROMPTS[$id];
    if (trim($tpl) === '') {
        return 'The prompt is empty.';
    }
    preg_match_all('/\{\{([#^\/]?)(\w+)\}\}/', $tpl, $m, PREG_SET_ORDER);
    $stack = [];
    foreach ($m as [, $kind, $name]) {
        if (!array_key_exists($name, $p['vars'])) {
            return "Unknown field {{{$name}}}. This prompt’s fields: " . ($p['vars'] ? implode(', ', array_map(fn($v) => '{{' . $v . '}}', array_keys($p['vars']))) : 'none') . '.';
        }
        if ($kind === '#' || $kind === '^') {
            $stack[] = $name;
        } elseif ($kind === '/') {
            if (array_pop($stack) !== $name) {
                return "{{/{$name}}} closes a section that is not open.";
            }
        }
    }
    if ($stack) {
        return '{{#' . end($stack) . '}} is not closed with {{/' . end($stack) . '}}.';
    }
    foreach ($p['required'] ?? [] as $r) {
        if (!preg_match('/\{\{' . $r . '\}\}/', $tpl)) {
            return "The prompt needs {{{$r}}}: without it the model does not get the texts.";
        }
    }
    return null;
}

/** Saves an edited prompt (the default, or an empty text, resets it). */
function gen_prompt_save(string $id, ?string $tpl): void
{
    $db = gen_db();
    $tpl = $tpl === null ? null : rtrim(str_replace("\r", '', $tpl));
    if ($tpl === null || $tpl === '' || $tpl === GEN_PROMPTS[$id]['default']) {
        $db->prepare('DELETE FROM settings WHERE key = ?')->execute(["prompt:$id"]);
    } else {
        $db->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)')->execute(["prompt:$id", $tpl]);
    }
}
