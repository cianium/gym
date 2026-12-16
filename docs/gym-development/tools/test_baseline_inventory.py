import subprocess
import tempfile
import unittest
from pathlib import Path
from baseline_inventory import inventory


class InventoryTest(unittest.TestCase):
    def test_committed_only_and_classification(self):
        with tempfile.TemporaryDirectory() as root:
            def git(*args):
                subprocess.run(['git', '-C', root, *args], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
            git('init')
            git('config', 'user.email', 'test@example.invalid')
            git('config', 'user.name', 'Test')
            names = ['src/a.tsx', 'src/types.d.ts', 'laravel_core/database/migrations/a.php', 'public_html/assets/a.js', 'package.json']
            for name in names:
                path = Path(root, name)
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_text('fixture')
            git('add', '.')
            git('commit', '-m', 'fixture')
            Path(root, '.env').write_text('untracked fixture')
            result = inventory(root, 'HEAD')
            self.assertEqual(result['tracked_blobs'], 5)
            self.assertEqual(result['editable_frontend_candidates'], ['src/a.tsx'])
            self.assertEqual(result['package_manifests'], ['package.json'])
            self.assertEqual(result['migrations'], [names[2]])
            self.assertEqual(result['compiled_assets'], [names[3]])
            self.assertNotIn('.env', result['roots'])
            self.assertRaises(subprocess.CalledProcessError, inventory, root, 'missing-ref')


if __name__ == '__main__':
    unittest.main()
