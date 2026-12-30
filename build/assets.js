import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';

export const plugin = 'plg_system_yooswjprojects';
export const manifest = 'yooswjprojects.xml';
export const registry = 'media/joomla.asset.json';
export const versionTag = /<version>([^<]+)<\/version>/;

export function manifestVersion() {
  const version = readFileSync(manifest, 'utf8').match(versionTag)?.[1];
  if (!version) throw new Error('В манифесте отсутствует версия.');
  return version;
}

export function pickerName(version) {
  const hash = createHash('sha256').update(version === '__DEV__' ? '0.0.0' : version).digest('hex');
  return `projects-picker.${hash.slice(0, 12)}`;
}

export function assetRegistry(version) {
  return {
    $schema: 'https://developer.joomla.org/schemas/json-schema/web_assets.json',
    name: plugin,
    version: version === '__DEV__' ? '0.0.0' : version,
    description: `Web assets for ${plugin}`,
    assets: [{
      name: `${plugin}.projects-picker`,
      type: 'script',
      uri: `${plugin}/${pickerName(version)}.js`,
      version: version === '__DEV__' ? 'auto' : version,
    }],
  };
}
