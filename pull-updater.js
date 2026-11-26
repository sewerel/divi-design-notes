const fs = require('fs');
const path = require('path');

const src = 'D:/projects/.shared/powdithemes-updater/powdithemes-updater.php';
const dest = path.join(__dirname, 'api', 'powdithemes-updater.php');

fs.copyFile(src, dest, (err) => {
  if (err) {
    console.error('Failed to copy updater:', err);
    process.exit(1);
  }
  console.log(`Copied updater to ${dest}`);
});
