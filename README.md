# Contao Supertext Translation

[Supertext integrations page](https://integrations.supertext.com/en/integrations/contao) · [Installation guide](https://github.com/Supertext/Contao-Supertext-Translation/blob/main/docs/INSTALLATION.md) · [User guide](https://github.com/Supertext/Contao-Supertext-Translation/blob/main/docs/USER_GUIDE.md) · [Support](https://integrations.supertext.com/en/support?platform=contao)

[![OpenSSF Best Practices](https://www.bestpractices.dev/projects/17896/badge)](https://www.bestpractices.dev/projects/17896)

AI translation for [Contao](https://contao.org) 5.7 and 6.0 by [Supertext](https://www.supertext.com). Adds a **Translate with Supertext** action to the site structure: pick a page (or a whole website root) and the languages, and the bundle copies the pages with their articles and content elements into the other language roots and translates the texts. New pages are created unpublished for review; translating again updates them in place.

![Demo: an editor opens the English page “About us” in Contao, clicks Translate with Supertext, picks German and French and opens the translated German page](docs/images/demo.gif)

![Site structure after translating the English website into German, French and Italian with Supertext](docs/images/05-site-structure-translated.png)

```bash
composer require supertext/contao-supertext-translation
```

You need a Supertext account ([create one](https://www.supertext.com/person/en/account/signin)) and an API key ([supertext.com → Integrations → API](https://www.supertext.com/en/integrations/api), requires the Admin role); set it as `SUPERTEXT_API_KEY` (see the [Installation guide](docs/INSTALLATION.md#api-key)).

**Export for translation** (XLIFF 1.2 or HTML) and **Import translation** let you translate a page outside the API, with a translator, a translation tool or Supertext's web app.

Formatting, links and insert tags are kept; translated pages are linked for the language switcher (terminal42/contao-changelanguage); previous versions stay restorable.

**Live demo:** <https://contao-production.up.railway.app/contao> (credentials from the Supertext team)

## Export for translation and import (XLIFF and HTML)

Besides translating with Supertext AI, you can export a page as a file, have it translated elsewhere and import the result.

- **Where:** the page's *Translate with Supertext* screen (the translate icon in the site structure).
- **Formats:** XLIFF 1.2 for translation tools such as Trados, memoQ or Phrase (formatting travels as protected tags; several target languages in one file), or HTML (one language per file) for translators or Supertext's web app, which keeps the file's head and `data-st-id` attributes, so the translated file imports as it is.
- **Import:** the file says what it was exported from and for which language. The translations are written with the same rules as a Supertext AI translation, and a summary shows what was imported and what was skipped: source changed since the export (import those anyway with *Also import texts whose source changed since the export*), not translated, formatting changed, not in the file.
- **Safe:** files over 10 MB, files from another system and translations that add markup the source doesn't have are refused; uploaded files aren't stored.

Details: [user guide](docs/USER_GUIDE.md#translate-with-a-file-xliff-or-html).

## Guides

- [Installation guide](docs/INSTALLATION.md) — requirements, install, API key, permissions, languages, all settings, troubleshooting
- [User guide](docs/USER_GUIDE.md) — translating, reviewing and publishing in the back end
- [Developer guide](docs/DEVELOPER.md) — architecture, Supertext API protocol, tests, demo, roadmap

Part of Supertext's translation plugins for open source CMSs. See also the [WordPress plugin](https://github.com/Supertext/Wordpress-Polylang-Supertext-Translation), the [Drupal module](https://www.drupal.org/project/tmgmt_supertext_ai) and the [Payload plugin](https://github.com/Supertext/Payload-Supertext-Translation).

[Changelog](CHANGELOG.md) · MIT licensed

<!-- supertext-plugins:start (shared list, keep identical in every Supertext plugin repo) -->
## Supertext plugins for other systems

Supertext offers AI and professional translation plugins for these systems. Each system links to its page on the [Supertext integrations site](https://integrations.supertext.com/en/integrations).

### Content management systems (CMS)

| System | Plugin | Type of integration | What it does |
| --- | --- | --- | --- |
| [Adobe Experience Manager](https://integrations.supertext.com/en/integrations/adobe-experience-manager) | [supertext-aem-connector](https://github.com/Supertext/supertext-aem-connector) | Translation connector: two AEM content packages for AEM's Translation Integration Framework. | Sends AEM translation projects to Supertext and imports the results |
| [ApostropheCMS](https://integrations.supertext.com/en/integrations/apostrophecms) | [Apostrophe-Supertext-Translation](https://github.com/Supertext/Apostrophe-Supertext-Translation) | Apostrophe module (npm): a translation provider for Apostrophe's own *Localize…* step. | Translates pages and pieces as editors localize them, widgets and rich text included |
| [Contao](https://integrations.supertext.com/en/integrations/contao) | [Contao-Supertext-Translation](https://github.com/Supertext/Contao-Supertext-Translation) | Contao bundle (Composer) that adds a back-end action. | *Translate with Supertext* in the site structure: pages or whole websites into other languages |
| [Craft CMS](https://integrations.supertext.com/en/integrations/craft-cms) | [CraftCms-Supertext-Translation](https://github.com/Supertext/CraftCms-Supertext-Translation) | Craft plugin (Composer) with a Supertext box on the edit page. | Translates entries, categories, global sets and assets into your other sites, Matrix, CKEditor and SEOmatic included |
| [Directus](https://integrations.supertext.com/en/integrations/directus) | [Directus-Supertext-Translation](https://github.com/Supertext/Directus-Supertext-Translation) | Directus extension bundle (npm): interface, endpoint, Flow operation and module. | *Translate with Supertext* box on the item form, fills the Translations field |
| [django CMS](https://integrations.supertext.com/en/integrations/django-cms) | [djangoCMS-Supertext-Translation](https://github.com/Supertext/djangoCMS-Supertext-Translation) | Django app (Python package) that adds a toolbar entry. | Translates pages and their plugins from the toolbar |
| [Drupal](https://integrations.supertext.com/en/integrations/drupal) | [tmgmt_supertext_ai](https://www.drupal.org/project/tmgmt_supertext_ai) | Drupal module: a translator provider for the Translation Management Tool (TMGMT), by MD Systems. | Translates TMGMT jobs with Supertext AI |
| [Drupal (API v2)](https://integrations.supertext.com/en/integrations/drupal-v2) | [Drupal-Supertext-Translation-v2](https://github.com/Supertext/Drupal-Supertext-Translation-v2) | Drupal module (Composer): a provider for the Translation Management Tool (TMGMT) on Supertext's API v2, results delivered by callback. | *In development:* AI translation and expert review of TMGMT jobs |
| [Ghost](https://integrations.supertext.com/en/integrations/ghost) | [Ghost-Supertext-Translation](https://github.com/Supertext/Ghost-Supertext-Translation) | Separate connector service (Ghost has no admin plugins): works through internal tags, webhooks and the Admin API. | Tag a post `#translate-…` and a translated draft appears |
| [Grav](https://integrations.supertext.com/en/integrations/grav) | [Grav-Supertext-Translation](https://github.com/Supertext/Grav-Supertext-Translation) | Grav 2 plugin with an Admin2 panel. | Supertext panel in the page editor, Markdown kept intact |
| [HubSpot](https://integrations.supertext.com/en/integrations/hubspot) | [HubSpot-Supertext-Translation](https://github.com/Supertext/HubSpot-Supertext-Translation) | Hosted app connected to HubSpot with OAuth, working through HubSpot's multi-language content. | Translates website and landing pages, blog posts, marketing emails and knowledge base articles into draft language versions |
| [Joomla](https://integrations.supertext.com/en/integrations/joomla) | [Joomla-Supertext-Translation](https://github.com/Supertext/Joomla-Supertext-Translation) | Joomla system plugin (installable package). | Translates articles into linked, unpublished language versions |
| [Magnolia](https://integrations.supertext.com/en/integrations/magnolia) | [Magnolia-Supertext-Translation](https://github.com/Supertext/Magnolia-Supertext-Translation) | Magnolia module with a *Translate with Supertext* action in the Pages app. | Translates pages, areas and components into the site's other languages |
| [Neos](https://integrations.supertext.com/en/integrations/neos) | [Neos-Supertext-Translation](https://github.com/Supertext/Neos-Supertext-Translation) | Neos package (Composer) that hooks into the content repository, with a Supertext backend module for translation files. | Translates automatically when an editor creates a page in another language |
| [Orchard Core](https://integrations.supertext.com/en/integrations/orchard-core) | [OrchardCore-Supertext-Translation](https://github.com/Supertext/OrchardCore-Supertext-Translation) | Orchard Core module (.NET) with an admin page and a localization hook. | Translates content items into other cultures, on demand or on localization |
| [Payload CMS](https://integrations.supertext.com/en/integrations/payload-cms) | [Payload-Supertext-Translation](https://github.com/Supertext/Payload-Supertext-Translation) | Payload plugin (npm) added to `payload.config`. | *Translate* button for localized collections and globals |
| [Silverstripe](https://integrations.supertext.com/en/integrations/silverstripe) | [Silverstripe-Supertext-Translation](https://github.com/Supertext/Silverstripe-Supertext-Translation) | Silverstripe module (Composer) on top of Fluent. | Supertext tab translates pages and Elemental blocks into Fluent locales |
| [Strapi](https://integrations.supertext.com/en/integrations/strapi) | [Strapi-Supertext-Translation](https://github.com/Supertext/Strapi-Supertext-Translation) | Strapi 5 plugin (npm) with a Content Manager panel. | Translates entries into other locales from the Content Manager |
| [TYPO3](https://integrations.supertext.com/en/integrations/typo3) | [Typo3-Supertext-Translation](https://github.com/Supertext/Typo3-Supertext-Translation) | TYPO3 extension (Composer) that hooks into TYPO3's own localization, with a Supertext backend module for translation files. | Translates pages and content elements as editors localize them |
| [Umbraco](https://integrations.supertext.com/en/integrations/umbraco) | [Umbraco-Supertext-Translation](https://github.com/Supertext/Umbraco-Supertext-Translation) | Umbraco package (NuGet) with a backoffice extension. | *Translate with Supertext* for pages, block lists and grids included |
| [Wagtail](https://integrations.supertext.com/en/integrations/wagtail) | [Wagtail-Supertext-Translation](https://github.com/Supertext/Wagtail-Supertext-Translation) | Python package: a machine translator for wagtail-localize. | Translates pages and snippets inside wagtail-localize's editor |
| [Webflow](https://integrations.supertext.com/en/integrations/webflow) | [Supertext-Webflow-Translation](https://github.com/Supertext/Supertext-Webflow-Translation) | Hosted app connected to Webflow with OAuth (a Data Client app), working through Webflow Localize. | *In development:* translates pages, components and CMS items into your site's locales |
| [WordPress (Polylang)](https://integrations.supertext.com/en/integrations/wordpress-polylang) | [Wordpress-Polylang-Supertext-Translation](https://github.com/Supertext/Wordpress-Polylang-Supertext-Translation) | WordPress plugin: a machine-translation service for Polylang Pro, plus professional translation orders. | AI translation next to DeepL in Polylang, and human translation orders |
| [WordPress (WPML)](https://integrations.supertext.com/en/integrations/wordpress-wpml) | [Wordpress-WPML-Supertext-Translation](https://github.com/Supertext/Wordpress-WPML-Supertext-Translation) | WordPress plugin for WPML, with bulk actions in the posts and pages lists and a Supertext box in the editor. | AI translation into your WPML languages, professional translation orders and XLIFF/HTML translation files |
| [Xperience by Kentico](https://integrations.supertext.com/en/integrations/xperience-by-kentico) | [KenticoCMS-Supertext-Translation](https://github.com/Supertext/KenticoCMS-Supertext-Translation) | NuGet package for the Xperience administration: a Supertext tab on content items and web pages. | Translates content items and pages into draft language versions |

### Product information management (PIM)

| System | Plugin | Type of integration | What it does |
| --- | --- | --- | --- |
| [Akeneo PIM](https://integrations.supertext.com/en/integrations/akeneo-pim) | [Akeneo-Supertext-Translation](https://github.com/Supertext/Akeneo-Supertext-Translation) | Akeneo PIM bundle with a *Translate with Supertext* action on the product page. | Translates products and product models into your other locales |
| [AtroPIM](https://integrations.supertext.com/en/integrations/atropim) | [AtroPIM-Supertext-Translation](https://github.com/Supertext/AtroPIM-Supertext-Translation) | AtroCore module with a button on the product and a mass action in the list. | Translates products and other AtroCore records into your other languages |
| [Pimcore](https://integrations.supertext.com/en/integrations/pimcore) | [Pimcore-Supertext-Translation](https://github.com/Supertext/Pimcore-Supertext-Translation) | Pimcore bundle (Composer) with a *Translate with Supertext* button in Pimcore Studio. | Translates documents into linked language versions and data objects' localized fields |

### E-commerce

| System | Plugin | Type of integration | What it does |
| --- | --- | --- | --- |
| [Magento](https://integrations.supertext.com/en/integrations/magento) | [Magento-Supertext-Translation](https://github.com/Supertext/Magento-Supertext-Translation) | Magento 2 module (also Mage-OS) with a mass action in the admin lists and a button on the edit pages. | Translates products, categories, CMS pages and blocks into your store views' languages |
| [PrestaShop](https://integrations.supertext.com/en/integrations/prestashop) | [PrestaShop-Supertext-Translation](https://github.com/Supertext/PrestaShop-Supertext-Translation) | PrestaShop module with a bulk action in the back-office lists. | Translates products, categories and CMS pages into your shop's other languages |
| [Shopify](https://integrations.supertext.com/en/integrations/shopify) | [Shopify-Supertext-Translation](https://github.com/Supertext/Shopify-Supertext-Translation) | Shopify app in the Shopify admin. | Translates products, collections, pages and blog posts into all your shop's languages |
| [Wix](https://integrations.supertext.com/en/integrations/wix) | [Wix-Supertext-Translation](https://github.com/Supertext/Wix-Supertext-Translation) | Wix app with a dashboard page (hosted service), working through Wix Multilingual. | *In development:* translates Wix Stores products and other Wix Multilingual content into your site's languages |

### Email marketing

| System | Plugin | Type of integration | What it does |
| --- | --- | --- | --- |
| [Mailchimp](https://integrations.supertext.com/en/integrations/mailchimp) | [Mailchimp-Supertext-Translation](https://github.com/Supertext/Mailchimp-Supertext-Translation) | Hosted app connected to Mailchimp with OAuth: Supertext folders in Mailchimp and a translate page. | *In development:* turns a campaign into one draft per language, each sent to the subscribers with that language |

### Design files (XLIFF round trip)

| Application | Plugin | Type of integration | What it does |
| --- | --- | --- | --- |
| [Adobe InDesign](https://integrations.supertext.com/en/integrations/adobe-indesign) | [Adobe-InDesign-Translation](https://github.com/Supertext/Adobe-InDesign-Translation) | InDesign scripts (ExtendScript). | Exports all text to XLIFF 1.2 for any CAT tool and imports the translations with formatting intact |
| [Adobe Illustrator](https://integrations.supertext.com/en/integrations/adobe-illustrator) | [Adobe-Illustrator-Translation](https://github.com/Supertext/Adobe-Illustrator-Translation) | Illustrator scripts (ExtendScript). | Exports all text to XLIFF 1.2 for any CAT tool and imports the translations with formatting intact |
| [CorelDRAW](https://integrations.supertext.com/en/integrations/coreldraw) | [CorelDRAW-Supertext-Translation](https://github.com/Supertext/CorelDRAW-Supertext-Translation) | CorelDRAW VBA macro. | Exports all text to XLIFF 1.2 for any CAT tool and imports the translations with formatting intact |
<!-- supertext-plugins:end -->

## Support

Questions, problems or ideas? Use the [Supertext support form](https://integrations.supertext.com/en/support?platform=contao): describe what happened and you get an answer by email, in your language. Requests are tracked as issues in this repository, without your name and email address. Developers are welcome to open issues and pull requests here directly. Security issues: see [SECURITY.md](SECURITY.md).

Contributions are welcome: see [CONTRIBUTING.md](CONTRIBUTING.md).
