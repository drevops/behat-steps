/**
 * @jest-environment node
 */

import path from 'node:path';
import fc from 'fast-check';
import repositoryLinks from '../../../src/remark/repositoryLinks';

const ROOT = path.resolve(__dirname, '..', '..', '..', '..');
const CONTENT = path.join(ROOT, 'docs', 'content');
const PAGE = path.join(CONTENT, 'guides', 'page.md');
const REPOSITORY_URL = 'https://github.com/drevops/behat-steps';

const rewrite = (url) => {
  const node = { type: 'link', url };

  repositoryLinks({ repositoryRoot: ROOT, contentDir: CONTENT, repositoryUrl: REPOSITORY_URL, ref: 'main' })({ type: 'root', children: [node] }, { path: PAGE });

  return node.url;
};

const percentEncode = (text) => [...text].map((character) => `%${character.charCodeAt(0).toString(16).padStart(2, '0')}`).join('');

describe('repositoryLinks properties', () => {
  test('leaves any URL alone, links the repository or names the broken link', () => {
    const url = fc.oneof(fc.string({ unit: 'binary' }), fc.webUrl(), fc.array(fc.constantFrom('..', '.', '/', '%', '%2e', '%2F', '%00', '?', '#', 'docs', 'README.md')).map((parts) => parts.join('')));

    fc.assert(
      fc.property(url, (value) => {
        let result;

        try {
          result = rewrite(value);
        } catch (error) {
          expect(error.message).toBe(`The link "${value}" in ${PAGE} names no file in the repository.`);

          return;
        }

        expect(result === value || result.startsWith(`${REPOSITORY_URL}/`)).toBe(true);
      }),
      { numRuns: 2000 }
    );
  });

  test('keeps any query and anchor of a repository file, however its path is encoded', () => {
    const file = fc.constantFrom('README.md', 'CONTRIBUTING.md', 'composer.json');
    const suffix = fc.tuple(fc.constantFrom('?', '#'), fc.string({ unit: 'binary' })).map((parts) => parts.join(''));

    fc.assert(
      fc.property(file, fc.boolean(), fc.option(suffix, { nil: '' }), (name, encoded, end) => {
        expect(rewrite(`../../../${encoded ? percentEncode(name) : name}${end}`)).toBe(`${REPOSITORY_URL}/blob/main/${name}${end}`);
      })
    );
  });
});
