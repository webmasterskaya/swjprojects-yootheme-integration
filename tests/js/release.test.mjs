import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { unzipSync, strFromU8 } from 'fflate';
import { assetRegistry, pickerName } from '../../build/assets.js';

const cli = fileURLToPath(new URL('../../build/release.js', import.meta.url));
const plugin = 'plg_system_yooswjprojects';

test('the development build keeps the registered Joomla script and automatic version', () => {
    const data = assetRegistry('__DEV__');
    assert.equal(data.version, '0.0.0');
    assert.equal(data.assets[0].version, 'auto');
    assert.equal(data.assets[0].uri, `${plugin}/projects-picker.f0b8c77d978d.js`);
});

test('a release replaces the version, excludes old assets and packs only installable files', (t) => {
    const cwd = mkdtempSync(join(tmpdir(), 'swj release '));
    t.after(() => rmSync(cwd, { force: true, recursive: true }));
    const write = (name, data) => writeFileSync(join(cwd, name), data);
    const run = (command, version) => execFileSync(process.execPath, [cli, command], {
        cwd, env: { ...process.env, VERSION: version, DIST_DIR: 'release files' }, stdio: 'pipe',
    });
    for (const dir of ['media/languages/editor', 'media/js', 'src/Extension', 'services']) {
        mkdirSync(join(cwd, dir), { recursive: true });
    }
    write('yooswjprojects.xml', '<extension><version>__DEV__</version></extension>');
    write('services/provider.php', '<?php');
    write('src/Extension/Plugin.php', '<?php');
    write('media/languages/editor/ru_RU.json', '{}');
    write('media/js/projects-picker.old.min.js', 'obsolete');
    write('.env', 'excluded');
    write('src/notes.txt', 'excluded');

    const version = '1.2.3-beta.1';
    const data = assetRegistry(version);
    data.version = '0.0.0';
    write('media/joomla.asset.json', JSON.stringify(data));
    const bundle = 'media/js/' + pickerName(version);
    write(bundle + '.js', 'source');
    write(bundle + '.min.js', 'minified');

    run('update-version', 'v' + version);
    run('artifact', version);
    const zip = unzipSync(readFileSync(join(cwd, 'release files', plugin + '.zip')));
    assert.deepEqual(Object.keys(zip).sort(), [
        'yooswjprojects.xml', 'services/provider.php', 'src/Extension/Plugin.php',
        'media/languages/editor/ru_RU.json', 'media/joomla.asset.json', bundle + '.js', bundle + '.min.js',
    ].sort());
    assert.match(strFromU8(zip['yooswjprojects.xml']), /<version>1\.2\.3-beta\.1<\/version>/);
    const assets = JSON.parse(strFromU8(zip['media/joomla.asset.json']));
    assert.equal(assets.version, version);
    assert.equal(assets.assets[0].version, version);

    assert.throws(() => run('update-version', '../invalid'));
    run('update-version', '2.0.0');
    assert.throws(() => run('artifact', '2.0.0'), /make build-package/);
});
