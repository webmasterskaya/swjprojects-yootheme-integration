import fs from 'node:fs'
import path from 'node:path'
import { spawnSync } from 'node:child_process'
import { assetRegistry, manifest, manifestVersion, pickerName, plugin, registry, versionTag } from './assets.js'

function releaseVersion () {
  let version = process.env.VERSION
  if (!version) {
    const git = spawnSync('git', ['describe', '--tags', '--always'], { encoding: 'utf8' })
    version = git.status === 0 ? git.stdout.trim() : 'dev'
  }
  version = version.replace(/^v(?=\d)/, '')
  if (!/^[a-zA-Z0-9][a-zA-Z0-9_.+-]*$/.test(version)) {
    throw new Error('Некорректная версия плагина.')
  }
  return version
}

function updateVersion () {
  const version = releaseVersion()
  const xml = fs.readFileSync(manifest, 'utf8')
  if (!versionTag.test(xml)) throw new Error('В манифесте отсутствует версия.')

  // The postbuild script creates the registry on a fresh checkout.
  if (fs.existsSync(registry)) {
    const data = JSON.parse(fs.readFileSync(registry, 'utf8'))
    data.version = version
    for (const asset of data.assets) asset.version = version
    fs.writeFileSync(registry, JSON.stringify(data, null, 2))
  }
  fs.writeFileSync(manifest, xml.replace(versionTag, `<version>${version}</version>`))
  console.log(`${plugin} ${version}`)
}

async function writeAssets () {
  const { default: Ajv } = await import('ajv')
  const version = manifestVersion()
  const bundle = pickerName(version)
  const data = assetRegistry(version)
  const response = await fetch(data.$schema)
  if (!response.ok) throw new Error(`Не удалось загрузить схему Joomla: ${response.status}`)
  // Joomla's schema escapes underscores, which is invalid with the RegExp "u" flag.
  const ajv = new Ajv({ strict: false, unicodeRegExp: false })
  if (!ajv.validate(await response.json(), data)) {
    throw new Error(`Ошибка в ${registry}: ${ajv.errorsText()}`)
  }

  const files = [`${bundle}.js`, `${bundle}.min.js`]
  for (const file of files) fs.accessSync(path.join('media/js', file))
  fs.writeFileSync(registry, JSON.stringify(data, null, 2))
  for (const file of fs.readdirSync('media/js')) {
    if (/^projects-picker\.[a-f0-9]{12}(?:\.min)?\.js$/.test(file) && !files.includes(file)) {
      fs.unlinkSync(path.join('media/js', file))
    }
  }
}

async function artifact () {
  const { zipSync } = await import('fflate')
  const version = manifestVersion()
  const data = JSON.parse(fs.readFileSync(registry, 'utf8'))
  const bundle = pickerName(version)
  const picker = data.assets.find(asset => asset.name === `${plugin}.projects-picker`)
  if (version === '__DEV__' || (process.env.VERSION && version !== releaseVersion()) ||
      data.name !== plugin || data.version !== version || picker?.version !== version ||
      picker.uri !== `${plugin}/${bundle}.js`) {
    throw new Error('Версии манифеста и ресурсов должны совпадать. Выполните make build-package.')
  }

  const files = [manifest, registry, `media/js/${bundle}.js`, `media/js/${bundle}.min.js`]
  for (const [dir, extension] of [['services', '.php'], ['src', '.php'], ['media/languages', '.json']]) {
    for (const entry of fs.readdirSync(dir, { recursive: true, withFileTypes: true })) {
      if (entry.isFile() && entry.name.endsWith(extension)) {
        files.push(path.join(entry.parentPath, entry.name).split(path.sep).join('/'))
      }
    }
  }

  const entries = Object.fromEntries(files.sort().map(file => [file, fs.readFileSync(file)]))
  const output = path.join(process.env.DIST_DIR || 'dist', `${plugin}.zip`)
  fs.mkdirSync(path.dirname(output), { recursive: true })
  fs.writeFileSync(output, zipSync(entries))
  console.log(`${output} (${version}, ${files.length} файлов)`)
}

if (process.argv[2] === 'update-version') updateVersion()
else if (process.argv[2] === 'assets') await writeAssets()
else if (process.argv[2] === 'artifact') await artifact()
else throw new Error('Укажите update-version, assets или artifact.')
