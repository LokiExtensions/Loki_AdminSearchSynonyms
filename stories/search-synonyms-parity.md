%title: Search synonym administration parity
%status: pending
---

**As an** administrator,
**I want to** manage search synonym groups through the Loki pages,
**So that** I can use the alternative interface without losing core administration behavior.

## Evidence status

The mappings below refer to tests in `Test/Playwright/search-synonyms-parity.spec.ts` and to integration tests. In the last isolated browser run, 18 of 20 browser tests passed (two of them after a timing-only failure on an earlier run). The two rejected-input recovery tests are marked `fixme`: the form data provider plugin was not invoked in that runtime, so recovery is verified by `Test/Integration/FormRecoveryTest.php` only.

## Acceptance criteria mapped to existing tests

### when-searching-for-a-keyword

**Given** three synonym groups containing a unique keyword  
**When** I search for that keyword in the Loki grid and open the core grid  
**Then** both grids show the same group IDs.

Test: `a keyword search shows the same rows as the core grid`.

### when-deleting-one-selected-group

**Given** three matching synonym groups  
**When** I select one group and confirm the Delete mass action  
**Then** I see confirmation that one group was deleted  
**And** the other two groups remain.

Test: `the mass action "Delete" posts selected ids to the core controller`.

### when-exporting-filtered-csv

**Given** three groups matching a unique keyword  
**When** I search for that keyword and export CSV  
**Then** the download contains the matching synonym values and four nonempty lines including the header.

Test: `the export button posts the search to mui/export`.

### when-saving-an-existing-group

**Given** an existing synonym group  
**When** I edit its synonyms and choose Save and Continue Edit  
**Then** I see a success message and remain on that group's Loki form  
**And** the changed synonyms are stored.

Test: `editing a group opens the Loki form and saves via search/synonyms/save`.

### when-creating-a-group

**Given** the Loki synonym listing  
**When** I choose New Synonym Group, enter synonyms at global scope, and save  
**Then** I return to the Loki listing with a success message  
**And** the new synonyms are stored.

Test: `a new group is saved via the "New Synonym Group" button`.

### when-deleting-from-the-form

**Given** an existing group open in the Loki form  
**When** I confirm Delete Synonym Group  
**Then** I return to the Loki listing with a deletion message  
**And** only that group is deleted.

Test: `deleting a group posts to search/synonyms/delete`.

### when-deleting-multiple-selected-groups

**Given** three matching synonym groups  
**When** I select two groups and confirm Delete  
**Then** the deletion message reports two groups  
**And** the unselected group remains visible and stored.

Test: `mass Delete removes multiple selected groups and retains the unselected group`.

### when-sorting-by-id

**Given** three matching groups  
**When** I sort by ID descending and ascending  
**Then** each ordering matches the exact expected IDs  
**And** opening the core grid preserves that ordering.

Test: `ID sorting in both directions matches the core grid`.

### when-paging-through-results

**Given** seven matching groups and a page size of five  
**When** I move to the next page and then back  
**Then** the pages contain the expected nonoverlapping groups  
**And** the total remains seven and boundary navigation is disabled.

Test: `pagination shows disjoint pages and returns to the first page`.

### when-filtering-by-text-and-scope

**Given** global, website, and store-view groups  
**When** I combine synonym text, website, and store-view filters  
**Then** only the matching group appears in Loki and core  
**And** clearing filters restores the keyword-matching groups.

Test: `text and scope filters exclude nonmatching groups and clear cleanly`.

### when-exporting-filtered-xml

**Given** three groups with distinct alternate terms  
**When** I search for one alternate term and export Excel XML  
**Then** the download is valid XML with one data row  
**And** it contains the matching group's ID and synonyms, not the excluded terms.

Test: `XML export contains only the filtered synonym groups`.

### when-saving-a-named-view

**Given** a keyword search sorted by descending ID  
**When** I save a named view and reload  
**Then** the active view, search, and ordered results remain  
**And** the core grid shows the same ordered results.

Test: `a named bookmark survives reload and shares search and sorting with core`.

### when-resetting-or-leaving-unsaved-edits

**Given** an existing group with saved synonyms and scope  
**When** I edit both fields and activate Reset with the keyboard  
**Then** the saved values return without changing stored data  
**When** I change synonyms and activate Back with the keyboard  
**Then** reopening the group shows the original saved values.

Test: `Reset restores saved values and Back discards unsaved edits by keyboard`.

### when-opening-a-deleted-group-link

**Given** a valid edit link for a group subsequently deleted  
**When** I open that link  
**Then** I return to the listing with a missing-group message and no edit form  
**And** the other groups remain visible and stored.

Test: `a deleted group link returns to the listing with a missing-group message`.

### when-an-edit-overlaps-another-group-and-merging-is-off

**Given** two synonym groups of the same scope  
**When** I edit one group so that it shares a term with the other and save without merging  
**Then** I see an error naming one existing synonym group  
**And** the form shows the terms I entered  
**And** both groups remain unchanged.

Test: `an edit that overlaps another group is rejected without merging and keeps the entered terms`.

> Browser status: this scenario's browser test is marked `fixme`. Recovery of rejected input is verified by `FormRecoveryTest` (integration) only; in the isolated Hersir browser runtime the plugin was not invoked.

### when-an-edit-overlaps-another-group-and-merging-is-on

**Given** a rejected edit whose entered terms are still shown  
**When** I enable "Merge existing synonyms" and save again  
**Then** I see a success message  
**And** the edited group stores the union of both groups' terms  
**And** the other overlapping group no longer exists.

Test: `an edit that overlaps another group is rejected without merging and keeps the entered terms` (second half).

### when-a-new-group-overlaps-another-group-and-merging-is-off

**Given** a synonym group in the global scope  
**When** I create a new global group that shares a term with it and save without merging  
**Then** I see an error naming one existing synonym group  
**And** the new form shows the terms I entered  
**And** no new group is stored.

Test: `a new group that overlaps another group is rejected without merging and keeps the entered terms`.

> Browser status: this scenario's browser test is marked `fixme`. Recovery of rejected input is verified by `FormRecoveryTest` (integration) only; in the isolated Hersir browser runtime the plugin was not invoked.

### when-a-new-group-bridges-two-groups-and-merging-is-on

**Given** two synonym groups and an unrelated third group in the same scope  
**When** I create a new group sharing one term with each of the first two and save with merging enabled  
**Then** the first two groups are replaced by one group holding the union of all their terms  
**And** the unrelated group is unchanged.

Test: `a new group with merging enabled replaces all overlapping groups of the same scope with their union`.

### when-the-same-terms-exist-in-another-scope

**Given** a global synonym group  
**When** I create a group with the same terms in another website or store-view scope  
**Then** it is saved without a conflict  
**And** it is stored with that website and store-view ID.

Test: `the same terms in a different scope are not treated as a conflict`.

### when-required-synonyms-are-empty

**Given** the new synonym group form  
**When** I save without entering synonyms  
**Then** I stay on the form with no success message  
**And** nothing is stored.

Test: `saving without synonyms is blocked and stores nothing`.

### when-using-the-merge-switch

**Given** the new synonym group form  
**Then** the merge control is announced as "Merge existing synonyms" and is off by default.

Test: `the merge switch has an accessible name and is off by default`.

## Integration coverage

- Missing group with pending retry data redirects to the listing: `FormTest::testMissingGroupRedirectsToTheListingEvenWithPendingRetryData`.
- Saving after a group was deleted stores nothing: `FormTest::testSavingAfterTheGroupWasDeletedCreatesNoGroup`.
- Recovery identity boundaries (new versus edit, numeric-string IDs, switching identity after consumption): `FormRecoveryTest`.
- Restricted roles, invalid or missing form keys, AJAX reloads, exports and write actions: `SecurityTest`.
- Disabled dependencies: `DependencyTest`.

## Not covered

- Space-key toggling of the merge switch and required-field focus.
- Save and Continue request parameter `back=edit` beyond the observable redirect.
- Saving a group deleted while its form remains open in a browser (the server-side outcome is covered by the integration test above).
