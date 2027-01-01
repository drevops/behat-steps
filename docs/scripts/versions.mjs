// Adds the docs of the other major version to the site, or removes them with
// '--clean'.

import path from 'node:path';
import sidebars from '../sidebars.js';
import { clean, generate } from '../src/versions.js';

const docsDir = path.resolve(import.meta.dirname, '..');

if (process.argv.includes('--clean')) {
  clean(docsDir);
  console.log('Removed the docs of the other major version.');
} else {
  const added = generate(process.env, docsDir, sidebars);
  console.log(added ? `Added ${added.pages} files of the ${added.name} docs from the tag ${added.ref}.` : 'The other major version has no release, so the site holds 1 version.');
}
