# Loki_AdminSearchSynonyms

**A drop-in alternative for the Search Synonyms grid and form in the Magento 2 Admin Panel (**Marketing > SEO & Search > Search Synonyms (Loki)**), built with [Loki Admin Components](https://github.com/LokiExtensions/Loki_AdminComponents) instead of the KnockoutJS-based UI components.**

The grid is driven by the core UI component `search_synonyms_grid`: columns, filters, keyword search, sorting, paging, the Delete mass action, CSV/XML export, row actions and the toolbar button come from that listing, and the Loki grid shares its bookmarks with the core grid. Editing a synonym group opens a Loki form driven by the core UI component `search_synonyms_form`; saving and deleting post to the original core controllers.

## Installation
```bash
composer require loki/magento2-admin-search-synonyms
bin/magento module:enable Loki_AdminSearchSynonyms
```

## Permissions
The grid and form require the ACL resource `Magento_Search::synonyms`, like the core pages.

## Parity test coverage

[`stories/search-synonyms-parity.md`](stories/search-synonyms-parity.md) maps acceptance scenarios to tests in `Test/Playwright/search-synonyms-parity.spec.ts` and to integration tests. Two browser tests for the recovery of rejected input are marked `fixme`; that behavior is covered by integration tests only.
