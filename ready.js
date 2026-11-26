const fs = require('fs');
const path = require('path');
const archiver = require('archiver');
const dirName = path.basename(__dirname);
let version = 'x.x.x';
(function () {
  const data = fs.readFileSync(dirName + '.php', 'utf8');
  const pattern = /Version:\s*(?<version>[\d\.]+)/;
  const result = pattern.exec(data);
  version = result.groups.version;
  console.log('Version: ', version);
}());
fs.copyFile('changelog.txt', `D:/plugins/changelog-${dirName}-v${version}.txt`, (err) => {
  if (err) {
    console.error('Changelog error occurred:', err);
    return;
  }
  console.log(`changelog-${dirName}-v${version}.txt was copied successfully.`);
});

const baseIgnore = [
  // dependencies (root and assets/js/)
  '**/node_modules/**',
  // Node dev scripts
  'ready.js',
  'bump.js',
  'pull-updater.js',
  // front-end bundle sources and tooling: assets/js/main.js ships
  'assets/js/.parcel-cache/**',
  'assets/js/src/**',
  'assets/js/*.mjml',
  'assets/js/*.map',
  'assets/js/ready.js',
  // json anywhere (package files)
  '**/*.json',
  // developer docs (CLAUDE.md …)
  '**/*.md'
];

function createZip({ suffix, ignore }) {
  const zipPath = `D:/plugins/${dirName}-v.${version}${suffix}.zip`;
  const output = fs.createWriteStream(zipPath);
  const archive = archiver('zip');

  output.on('close', function () {
    console.log(archive.pointer() + ' total bytes');
    console.log(`File created: ${zipPath}`);
  });

  archive.on('warning', function (err) {
    if (err.code !== 'ENOENT') {
      throw err;
    }
  });

  archive.on('error', function (err) {
    throw err;
  });

  archive.glob('**', { cwd: __dirname, ignore }, { prefix: dirName });
  archive.pipe(output);
  archive.finalize();
}

// as-is zip: no updater (Elegant Themes Marketplace)
createZip({ suffix: '', ignore: [...baseIgnore, 'api/**'] });

// zip with the updater included
createZip({ suffix: 'u', ignore: baseIgnore });
