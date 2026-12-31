import {expect, Page, test} from '@playwright/test';
import {adminLogin, gotoMenuLink, sql} from './helpers/admin';
import {
    coreRowIds,
    createMarker,
    lokiGrid,
    lokiRowIds,
    lokiSearch,
    lokiSort,
    lokiTotal,
    lokiUpdate,
    resetBookmarks,
    sqlRows,
    waitForLokiForm,
    waitForLokiGrid,
} from './helpers/grid';

const NAMESPACE = 'search_synonyms_grid';
const LOKI_MENU = 'loki_search_synonyms/index/index/';
const CORE_MENU = 'search/synonyms/index/';

test.describe.configure({mode: 'default'});

function seedGroups(marker: string, count: number, start = 1): string[] {
    const ids: string[] = [];
    for (let i = start; i < start + count; i++) {
        sql(`INSERT INTO search_synonyms (synonyms, store_id, website_id) VALUES ('${marker},${marker}alt${i}', 0, 0)`);
        ids.push(sqlRows(`SELECT group_id FROM search_synonyms WHERE synonyms = '${marker},${marker}alt${i}'`)[0][0]);
    }
    return ids;
}

function getGroups(marker: string): Record<string, string> {
    const groups: Record<string, string> = {};
    for (const [id, synonyms] of sqlRows(`SELECT group_id, synonyms FROM search_synonyms WHERE synonyms LIKE '%${marker}%' ORDER BY group_id`)) {
        groups[id] = synonyms;
    }
    return groups;
}

function form(page: Page) {
    return page.locator('.loki-form');
}

function seedGroup(terms: string[], website = 0, store = 0): string {
    const synonyms = terms.join(',');
    sql(`INSERT INTO search_synonyms (synonyms, store_id, website_id) VALUES ('${synonyms}', ${store}, ${website})`);
    return sqlRows(`SELECT group_id FROM search_synonyms WHERE synonyms = '${synonyms}' AND store_id = ${store} AND website_id = ${website}`)[0][0];
}

function termsOf(synonyms: string): string[] {
    return synonyms.split(',').sort();
}

async function toggleMerge(page: Page): Promise<void> {
    await form(page).locator('label[data-name="mergeOnConflict"]').click();
}

test.describe('Loki search synonyms pages have parity with the core search_synonyms_grid and search_synonyms_form', () => {
    let marker = '';
    let ids: string[] = [];

    test.beforeEach(async ({page}) => {
        marker = createMarker();
        resetBookmarks(NAMESPACE);
        ids = seedGroups(marker, 3);
        await adminLogin(page);
        await gotoMenuLink(page, LOKI_MENU);
        await waitForLokiGrid(page);
    });

    test.afterEach(() => {
        sql(`DELETE FROM search_synonyms WHERE synonyms LIKE '%${marker}%'`);
        resetBookmarks(NAMESPACE);
    });

    test('a keyword search shows the same rows as the core grid', async ({page}) => {
        await lokiSearch(page, marker);
        const lokiIds = await lokiRowIds(page);
        expect([...lokiIds].sort()).toEqual([...ids].sort());

        await gotoMenuLink(page, CORE_MENU);
        expect(await coreRowIds(page, NAMESPACE)).toEqual(lokiIds);
    });

    test('the mass action "Delete" posts selected ids to the core controller', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator(`input[data-row-id="${ids[0]}"]`).click();
        await lokiGrid(page).getByRole('button', {name: 'Actions'}).click();
        page.once('dialog', dialog => dialog.accept());
        await lokiGrid(page).locator('[data-role="mass-actions"] li').filter({hasText: 'Delete'}).click();

        await expect(page.getByText('A total of 1 synonym group(s) have been deleted.')).toBeVisible();
        await expect(page).toHaveURL(/loki_search_synonyms/);
        expect(Object.keys(getGroups(marker))).toEqual([ids[1], ids[2]]);
    });

    test('the export button posts the search to mui/export', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator('[data-role="export-toggle"]').click();
        const downloadPromise = page.waitForEvent('download');
        await lokiGrid(page).locator('[data-export="csv"]').click();
        const download = await downloadPromise;
        const content = require('node:fs').readFileSync(await download.path(), 'utf8');
        expect(content).toContain(`${marker}alt1`);
        expect(content).toContain(`${marker}alt3`);
        expect(content.split('\n').filter((line: string) => line.trim() !== '')).toHaveLength(4);
    });

    test('editing a group opens the Loki form and saves via search/synonyms/save', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator(`tr[data-item-id="${ids[0]}"] [data-action="edit"] a`).click();
        await expect(page).toHaveURL(new RegExp(`/loki_search_synonyms/index/form/group_id/${ids[0]}/`));
        await waitForLokiForm(page);
        await expect(form(page).locator('textarea[data-name="synonyms"]')).toHaveValue(`${marker},${marker}alt1`);

        await form(page).locator('textarea[data-name="synonyms"]').fill(`${marker}1,${marker}changed`);
        await form(page).getByRole('button', {name: 'Save and Continue Edit'}).click();

        await expect(page.getByText('You saved the synonym group.')).toBeVisible();
        await expect(page).toHaveURL(new RegExp(`/loki_search_synonyms/index/form/group_id/${ids[0]}/`));
        expect(getGroups(marker)[ids[0]]).toBe(`${marker}1,${marker}changed`);
    });

    test('a new group is saved via the "New Synonym Group" button', async ({page}) => {
        await lokiGrid(page).getByRole('button', {name: 'New Synonym Group'}).click();
        await expect(page).toHaveURL(/\/loki_search_synonyms\/index\/form\//);
        await waitForLokiForm(page);
        await form(page).locator('select[data-name="scope_id"]').selectOption('0:0');
        await form(page).locator('textarea[data-name="synonyms"]').fill(`${marker}new,${marker}newalt`);
        await form(page).locator('textarea[data-name="synonyms"]').blur();
        await form(page).getByRole('button', {name: 'Save Synonym Group'}).click();

        await expect(page.getByText('You saved the synonym group.')).toBeVisible();
        await expect(page).toHaveURL(/\/loki_search_synonyms\/index\/index\//);
        expect(Object.values(getGroups(marker))).toContain(`${marker}new,${marker}newalt`);
    });

    test('deleting a group posts to search/synonyms/delete', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator(`tr[data-item-id="${ids[2]}"] [data-action="edit"] a`).click();
        await waitForLokiForm(page);
        page.once('dialog', dialog => dialog.accept());
        await form(page).getByRole('button', {name: 'Delete Synonym Group'}).click();

        await expect(page.getByText('The synonym group has been deleted.')).toBeVisible();
        await expect(page).toHaveURL(/\/loki_search_synonyms\/index\/index\//);
        expect(Object.keys(getGroups(marker))).toEqual([ids[0], ids[1]]);
    });

    test('mass Delete removes multiple selected groups and retains the unselected group', async ({page}) => {
        await lokiSearch(page, marker);
        for (const id of ids.slice(0, 2)) {
            await lokiGrid(page).locator(`input[data-row-id="${id}"]`).check();
        }
        await lokiGrid(page).getByRole('button', {name: 'Actions'}).click();
        page.once('dialog', dialog => dialog.accept());
        await lokiGrid(page).locator('[data-role="mass-actions"] li').filter({hasText: 'Delete'}).click();
        await expect(page.getByText('A total of 2 synonym group(s) have been deleted.')).toBeVisible();
        await waitForLokiGrid(page);
        await lokiSearch(page, marker);
        await expect.poll(() => lokiRowIds(page)).toEqual([ids[2]]);
        expect(Object.keys(getGroups(marker))).toEqual([ids[2]]);
    });

    test('ID sorting in both directions matches the core grid', async ({page}) => {
        await lokiSearch(page, marker);
        for (const direction of ['DESC', 'ASC'] as const) {
            await lokiSort(page, 'group_id', direction);
            const expected = direction === 'ASC' ? ids : [...ids].reverse();
            await expect.poll(() => lokiRowIds(page)).toEqual(expected);
            await gotoMenuLink(page, CORE_MENU);
            await expect.poll(() => coreRowIds(page, NAMESPACE), {timeout: 20000}).toEqual(expected);
            await gotoMenuLink(page, LOKI_MENU);
            await waitForLokiGrid(page);
        }
    });

    test('pagination shows disjoint pages and returns to the first page', async ({page}) => {
        ids.push(...seedGroups(marker, 4, 4));
        await lokiSearch(page, marker);
        const perPage = lokiGrid(page).getByRole('textbox', {name: 'per page', exact: true});
        await perPage.fill('5');
        await lokiUpdate(page, () => perPage.press('Tab'));
        await expect.poll(() => lokiRowIds(page)).toEqual(ids.slice(0, 5));
        expect(await lokiTotal(page)).toBe(7);
        await lokiUpdate(page, () => lokiGrid(page).getByTitle('Next Page', {exact: true}).click());
        await expect.poll(() => lokiRowIds(page)).toEqual(ids.slice(5));
        await expect(lokiGrid(page).getByTitle('Next Page', {exact: true})).toBeDisabled();
        expect(await lokiTotal(page)).toBe(7);
        await lokiUpdate(page, () => lokiGrid(page).getByTitle('Previous Page', {exact: true}).click());
        await expect.poll(() => lokiRowIds(page)).toEqual(ids.slice(0, 5));
        await expect(lokiGrid(page).getByTitle('Previous Page', {exact: true})).toBeDisabled();
    });

    test('text and scope filters exclude nonmatching groups and clear cleanly', async ({page}) => {
        const [storeId, websiteId] = sqlRows('SELECT store_id, website_id FROM store WHERE store_id > 0 AND is_active = 1 ORDER BY store_id LIMIT 1')[0];
        sql(`UPDATE search_synonyms SET website_id = ${websiteId} WHERE group_id IN (${ids[1]},${ids[2]})`);
        sql(`UPDATE search_synonyms SET store_id = ${storeId} WHERE group_id = ${ids[2]}`);
        await lokiSearch(page, marker);
        await lokiGrid(page).getByRole('button', {name: /Filters/}).click();
        await lokiGrid(page).getByRole('combobox', {name: 'Website', exact: true}).selectOption(websiteId);
        await lokiGrid(page).getByRole('combobox', {name: 'Store View', exact: true}).selectOption(storeId);
        await lokiGrid(page).locator('#gridfilters-synonyms').fill(`${marker}alt3`);
        await lokiUpdate(page, () => lokiGrid(page).getByRole('button', {name: 'Apply Filters', exact: true}).click());
        await expect.poll(() => lokiRowIds(page)).toEqual([ids[2]]);
        await gotoMenuLink(page, CORE_MENU);
        await expect.poll(() => coreRowIds(page, NAMESPACE)).toEqual([ids[2]]);
        await gotoMenuLink(page, LOKI_MENU);
        await waitForLokiGrid(page);
        await lokiGrid(page).getByRole('button', {name: /Filters/}).click();
        await lokiUpdate(page, () => lokiGrid(page).getByRole('button', {name: 'Clear all', exact: true}).click());
        await expect.poll(() => lokiRowIds(page)).toEqual(ids);
    });

    test('XML export contains only the filtered synonym groups', async ({page}) => {
        await lokiSearch(page, `${marker}alt2`);
        await expect.poll(() => lokiRowIds(page)).toEqual([ids[1]]);
        await lokiGrid(page).locator('[data-role="export-toggle"]').click();
        const downloadPromise = page.waitForEvent('download');
        await lokiGrid(page).getByRole('button', {name: 'Excel XML', exact: true}).click();
        const download = await downloadPromise;
        const stream = await download.createReadStream();
        expect(stream).toBeTruthy();
        const chunks: Buffer[] = [];
        for await (const chunk of stream!) {
            chunks.push(Buffer.from(chunk));
        }
        const xml = Buffer.concat(chunks).toString('utf8');
        const document = await page.evaluate(content => {
            const parsed = new DOMParser().parseFromString(content, 'application/xml');
            return {
                errors: parsed.getElementsByTagName('parsererror').length,
                rows: Array.from(parsed.getElementsByTagNameNS('*', 'Row')).map(row =>
                    Array.from(row.getElementsByTagNameNS('*', 'Data')).map(cell => cell.textContent)
                ),
            };
        }, xml);
        expect(document.errors).toBe(0);
        expect(document.rows).toHaveLength(2);
        expect(document.rows[0]).toEqual(['ID', 'Synonyms', 'Website', 'Store View']);
        expect(document.rows[1].slice(0, 2)).toEqual([ids[1], `${marker},${marker}alt2`]);
        expect(xml).not.toContain(`${marker}alt1`);
        expect(xml).not.toContain(`${marker}alt3`);
    });

    test('a named bookmark survives reload and shares search and sorting with core', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiSort(page, 'group_id', 'DESC');
        await lokiGrid(page).getByRole('button', {name: /Default View/}).click();
        await lokiGrid(page).getByRole('button', {name: 'Save View As...'}).click();
        await lokiGrid(page).getByRole('textbox', {name: 'New View', exact: true}).fill(marker);
        await lokiUpdate(page, () => lokiGrid(page).getByRole('textbox', {name: 'New View', exact: true}).press('Enter'));
        await expect(lokiGrid(page).locator('[data-role="active-view"]')).toHaveText(marker);
        await page.reload();
        await waitForLokiGrid(page);
        await expect(lokiGrid(page).locator('[data-role="active-view"]')).toHaveText(marker);
        await expect(lokiGrid(page).getByRole('textbox', {name: 'Search by keyword'})).toHaveValue(marker);
        await expect.poll(() => lokiRowIds(page)).toEqual([...ids].reverse());
        await gotoMenuLink(page, CORE_MENU);
        await expect.poll(() => coreRowIds(page, NAMESPACE)).toEqual([...ids].reverse());
    });

    test('Reset restores saved values and Back discards unsaved edits by keyboard', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator(`tr[data-item-id="${ids[0]}"] [data-action="edit"] a`).click();
        await waitForLokiForm(page);
        const editUrl = page.url();
        const synonyms = form(page).locator('textarea[data-name="synonyms"]');
        const scope = form(page).getByRole('combobox', {name: 'Scope', exact: true});
        const alternative = await scope.locator('option').evaluateAll(options =>
            options.map(option => (option as HTMLOptionElement).value).find(value => value !== '0:0')
        );
        expect(alternative).toBeTruthy();
        await synonyms.fill(`${marker}draft,${marker}unsaved`);
        await scope.selectOption(alternative!);
        await form(page).getByTitle('Reset', {exact: true}).press('Enter');
        await expect(synonyms).toHaveValue(`${marker},${marker}alt1`);
        await expect(scope).toHaveValue('0:0');
        expect(getGroups(marker)[ids[0]]).toBe(`${marker},${marker}alt1`);
        await synonyms.fill(`${marker}abandoned,${marker}unsaved`);
        await form(page).getByTitle('Back', {exact: true}).press('Enter');
        await waitForLokiGrid(page);
        await page.goto(editUrl);
        await waitForLokiForm(page);
        await expect(synonyms).toHaveValue(`${marker},${marker}alt1`);
        await expect(scope).toHaveValue('0:0');
        expect(getGroups(marker)[ids[0]]).toBe(`${marker},${marker}alt1`);
    });

    test('a deleted group link returns to the listing with a missing-group message', async ({page}) => {
        await lokiSearch(page, marker);
        const href = await lokiGrid(page).locator(`tr[data-item-id="${ids[0]}"] [data-action="edit"] a`).getAttribute('href');
        expect(href).toBeTruthy();
        sql(`DELETE FROM search_synonyms WHERE group_id = ${ids[0]}`);
        await page.goto(href!);
        await expect(page.getByText('This synonyms group no longer exists.', {exact: true})).toBeVisible();
        await expect(page).toHaveURL(/\/loki_search_synonyms\/index\/index\//);
        await expect(form(page)).toHaveCount(0);
        await waitForLokiGrid(page);
        await lokiSearch(page, marker);
        await expect.poll(() => lokiRowIds(page)).toEqual(ids.slice(1));
        expect(Object.keys(getGroups(marker))).toEqual(ids.slice(1));
    });

    test('an edit that overlaps another group is rejected without merging and keeps the entered terms', async ({page}) => {
        test.fixme(true, 'Rejected-input recovery is verified by Test/Integration/FormRecoveryTest.php; in the Hersir browser runtime the form data provider plugin is not invoked (no interceptor is generated), so this scenario is not browser-verified.');
        const groupA = seedGroup([`${marker}ma1`, `${marker}ma2`]);
        const groupB = seedGroup([`${marker}mb1`, `${marker}mb2`]);
        await lokiSearch(page, `${marker}mb1`);
        await lokiGrid(page).locator(`tr[data-item-id="${groupB}"] [data-action="edit"] a`).click();
        await waitForLokiForm(page);

        const synonyms = form(page).locator('textarea[data-name="synonyms"]');
        await synonyms.fill(`${marker}mb1,${marker}ma2`);
        await form(page).getByRole('button', {name: 'Save and Continue Edit'}).click();

        await expect(page.getByText(/belong to 1 existing synonym group/)).toBeVisible();
        await expect(page).toHaveURL(new RegExp(`/loki_search_synonyms/index/form/group_id/${groupB}/`));
        await waitForLokiForm(page);
        await expect(synonyms).toHaveValue(`${marker}mb1,${marker}ma2`);
        expect(getGroups(marker)[groupA]).toBe(`${marker}ma1,${marker}ma2`);
        expect(getGroups(marker)[groupB]).toBe(`${marker}mb1,${marker}mb2`);

        await toggleMerge(page);
        await expect(form(page).getByRole('checkbox', {name: 'Merge existing synonyms'})).toBeChecked();
        await form(page).getByRole('button', {name: 'Save and Continue Edit'}).click();

        await expect(page.getByText('You saved the synonym group.')).toBeVisible();
        const groups = getGroups(marker);
        expect(Object.keys(groups)).toContain(groupB);
        expect(Object.keys(groups)).not.toContain(groupA);
        expect(termsOf(groups[groupB])).toEqual([`${marker}ma1`, `${marker}ma2`, `${marker}mb1`].sort());
    });

    test('a new group that overlaps another group is rejected without merging and keeps the entered terms', async ({page}) => {
        test.fixme(true, 'Rejected-input recovery is verified by Test/Integration/FormRecoveryTest.php; in the Hersir browser runtime the form data provider plugin is not invoked (no interceptor is generated), so this scenario is not browser-verified.');
        const groupA = seedGroup([`${marker}na1`, `${marker}na2`]);
        await lokiGrid(page).getByRole('button', {name: 'New Synonym Group'}).click();
        await waitForLokiForm(page);

        const synonyms = form(page).locator('textarea[data-name="synonyms"]');
        await form(page).locator('select[data-name="scope_id"]').selectOption('0:0');
        await synonyms.fill(`${marker}na2,${marker}nnew`);
        await form(page).getByRole('button', {name: 'Save Synonym Group'}).click();

        await expect(page.getByText(/belong to 1 existing synonym group/)).toBeVisible();
        await waitForLokiForm(page);
        await expect(synonyms).toHaveValue(`${marker}na2,${marker}nnew`);
        expect(getGroups(marker)[groupA]).toBe(`${marker}na1,${marker}na2`);
        expect(Object.values(getGroups(marker)).filter(value => value.includes(`${marker}nnew`))).toHaveLength(0);
    });

    test('a new group with merging enabled replaces all overlapping groups of the same scope with their union', async ({page}) => {
        const groupA = seedGroup([`${marker}ba1`, `${marker}ba2`]);
        const groupB = seedGroup([`${marker}bb1`, `${marker}bb2`]);
        const groupC = seedGroup([`${marker}bc1`, `${marker}bc2`]);
        await lokiGrid(page).getByRole('button', {name: 'New Synonym Group'}).click();
        await waitForLokiForm(page);

        await form(page).locator('select[data-name="scope_id"]').selectOption('0:0');
        await form(page).locator('textarea[data-name="synonyms"]').fill(`${marker}ba2,${marker}bb1`);
        await toggleMerge(page);
        await expect(form(page).getByRole('checkbox', {name: 'Merge existing synonyms'})).toBeChecked();
        await form(page).getByRole('button', {name: 'Save Synonym Group'}).click();

        await expect(page.getByText('You saved the synonym group.')).toBeVisible();
        const groups = getGroups(marker);
        expect(Object.keys(groups)).not.toContain(groupA);
        expect(Object.keys(groups)).not.toContain(groupB);
        expect(groups[groupC]).toBe(`${marker}bc1,${marker}bc2`);
        const merged = Object.entries(groups).filter(([id]) => ![groupC, ...ids].includes(id));
        expect(merged).toHaveLength(1);
        expect(termsOf(merged[0][1])).toEqual([`${marker}ba1`, `${marker}ba2`, `${marker}bb1`, `${marker}bb2`].sort());
    });

    test('the same terms in a different scope are not treated as a conflict', async ({page}) => {
        seedGroup([`${marker}sa1`, `${marker}sa2`]);
        await lokiGrid(page).getByRole('button', {name: 'New Synonym Group'}).click();
        await waitForLokiForm(page);

        const scope = form(page).locator('select[data-name="scope_id"]');
        const alternative = await scope.locator('option').evaluateAll(options =>
            options.map(option => (option as HTMLOptionElement).value).find(value => /^\d+:\d+$/.test(value) && value !== '0:0')
        );
        expect(alternative).toBeTruthy();
        await scope.selectOption(alternative!);
        await form(page).locator('textarea[data-name="synonyms"]').fill(`${marker}sa1,${marker}sa2`);
        await form(page).getByRole('button', {name: 'Save Synonym Group'}).click();

        await expect(page.getByText('You saved the synonym group.')).toBeVisible();
        const [website, store] = alternative!.split(':');
        const rows = sqlRows(
            `SELECT group_id, website_id, store_id FROM search_synonyms WHERE synonyms = '${marker}sa1,${marker}sa2' ORDER BY group_id`
        );
        expect(rows.map(row => `${row[1]}:${row[2]}`)).toEqual(['0:0', `${website}:${store}`]);
    });

    test('saving without synonyms is blocked and stores nothing', async ({page}) => {
        const before = Object.keys(getGroups(marker));
        await lokiGrid(page).getByRole('button', {name: 'New Synonym Group'}).click();
        await waitForLokiForm(page);
        const formUrl = page.url();

        const synonyms = form(page).locator('textarea[data-name="synonyms"]');
        await expect(synonyms).toHaveAttribute('required', '');
        await synonyms.fill('');
        await form(page).getByRole('button', {name: 'Save Synonym Group'}).click();

        await expect(page).toHaveURL(formUrl);
        await expect(page.getByText('You saved the synonym group.')).toHaveCount(0);
        expect(Object.keys(getGroups(marker))).toEqual(before);
    });

    test('the merge switch has an accessible name and is off by default', async ({page}) => {
        await lokiGrid(page).getByRole('button', {name: 'New Synonym Group'}).click();
        await waitForLokiForm(page);

        const merge = form(page).getByRole('checkbox', {name: 'Merge existing synonyms'});
        await expect(merge).toHaveCount(1);
        await expect(merge).not.toBeChecked();
    });
});
