# Scope synonym form recovery and dependency handling

- Date: 2026-12-30
- Status: Accepted

## Context

Core synonym saves retain rejected input in the backend session. The Loki form reads the UI data provider instead, so rejected new input disappeared and rejected edits reverted to saved values. Save and delete buttons also require explicit action ACL resources in the shared form renderer.

Disabled dependencies must not leave the Loki routes rendering incomplete forms or attempting to resolve unavailable repository configuration.

## Decision

An admin-only `Plugin/RecoverFormData.php` plugin restores recognized synonym retry fields after an authorized `FormDefinitionProvider::getData()` call. Recovery is restricted to the synonym namespace, route and group identifier. Unrelated session data is left untouched. Recovered data is consumed once and memoized against the provider object in a weak map, preserving repeated reads without retaining data across provider instances.

Both controllers return an empty 404 response before creating pages or loading records when a required rendering or search module is disabled. The form repository is injected through a proxy so construction does not resolve its implementation before the dependency check.

The form layout explicitly assigns save and delete actions to `Magento_Search::synonyms`, matching the core controllers.

## Consequences

- Rejected new and edited synonym values survive the core save redirect without changing shared form recovery behavior.
- Backend session fields outside the synonym payload are not exposed through the form.
- `Index::execute()` now returns `ResultInterface` rather than `Page` to support the dependency-unavailable response.
- Both controllers require an injected module manager; admin DI configures a lazy repository argument and the recovery plugin.
- Core save, merge and delete implementations and their authorization remain unchanged.
