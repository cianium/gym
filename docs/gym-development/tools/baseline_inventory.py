#!/usr/bin/env python3
"""Read-only inventory of a Git commit; never reads working-tree secrets or file contents."""
import argparse
import json
import subprocess
from collections import Counter
from pathlib import PurePosixPath


def git(root, *args):
    return subprocess.check_output(['git', '-C', root, *args])


def inventory(root, ref):
    sha = git(root, 'rev-parse', '--verify', '--end-of-options', ref + '^{commit}').decode().strip()
    records = git(root, 'ls-tree', '-r', '-z', sha).split(b'\0')
    paths = []
    for record in filter(None, records):
        meta, name = record.split(b'\t', 1)
        if meta.split()[1] == b'blob':
            paths.append(name.decode('utf-8', 'surrogateescape'))
    paths.sort()
    def under(prefix):
        return [p for p in paths if p.startswith(prefix)]
    source = [p for p in paths if PurePosixPath(p).suffix in {'.tsx', '.jsx', '.ts'} and not p.endswith('.d.ts') and 'node_modules' not in p.split('/')]
    return {'commit': sha, 'tracked_blobs': len(paths), 'roots': dict(sorted(Counter(p.split('/')[0] for p in paths).items())), 'editable_frontend_candidates': source, 'package_manifests': [p for p in paths if PurePosixPath(p).name in {'package.json', 'composer.json'}], 'migrations': under('laravel_core/database/migrations/'), 'tests': under('laravel_core/tests/'), 'compiled_assets': under('public_html/assets/')}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--repo', default='.')
    parser.add_argument('--ref', default='HEAD')
    args = parser.parse_args()
    print(json.dumps(inventory(args.repo, args.ref), ensure_ascii=True, indent=2))


if __name__ == '__main__':
    main()
