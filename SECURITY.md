# Security Policy

## Supported configuration and access control

This extension requires `Magento_Backend`, `Magento_Search`, `Magento_Ui`,
`Loki_Components`, and `Loki_AdminComponents` to be installed and enabled, together
with their dependencies. Composer requirements install packages; the `sequence`
entries in `etc/module.xml` define load order. Neither guarantees that a dependency
remains enabled.

Before disabling dependencies, disable `Loki_AdminSearchSynonyms`. Re-enable the
dependencies before re-enabling this extension, and follow Magento's normal
upgrade and cache-cleaning procedure. Do not rely on an absent menu item to protect
a directly accessible controller or AJAX endpoint.

Direct listing and form requests must fail closed without rendering their Loki
page when `Loki_AdminComponents`, `Loki_Components`, `Magento_Search`, or `Magento_Ui`
is disabled. The dependency-disabled tests define this requirement; a passing
enabled-configuration test alone does not establish graceful degradation.

The listing, form, AJAX component reads, CSV/XML exports, and core save, delete,
and mass-delete actions require `Magento_Search::synonyms`. A grant inherited
from a parent ACL resource also grants access. Magento does not define separate
read-only and write permissions for synonym groups: granting this resource grants
the corresponding core write actions. Loki's generic component permission alone
must not grant access to synonym data.

Write requests must carry a valid administrator session form key. The Loki AJAX
endpoint also validates its form key and signed page context; these checks do not
replace authorization.

`Test/Integration/Controller/Adminhtml/Index/SecurityTest.php` exercises denied and
permitted dispatches and checks persisted records after writes.
`DependencyTest.php` exercises enabled-configuration rendering and disabled-module
guards through actual controller dispatch. Its disabled cases inject a real
Magento module manager backed by a filtered module-list test double; they do not
remove module DI or layout configuration. A separate isolated installation with
dependencies disabled is still needed to verify bootstrap, DI, menu, and AJAX
behavior under the fully merged disabled configuration. Run these checks in an
isolated integration-test environment, never against a production or shared
development database.

## Reporting a Vulnerability

If you believe you've found a security vulnerability in this project, we encourage you to let us know.

Please report it by emailing us at [security@loki-extensions.com](mailto:security@loki-extensions.com).
We take security seriously and will respond as quickly as possible.

## Bug Bounty Program

Please note that we do not have a paid bug bounty program at this time. However, we appreciate your efforts in helping us keep our project secure.

## Guidelines for Reporting

When reporting a vulnerability, please include the following information:
- A clear description of the vulnerability.
- Steps to reproduce the issue.
- Any relevant screenshots or logs.
- Your contact information (optional) for follow-up questions.

## Response Timeline

We aim to acknowledge your report within 10 business days. Please note that complexity may affect the time it takes to fix the issue, and there is no fixed deadline for resolutions.

## Disclosure Policy

We will determine public disclosure timelines on a case-by-case basis once an issue has been resolved. Our goal is to balance transparency with user safety.

## Our Commitment

We commit to:
- Acknowledging your report promptly.
- Investigating all reported vulnerabilities thoroughly.
- Keeping you updated on our progress towards fixing the issue.

Thank you for helping us maintain the security of our project!
