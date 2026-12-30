import {expect, Locator, Page} from '@playwright/test';
import {randomBytes} from 'node:crypto';
import {sql} from './admin';

export function createMarker(): string {
    return 'lokiqa' + randomBytes(5).toString('hex').replace(/[0-9]/g, c => 'ghijklmnop'[Number(c)]);
}

export function resetBookmarks(namespace: string): void {
    sql(`DELETE FROM ui_bookmark WHERE namespace = '${namespace}'`);
}

export function sqlRows(query: string): string[][] {
    return sql(query).split('\n').filter(row => /^\d+\t/.test(row) || /^\d+$/.test(row)).map(row => row.split('\t'));
}

export function lokiGrid(page: Page): Locator {
    return page.locator('.loki-grid');
}

export async function lokiRowIds(page: Page): Promise<string[]> {
    return lokiGrid(page).locator('tbody tr.data-row').evaluateAll(
        rows => rows.map(row => row.getAttribute('data-item-id') || '')
    );
}

export async function lokiTotal(page: Page): Promise<number> {
    const text = await lokiGrid(page).getByText(/records found/).first().innerText();
    return Number((text.match(/(\d+)/) || ['0', '0'])[1]);
}

export async function waitForLokiGrid(page: Page): Promise<void> {
    await expect(lokiGrid(page).locator('table.data-grid')).toBeVisible();
    await page.waitForFunction(() => {
        const grid = document.querySelector('.loki-grid') as (Element & {_x_dataStack?: unknown[]}) | null;
        return !!grid && Array.isArray(grid._x_dataStack) && grid._x_dataStack.length > 0;
    });
}

export async function waitForLokiForm(page: Page): Promise<void> {
    await expect(page.locator('.loki-form')).toBeVisible();
    await page.waitForFunction(() => {
        const form = document.querySelector('.loki-form') as (Element & {_x_dataStack?: unknown[]}) | null;
        return !!form && Array.isArray(form._x_dataStack) && form._x_dataStack.length > 0;
    });
}

export async function waitForLokiGridIdle(page: Page): Promise<void> {
    await page.waitForFunction(() => {
        const grid = document.querySelector('.loki-grid') as (Element & {
            _x_dataStack?: Array<{loading?: boolean}>;
        }) | null;
        return !!grid && Array.isArray(grid._x_dataStack) && grid._x_dataStack.length > 0 && grid._x_dataStack[0].loading !== true;
    });
}

export async function lokiUpdate(page: Page, action: () => Promise<unknown>): Promise<void> {
    await waitForLokiGridIdle(page);
    const response = page.waitForResponse(
        response => response.url().includes('/loki_components/index/html/') && response.request().method() === 'POST'
    );
    await action();
    expect((await response).status()).toBe(200);
    await waitForLokiGridIdle(page);
}

export async function lokiSearch(page: Page, keyword: string): Promise<void> {
    const search = lokiGrid(page).locator('#grid-search');
    await waitForLokiGridIdle(page);
    if ((await search.inputValue()) === keyword) {
        return;
    }
    await search.fill(keyword);
    await lokiUpdate(page, () => search.press('Enter'));
    await expect(lokiGrid(page).locator('#grid-search')).toHaveValue(keyword);
}

export async function lokiSort(page: Page, column: string, direction: 'ASC' | 'DESC'): Promise<void> {
    const header = lokiGrid(page).locator(`th[data-column="${column}"]`);
    for (let i = 0; i < 2; i++) {
        const className = await header.getAttribute('class') || '';
        if ((direction === 'ASC' && className.includes('_ascend')) || (direction === 'DESC' && className.includes('_descend'))) {
            return;
        }
        await lokiUpdate(page, () => header.click());
    }
}

export function coreGrid(page: Page, namespace: string): Locator {
    return page.locator(`.admin__data-grid-outer-wrap[data-bind*="${namespace}.${namespace}"]`);
}

export async function waitForCoreGrid(page: Page, namespace: string): Promise<void> {
    await expect(coreGrid(page, namespace).locator('.admin__data-grid-wrap table.data-grid:visible')).toHaveCount(1, {timeout: 30000});
    await expect(page.locator('.admin__data-grid-loading-mask:visible')).toHaveCount(0, {timeout: 30000});
}

/**
 * IDs in the first data column of the core grid (the column after the row checkboxes)
 */
export async function coreRowIds(page: Page, namespace: string, hasCheckboxes = true): Promise<string[]> {
    await waitForCoreGrid(page, namespace);
    const column = hasCheckboxes ? 2 : 1;
    return coreGrid(page, namespace).locator('.admin__data-grid-wrap table.data-grid tbody tr.data-row').evaluateAll(
        (rows, column) => rows.map(row => (row.querySelector(`td:nth-child(${column}) .data-grid-cell-content`)?.textContent || '').trim()),
        column
    );
}

export async function coreTotal(page: Page, namespace: string): Promise<number> {
    await waitForCoreGrid(page, namespace);
    const text = await coreGrid(page, namespace).locator('.admin__control-support-text').first().innerText();
    return Number((text.match(/(\d+)/) || ['0', '0'])[1]);
}
