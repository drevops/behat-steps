import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const REPOSITORY_URL = 'https://github.com/drevops/behat-steps';

// The branch that holds each major version the site serves.
export const BRANCHES = { 4: '4.x', 5: 'main' };

// Describes the added version: its name, its Git ref and the files of the
// repository at that ref.
const MANIFEST = 'versioned_files.json';

// Docusaurus reads the versions from these names.
export const GENERATED = ['versioned_docs', 'versioned_sidebars', MANIFEST, 'versions.json'];

const CONTENT = 'docs/content/';

const MAX_BUFFER = 64 * 1024 * 1024;

// Returns the major version of the checkout, from the released tag or the
// branch. Any other ref, such as a feature branch, counts as 'main'.
export const checkoutMajor = (env) => {
  const ref = env.RELEASE_VERSION || env.DOCS_BRANCH || 'main';
  const [, major] = ref.match(/^(\d+)\.(?:x$|\d+\.\d+)/) || [null, Object.keys(BRANCHES).find((key) => BRANCHES[key] === 'main')];

  if (!Object.hasOwn(BRANCHES, major)) {
    throw new Error(`"${ref}" is of major version ${major}, which the site does not serve. Expected 1 of: ${Object.keys(BRANCHES).join(', ')}.`);
  }

  return Number(major);
};

export const otherMajor = (major) => Number(Object.keys(BRANCHES).find((key) => Number(key) !== major));

// Returns the newest tag of a major version in the output of 'git ls-remote',
// or undefined. A pre-release counts only without a stable release.
export const newestTag = (output, major) => {
  const tags = Array.from(output.matchAll(/\trefs\/tags\/((\d+)\.\d+\.\d+(-[0-9A-Za-z.-]+)?)$/gm))
    .filter((match) => Number(match[2]) === major)
    .map(([, name, , suffix]) => ({ name, isStable: suffix === undefined }))
    .sort((a, b) => b.name.localeCompare(a.name, 'en', { numeric: true }));

  return (tags.find(({ isStable }) => isStable) || tags[0])?.name;
};

export const clean = (docsDir) => {
  GENERATED.forEach((target) => fs.rmSync(path.join(docsDir, target), { recursive: true, force: true }));
};

// Writes the pages of the other major version, from its newest tag, where
// Docusaurus reads versioned docs. Returns null when it has no tag.
export const generate = (env, docsDir, sidebars) => {
  const git = (args, options = { encoding: 'utf8' }) => execFileSync('git', ['-C', docsDir, ...args], { maxBuffer: MAX_BUFFER, ...options });

  clean(docsDir);

  const major = otherMajor(checkoutMajor(env));
  const ref = newestTag(git(['ls-remote', '--tags', '--refs', 'origin']), major);

  if (!ref) {
    return null;
  }

  git(['fetch', '--quiet', '--no-tags', '--depth=1', 'origin', `refs/tags/${ref}`]);
  const commit = git(['rev-parse', 'FETCH_HEAD^{commit}']).trim();
  const files = git(['ls-tree', '-r', '-z', '--name-only', '--full-tree', commit]).split('\0').filter(Boolean);
  const pages = files.filter((file) => file.startsWith(CONTENT));

  if (pages.length === 0) {
    throw new Error(`The tag ${ref} holds no pages in ${CONTENT}.`);
  }

  const name = `${major}.x`;

  const write = (file, content) => {
    const target = path.join(docsDir, file);
    fs.mkdirSync(path.dirname(target), { recursive: true });
    fs.writeFileSync(target, content);
  };

  pages.forEach((page) => write(`versioned_docs/version-${name}/${page.slice(CONTENT.length)}`, git(['show', `${commit}:${page}`], {})));
  write(`versioned_sidebars/version-${name}-sidebars.json`, JSON.stringify(sidebars));
  write(MANIFEST, JSON.stringify({ name, ref, files }));
  write('versions.json', JSON.stringify([name]));

  return { name, ref, pages: pages.length };
};

// Returns the version settings of the site. The checkout is served from the
// root, and the generated version, when there is one, under '/v<major>'.
export const versionSettings = (env, docsDir) => {
  const own = checkoutMajor(env);
  const other = otherMajor(own);
  const editUrl = ({ version, docPath }) => `${REPOSITORY_URL}/edit/${BRANCHES[version === 'current' ? own : other]}/${CONTENT}${docPath}`;

  if (!fs.existsSync(path.join(docsDir, MANIFEST))) {
    return { docs: { editUrl }, links: [], navbarItems: [] };
  }

  const { name, ref, files } = JSON.parse(fs.readFileSync(path.join(docsDir, MANIFEST), 'utf8'));

  if (name !== `${other}.x`) {
    throw new Error(`The generated docs are of ${name}, but this build needs ${other}.x. Run "npm run versions" with the variables of the build.`);
  }

  return {
    docs: {
      editUrl,
      lastVersion: 'current',
      versions: {
        current: { label: `${own}.x`, banner: 'none', badge: false },
        // Only a pre-release has a suffix. The 'unmaintained' banner of
        // Docusaurus doesn't fit an older major, which can still receive fixes.
        [name]: { label: name, path: `v${other}`, banner: ref.includes('-') ? 'unreleased' : 'none', badge: true },
      },
    },
    links: [{ contentDir: path.join(docsDir, 'versioned_docs', `version-${name}`), ref, files }],
    navbarItems: [{ type: 'docsVersionDropdown', position: 'right' }],
  };
};
