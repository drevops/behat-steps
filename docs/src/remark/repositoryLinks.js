import fs from 'node:fs';
import path from 'node:path';

// A URL with a scheme, a path from the site root, a protocol-relative URL or
// an anchor on the page.
const NOT_RELATIVE = /^([a-z][a-z0-9+.-]*:|\/|#)/i;

const isInside = (directory, target) => target === directory || target.startsWith(directory + path.sep);

const visit = (node, callback) => {
  callback(node);
  (node.children || []).forEach((child) => visit(child, callback));
};

// Decodes a URL path, or returns null when its percent-encoding is malformed.
const decode = (target) => {
  try {
    return decodeURIComponent(target);
  } catch {
    return null;
  }
};

// The site serves only the pages, so a link that leaves the content directory
// points at the file on GitHub instead.
export default function repositoryLinks({ repositoryRoot, contentDir, repositoryUrl, ref }) {
  return (tree, file) => {
    visit(tree, (node) => {
      if ((node.type !== 'link' && node.type !== 'definition') || NOT_RELATIVE.test(node.url)) {
        return;
      }

      const [, target, suffix] = node.url.match(/^([^?#]*)(.*)$/s);
      const decoded = decode(target);
      const absolute = decoded === null ? null : path.resolve(path.dirname(file.path), decoded);

      if (absolute !== null && isInside(contentDir, absolute)) {
        return;
      }

      if (absolute === null || !isInside(repositoryRoot, absolute) || !fs.existsSync(absolute)) {
        throw new Error(`The link "${node.url}" in ${file.path} names no file in the repository.`);
      }

      const relative = path.relative(repositoryRoot, absolute).split(path.sep).join('/');
      const kind = fs.statSync(absolute).isDirectory() ? 'tree' : 'blob';

      node.url = `${repositoryUrl}/${kind}/${ref}/${relative}${suffix}`;
    });
  };
}
