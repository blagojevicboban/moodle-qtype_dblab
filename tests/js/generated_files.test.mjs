// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * The files generated from filter_dblab are fresh: without this check the question type would grade with an old engine or
 * with other data than the students see.
 *
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {dirname, join} from 'node:path';
import {fileURLToPath} from 'node:url';
import {filterDir, generate, loadFromFilter} from './nosql_bundles.mjs';

const local = join(dirname(fileURLToPath(import.meta.url)), '../../classes/local');
const read = (name) => readFileSync(join(local, name), 'utf8').replace(/\r\n/g, '\n');
const filter = filterDir();
// A check that is skipped in silence checks nothing, so CI must have the filter.
const skip = filter || process.env.CI ? false : 'filter_dblab is not next to this checkout (set FILTER_DBLAB)';

test('NoSQL bundles and datasets.json are the ones filter_dblab generates', {skip}, async() => {
    assert.ok(filter, 'filter_dblab not found');
    const files = await generate(filter);
    assert.equal(Object.keys(files).length, 4);
    for (const [name, text] of Object.entries(files)) {
        assert.ok(text.length < 64000 || name === 'datasets.json', `${name} is over the limit of the runner`);
        assert.ok(read(`nosql/${name}`) === text, `${name} is stale: run devtools/bundle-nosql.mjs`);
    }
});

test('the SQLite datasets of datasets.php are those of filter_dblab', {skip}, async() => {
    const {DATASETS} = await loadFromFilter(filter, 'datasets-lazy');
    const php = read('datasets.php');
    const scripts = new Map([...php.matchAll(/^        '([a-z_]+)' => '((?:CREATE|--)(?:[^'\\]|\\.)*)',$/gms)]
        .map((m) => [m[1], m[2].replace(/\\(['\\])/g, '$1')]));
    assert.deepEqual([...scripts.keys()].sort(), Object.keys(DATASETS).sort());
    for (const [id, dataset] of Object.entries(DATASETS)) {
        assert.ok(scripts.get(id).trim() === dataset.sql.trim(), `the script of ${id} is stale: run devtools/gen-dblab-en.mjs`);
    }
});
