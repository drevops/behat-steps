/**
 * @jest-environment node
 */

import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import sidebars from '../../sidebars';
import { GENERATED, checkoutMajor, clean, generate, newestTag, otherMajor, versionSettings } from '../../src/versions';

const TEMP_DIR = path.resolve(__dirname, '..', '..', '..', '.artifacts', 'tmp');

const makeTempDir = () => {
  fs.mkdirSync(TEMP_DIR, { recursive: true });

  return fs.mkdtempSync(path.join(TEMP_DIR, 'docs-versions-'));
};

const write = (root, file, content) => {
  fs.mkdirSync(path.dirname(path.join(root, file)), { recursive: true });
  fs.writeFileSync(path.join(root, file), content);
};

const refs = (...tags) => tags.map((tag) => `abc\trefs/tags/${tag}\n`).join('');

describe('checkoutMajor', () => {
  test.each([
    { name: 'no variables', env: {}, expected: 5 },
    { name: 'the main branch', env: { DOCS_BRANCH: 'main' }, expected: 5 },
    { name: 'the 4.x branch', env: { DOCS_BRANCH: '4.x' }, expected: 4 },
    { name: 'a feature branch that names a version', env: { DOCS_BRANCH: 'feature/4.x' }, expected: 5 },
    { name: 'a release', env: { RELEASE_VERSION: '4.5.0' }, expected: 4 },
    { name: 'a pre-release', env: { RELEASE_VERSION: '5.0.0-rc1' }, expected: 5 },
    { name: 'a release over a branch', env: { RELEASE_VERSION: '4.5.0', DOCS_BRANCH: 'main' }, expected: 4 },
  ])('reads $name', ({ env, expected }) => {
    expect(checkoutMajor(env)).toBe(expected);
  });

  test('rejects a major version the site does not serve', () => {
    expect(() => checkoutMajor({ RELEASE_VERSION: '3.14.4' })).toThrow('"3.14.4" is of major version 3');
  });
});

test.each([[4, 5], [5, 4]])('the other major version of %i is %i', (major, expected) => {
  expect(otherMajor(major)).toBe(expected);
});

describe('newestTag', () => {
  test.each([
    { name: 'no tags', tags: [], expected: undefined },
    { name: 'numeric order', tags: ['4.9.0', '4.10.0', '4.2.11'], expected: '4.10.0' },
    { name: 'another major version', tags: ['5.0.0', '4.0.0', '40.0.0'], expected: '4.0.0' },
    { name: 'a stable release over a newer pre-release', tags: ['4.4.0', '4.5.0-rc1'], expected: '4.4.0' },
    { name: 'pre-releases only', tags: ['4.0.0-rc9', '4.0.0-rc10'], expected: '4.0.0-rc10' },
    { name: 'a tag that is not a version', tags: ['4.x', 'v4.0.0'], expected: undefined },
  ])('handles $name', ({ tags, expected }) => {
    expect(newestTag(refs(...tags), 4)).toBe(expected);
  });
});

describe('generate', () => {
  let root;
  let docsDir;

  const git = (...args) => execFileSync('git', ['-C', path.join(root, 'origin'), '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', '-c', 'tag.gpgsign=false', '-c', 'core.hooksPath=/dev/null', ...args], { stdio: 'pipe' });

  const read = (file) => fs.readFileSync(path.join(docsDir, file), 'utf8');

  beforeEach(() => {
    root = makeTempDir();
    const origin = path.join(root, 'origin');

    fs.mkdirSync(origin);
    git('init', '-q', '-b', 'main');
    write(origin, 'MIGRATION.md', 'guide');
    git('add', '.');
    git('commit', '-q', '-m', 'No docs');
    git('tag', '4.0.0');
    write(origin, 'docs/content/README.md', 'v4');
    write(origin, 'docs/content/guides/flow.svg', Buffer.from([0, 255, 1]));
    git('add', '.');
    git('commit', '-q', '-m', 'v4');
    git('tag', '4.4.0');
    write(origin, 'docs/content/README.md', 'v5');
    git('commit', '-q', '-a', '-m', 'v5');

    execFileSync('git', ['clone', '-q', origin, path.join(root, 'clone')], { stdio: 'pipe' });
    docsDir = path.join(root, 'clone', 'docs');
  });

  afterEach(() => {
    fs.rmSync(root, { recursive: true, force: true });
  });

  test('adds the newest 4.x release to a 5.x checkout', () => {
    expect(generate({}, docsDir, sidebars)).toEqual({ name: '4.x', ref: '4.4.0', pages: 2 });

    expect(read('versioned_docs/version-4.x/README.md')).toBe('v4');
    expect(fs.readFileSync(path.join(docsDir, 'versioned_docs/version-4.x/guides/flow.svg'))).toEqual(Buffer.from([0, 255, 1]));
    expect(JSON.parse(read('versioned_sidebars/version-4.x-sidebars.json'))).toEqual(sidebars);
    expect(JSON.parse(read('versions.json'))).toEqual(['4.x']);
    expect(JSON.parse(read('versioned_files.json'))).toEqual({ name: '4.x', ref: '4.4.0', files: ['MIGRATION.md', 'docs/content/README.md', 'docs/content/guides/flow.svg'] });
    expect(read('content/README.md')).toBe('v5');
  });

  test('adds nothing to a 4.x checkout before a 5.x tag exists', () => {
    generate({}, docsDir, sidebars);

    expect(generate({ DOCS_BRANCH: '4.x' }, docsDir, sidebars)).toBeNull();
    expect(GENERATED.filter((file) => fs.existsSync(path.join(docsDir, file)))).toEqual([]);
  });

  test('adds the 5.x pre-release to a 4.x release', () => {
    git('tag', '5.0.0-rc1');

    expect(generate({ RELEASE_VERSION: '4.4.0' }, docsDir, sidebars)).toMatchObject({ name: '5.x', ref: '5.0.0-rc1' });
    expect(read('versioned_docs/version-5.x/README.md')).toBe('v5');
  });

  test('fails when the newest tag holds no pages', () => {
    git('tag', '-d', '4.4.0');

    expect(() => generate({}, docsDir, sidebars)).toThrow('The tag 4.0.0 holds no pages');
  });

  test('clean removes the generated files only', () => {
    generate({}, docsDir, sidebars);
    clean(docsDir);

    expect(fs.readdirSync(docsDir)).toEqual(['content']);
  });
});

describe('versionSettings', () => {
  let docsDir;

  beforeEach(() => {
    docsDir = makeTempDir();
  });

  afterEach(() => {
    fs.rmSync(docsDir, { recursive: true, force: true });
  });

  test('serves 1 version without generated docs', () => {
    expect(versionSettings({}, docsDir)).toEqual({ docs: { editUrl: expect.any(Function) }, links: [], navbarItems: [] });
  });

  test.each([
    { name: '4.x under a 5.x site', env: {}, own: '5.x', other: '4.x', ref: '4.5.0', path: 'v4', banner: 'none' },
    { name: 'a 5.x pre-release under a 4.x site', env: { DOCS_BRANCH: '4.x' }, own: '4.x', other: '5.x', ref: '5.0.0-rc1', path: 'v5', banner: 'unreleased' },
    { name: 'a stable 5.x under a 4.x site', env: { DOCS_BRANCH: '4.x' }, own: '4.x', other: '5.x', ref: '5.0.0', path: 'v5', banner: 'none' },
  ])('serves $name', ({ env, own, other, ref, path: route, banner }) => {
    write(docsDir, 'versioned_files.json', JSON.stringify({ name: other, ref, files: ['a.md'] }));

    expect(versionSettings(env, docsDir)).toEqual({
      docs: {
        editUrl: expect.any(Function),
        lastVersion: 'current',
        versions: {
          current: { label: own, banner: 'none', badge: false },
          [other]: { label: other, path: route, banner, badge: true },
        },
      },
      links: [{ contentDir: path.join(docsDir, 'versioned_docs', `version-${other}`), ref, files: ['a.md'] }],
      navbarItems: [{ type: 'docsVersionDropdown', position: 'right' }],
    });
  });

  test('rejects docs generated for another checkout', () => {
    write(docsDir, 'versioned_files.json', JSON.stringify({ name: '4.x', ref: '4.4.0', files: [] }));

    expect(() => versionSettings({ DOCS_BRANCH: '4.x' }, docsDir)).toThrow('this build needs 5.x');
  });

  test.each([
    { version: 'current', branch: 'main' },
    { version: '4.x', branch: '4.x' },
  ])('edits a page of $version on its branch', ({ version, branch }) => {
    expect(versionSettings({}, docsDir).docs.editUrl({ version, docPath: 'guides/usage.md' })).toBe(`https://github.com/drevops/behat-steps/edit/${branch}/docs/content/guides/usage.md`);
  });
});
