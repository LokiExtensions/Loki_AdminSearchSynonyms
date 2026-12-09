import {expect, Page, test} from '@playwright/test';
import {adminLogin, gotoMenuLink, sql} from './helpers/admin';
import {
    coreRowIds,
    createMarker,
    lokiGrid,
    lokiRowIds,
    lokiSearch,
    resetBookmarks,
    sqlRows,
    waitForLokiForm,
    waitForLokiGrid,
} from './helpers/grid';

const NAMESPACE = 'search_synonyms_grid';
const LOKI_MENU = 'loki_search_synonyms/index/index/';
const CORE_MENU = 'search/synonyms/index/';

test.describe.configure({mode: 'serial'});

function seedGroups(marker: string, count: number): string[] {
    const ids: string[] = [];
    for (let i = 1; i <= count; i++) {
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
});
