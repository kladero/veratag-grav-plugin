// Deterministic ZIP serializer and safe file enumerator; Node standard library only.
import {readFileSync,readdirSync,lstatSync,mkdirSync,writeFileSync,existsSync} from 'node:fs';
import path from 'node:path';
import {deflateRawSync} from 'node:zlib';
const TEXT_EXT = new Set(['.php','.js','.mjs','.jsx','.ts','.tsx','.css','.json','.md','.txt','.html','.svg','.xml','.sql','.yaml','.yml']);
export function readVersion(root) {
  const pkg = JSON.parse(readFileSync(path.join(root,'package.json'),'utf8'));
  const lock = JSON.parse(readFileSync(path.join(root,'package-lock.json'),'utf8'));
  if (!/^\d+\.\d+\.\d+$/.test(pkg.version) || pkg.version !== lock.version ||
      pkg.version !== lock.packages?.['']?.version) throw new Error('Version is inconsistent across npm manifests');
  const composer = JSON.parse(readFileSync(path.join(root,'composer.json'),'utf8'));
  if (Object.hasOwn(composer,'version')) throw new Error('Plugin Composer manifest must not contain version');
  if (composer.extra?.['installer-name'] !== 'veratag') throw new Error('Invalid Grav installer name');
  return pkg.version;
}
export function normalize(name, bytes) {
  if (TEXT_EXT.has(path.extname(name).toLowerCase())) {
    return Buffer.from(bytes.toString("utf8").replace(/\r\n?/g, "\n"), "utf8");
  }
  return bytes;
}
function children(folder, prefix = "") {
  if (!existsSync(folder)) throw new Error(`Missing directory: ${folder}`);
  const entries = [];
  for (const name of readdirSync(folder).sort()) {
    if (name === ".DS_Store" || name === "Thumbs.db") continue;
    const full = path.join(folder, name);
    const rel = prefix ? `${prefix}/${name}` : name;
    const stat = lstatSync(full);
    if (stat.isSymbolicLink())
      throw new Error(`Refusing symlink in release: ${full}`);
    if (stat.isDirectory()) entries.push(...children(full, rel));
    else if (stat.isFile())
      entries.push({ path: rel, bytes: normalize(rel, readFileSync(full)) });
    else throw new Error(`Unsupported file type in release: ${full}`);
  }
  return entries;
}
export function filesIn(folder, prefix) {
  return children(folder).map((item) => ({
    path: `${prefix}/${item.path}`,
    bytes: item.bytes,
  }));
}
export function entry(filePath, name) {
  if (!existsSync(filePath))
    throw new Error(`Missing release input: ${filePath}`);
  return { path: name, bytes: normalize(name, readFileSync(filePath)) };
}
export function textEntry(name, data) {
  return { path: name, bytes: normalize(name, Buffer.from(data, "utf8")) };
}
export function assertAdminRuntimeAssets(items, base = 'veratag') {
  const prefix = `${base}/assets/admin/`;
  const runtimeAssets = items
    .map((item) => item.path)
    .filter((name) => name.startsWith(prefix) && /\.(?:css|js)$/i.test(name))
    .map((name) => name.slice(prefix.length))
    .sort();
  const expected = ['veratag-admin-ui.css','veratag-admin-ui.js'];
  if (runtimeAssets.length !== expected.length ||
      runtimeAssets.some((name,index) => name !== expected[index])) {
    throw new Error(`Grav admin runtime must contain exactly ${expected.join(', ')}; found ${runtimeAssets.join(', ') || 'none'}`);
  }
}
function checkRelative(name) {
  if (
    !name ||
    name.startsWith("/") ||
    /^[A-Za-z]:/.test(name) ||
    name.includes("\\") ||
    name.split("/").some((p) => p === ".." || p === "." || !p)
  ) {
    throw new Error(`Unsafe ZIP path: ${name}`);
  }
}
// ZIP with a native plugin directory; sorted names, 2020-01-01 timestamps, no filesystem metadata.
// CRC32 and ZIP local/central headers are written using the Node standard library only.
const CRC_TABLE = Uint32Array.from({ length: 256 }, (_, k) => {
  let c = k;
  for (let n = 0; n < 8; n++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
  return c >>> 0;
});
function crc32(bytes) {
  let c = 0xffffffff;
  for (const b of bytes) c = CRC_TABLE[(c ^ b) & 255] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}
export function zipEntries(items, output) {
  const names = new Set();
  const locals = [],
    centrals = [];
  let offset = 0;
  for (const { path: filename, bytes } of [...items].sort((a, b) =>
    a.path.localeCompare(b.path, "en"),
  )) {
    checkRelative(filename);
    if (names.has(filename)) throw new Error(`Duplicate ZIP file: ${filename}`);
    names.add(filename);
    const name = Buffer.from(filename, "utf8");
    const data = deflateRawSync(bytes, { level: 9 });
    const crc = crc32(bytes);
    if (
      name.length > 65535 ||
      bytes.length > 0xffffffff ||
      data.length > 0xffffffff ||
      offset > 0xffffffff
    ) {
      throw new Error("ZIP64 is not supported by this small release builder.");
    }
    const local = Buffer.alloc(30);
    local.writeUInt32LE(0x04034b50, 0);
    local.writeUInt16LE(20, 4);
    local.writeUInt16LE(0x0800, 6);
    local.writeUInt16LE(8, 8);
    local.writeUInt16LE(0, 10);
    local.writeUInt16LE(((2020 - 1980) << 9) | (1 << 5) | 1, 12);
    local.writeUInt32LE(crc, 14);
    local.writeUInt32LE(data.length, 18);
    local.writeUInt32LE(bytes.length, 22);
    local.writeUInt16LE(name.length, 26);
    locals.push(local, name, data);
    const central = Buffer.alloc(46);
    central.writeUInt32LE(0x02014b50, 0);
    central.writeUInt16LE((3 << 8) | 20, 4);
    central.writeUInt16LE(20, 6);
    central.writeUInt16LE(0x0800, 8);
    central.writeUInt16LE(8, 10);
    central.writeUInt16LE(0, 12);
    central.writeUInt16LE(((2020 - 1980) << 9) | (1 << 5) | 1, 14);
    central.writeUInt32LE(crc, 16);
    central.writeUInt32LE(data.length, 20);
    central.writeUInt32LE(bytes.length, 24);
    central.writeUInt16LE(name.length, 28);
    central.writeUInt32LE((0o100644 << 16) >>> 0, 38);
    central.writeUInt32LE(offset, 42);
    centrals.push(central, name);
    offset += local.length + name.length + data.length;
  }
  if (names.size > 65535) throw new Error("ZIP entry limit exceeded");
  const centralBytes = centrals.reduce((n, b) => n + b.length, 0);
  const end = Buffer.alloc(22);
  end.writeUInt32LE(0x06054b50, 0);
  end.writeUInt16LE(names.size, 8);
  end.writeUInt16LE(names.size, 10);
  end.writeUInt32LE(centralBytes, 12);
  end.writeUInt32LE(offset, 16);
  mkdirSync(path.dirname(output), { recursive: true });
  writeFileSync(output, Buffer.concat([...locals, ...centrals, end]));
  return output;
}

import {fileURLToPath} from 'node:url';

export function runtimeEntries(root, includeDevelopment=false) {
  const version=readVersion(root);
  const rootFiles=['veratag.php','veratag.yaml','blueprints.yaml','permissions.yaml','composer.json','README.md','CHANGELOG.md','LICENSE','TRADEMARKS.md','THIRD_PARTY_NOTICES.txt'];
  const entries=rootFiles.map(name=>entry(path.join(root,name),`veratag/${name}`));
  const blueprint=entries.find(item=>item.path==='veratag/blueprints.yaml').bytes.toString('utf8');
  if(!new RegExp(`^version: ['"]?${version.replaceAll('.','\\.')}['"]?\\s*$`,'m').test(blueprint)) throw new Error('Blueprint version does not match package version.');
  const changelog=entries.find(item=>item.path==='veratag/CHANGELOG.md').bytes.toString('utf8');
  if(!new RegExp(`^#{1,3} .*${version.replaceAll('.','\\.')}`,'m').test(changelog)) throw new Error('Native changelog version is missing.');
  for(const directory of ['src/php','admin-next','assets/admin','assets/icons','assets/logos']) entries.push(...filesIn(path.join(root,directory),`veratag/${directory}`));
  if(includeDevelopment) entries.push(...filesIn(path.join(root,'mock-data'),'veratag/mock-data'));
  for(const item of entries) if(/\.map$|\.placeholder\.txt$|(?:^|\/)(node_modules|vendor)(?:\/|$)/.test(item.path)||item.bytes.includes(Buffer.from('VERATAG-PLACEHOLDER'))) throw new Error(`Forbidden runtime entry ${item.path}`);
  assertAdminRuntimeAssets(entries);
  return entries;
}
export function buildPublic(root) {
  const version=readVersion(root); const pkg=JSON.parse(readFileSync(path.join(root,'package.json'),'utf8'));
  if(pkg.name!=='veratag-grav-plugin') throw new Error('Incorrect public package name.');
  return zipEntries(runtimeEntries(root),path.join(root,'dist',`${pkg.name}-${version}.zip`));
}
if(process.argv[1] && path.resolve(process.argv[1])===fileURLToPath(import.meta.url)) {
  if(process.argv.length!==2) throw new Error('Usage: build-zip-release.mjs');
  console.log(buildPublic(path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..')));
}
