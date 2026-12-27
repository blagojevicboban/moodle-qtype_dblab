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
 * Node unit tests for qtype_dblab JS modules, templates, strings and NoSQL bundles.
 *
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';

const repoRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const read = (rel) => fs.readFileSync(path.join(repoRoot, rel), 'utf8');

test('non-lazy entry points do not statically import heavy workspaces or edit-lazy', () => {
    const attempt = read('amd/src/attempt.js');
    const edit = read('amd/src/edit.js');

    assert.doesNotMatch(attempt, /import\s+\{[^}]*\}\s+from\s+['"]filter_dblab\/ui\//);
    assert.match(attempt, /import\(['"]filter_dblab\/ui\/workspace-lazy['"]\)/);
    assert.match(attempt, /import\(['"]filter_dblab\/ui\/nosql_workspace-lazy['"]\)/);
    assert.match(attempt, /import\(['"]filter_dblab\/ui\/er_editor-lazy['"]\)/);
    assert.match(attempt, /import\(['"]filter_dblab\/ui\/server_workspace-lazy['"]\)/);

    assert.doesNotMatch(edit, /from\s+['"].*edit-lazy['"]/);
    assert.match(edit, /import\(['"]qtype_dblab\/edit-lazy['"]\)/);
});

test('test_builder.mustache contains every group referenced by edit-lazy.js', () => {
    const tpl = read('templates/test_builder.mustache');
    const js = read('amd/src/edit-lazy.js');
    for (const group of ['sql', 'dml', 'normalization', 'nosql', 'routine', 'jsononly']) {
        assert.ok(tpl.includes(`data-tb-group="${group}"`), `missing group ${group} in template`);
        assert.ok(js.includes(`'${group}'`), `missing group ${group} in edit-lazy.js`);
    }
    assert.ok(tpl.includes('data-tb="test-btn"'), 'missing test grading button');
});

test('all qtype_dblab string keys used in template and JS exist in en, sr_lt and sr_cr', () => {
    const tpl = read('templates/test_builder.mustache');
    const js = read('amd/src/edit-lazy.js');
    const keys = new Set();
    for (const m of tpl.matchAll(/\{\{#str\}\}\s*([a-z0-9_]+)\s*,\s*qtype_dblab\s*\{\{\/str\}\}/g)) {
        keys.add(m[1]);
    }
    for (const m of js.matchAll(/getString\(\s*['"]([a-z0-9_]+)['"]\s*,\s*['"]qtype_dblab['"]\s*\)/g)) {
        keys.add(m[1]);
    }
    assert.ok(keys.size >= 15, `expected >= 15 string keys, got ${keys.size}`);

    for (const lang of ['en', 'sr_lt', 'sr_cr']) {
        const content = read(`lang/${lang}/qtype_dblab.php`);
        for (const key of keys) {
            assert.ok(
                content.includes(`$string['${key}']`),
                `missing $string['${key}'] in lang/${lang}/qtype_dblab.php`
            );
        }
    }
});

test('NoSQL bundles and datasets.json are present and cover all 18 EN/SR datasets', () => {
    for (const f of ['mongo_bundle.mjs', 'kv_bundle.mjs', 'graph_bundle.mjs', 'datasets.json']) {
        const full = path.join(repoRoot, 'classes/local/nosql', f);
        assert.ok(fs.existsSync(full), `missing ${f}`);
        assert.ok(fs.statSync(full).size > 1000, `${f} unexpectedly small`);
    }
    const datasets = JSON.parse(read('classes/local/nosql/datasets.json'));
    const ids = Object.keys(datasets);
    assert.equal(ids.length, 18);
    for (const id of ['skola_doc', 'school_doc', 'kes_sesije', 'session_cache', 'drustvena_mreza', 'social_network']) {
        assert.ok(datasets[id] && datasets[id].script, `missing dataset ${id}`);
    }
});
