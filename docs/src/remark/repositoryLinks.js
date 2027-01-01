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

// Returns the kind of GitHub page a file or a directory has, or null when it
// doesn't exist.
const findKind = (repositoryRoot, relative, files) => {
  if (files) {
    const isDirectory = relative === '' || files.some((name) => name.startsWith(`${relative}/`));

    return files.includes(relative) ? 'blob' : (isDirectory ? 'tree' : null);
  }

  const stats = fs.statSync(path.join(repositoryRoot, relative), { throwIfNoEntry: false });

  return stats ? (stats.isDirectory() ? 'tree' : 'blob') : null;
};

// The site serves only the pages, so a link that leaves the content directory
// points at the file on GitHub instead.
//
// A page of a generated version stands in for the page at the same path of
// 'contentDir'. 'files' lists the repository at the ref of that version,
// because the checkout can hold other files.
export default function repositoryLinks({ repositoryRoot, contentDir, repositoryUrl, ref, versions = [] }) {
  return (tree, file) => {
    const version = versions.find((candidate) => isInside(candidate.contentDir, file.path));
    const page = version ? path.join(contentDir, path.relative(version.contentDir, file.path)) : file.path;

    visit(tree, (node) => {
      if ((node.type !== 'link' && node.type !== 'definition') || NOT_RELATIVE.test(node.url)) {
        return;
      }

      const [, target, suffix] = node.url.match(/^([^?#]*)(.*)$/s);
      const decoded = decode(target);
      const absolute = decoded === null ? null : path.resolve(path.dirname(page), decoded);

      if (absolute !== null && isInside(contentDir, absolute)) {
        return;
      }

      const relative = absolute !== null && isInside(repositoryRoot, absolute) ? path.relative(repositoryRoot, absolute).split(path.sep).join('/') : null;
      const kind = relative === null ? null : findKind(repositoryRoot, relative, version?.files);

      if (kind === null) {
        throw new Error(`The link "${node.url}" in ${file.path} names no file in the repository.`);
      }

      node.url = `${repositoryUrl}/${kind}/${version?.ref ?? ref}/${relative}${suffix}`;
    });
  };
}
