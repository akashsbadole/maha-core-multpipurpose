// Orchestrates the E2E suite project-by-project.
//
// Each `playwright test --project=<p>` invocation runs global-setup.js,
// which does `migrate:fresh` + `E2ESeeder`. Running the projects one at
// a time (instead of one invocation for all projects) gives every
// project its own fresh database. The specs rely on the seeded
// fixtures (e.g. the seeded customer is the only row on the first
// page of the parties list), so sharing one polluted database across
// projects makes them fail with order-dependent errors.
import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const cli = path.join(root, 'node_modules', 'playwright', 'cli.js');

const projects = ['chromium', 'firefox', 'webkit', 'mobile-chrome', 'mobile-safari'];

let failed = false;
for (const project of projects) {
  console.log(`\n########## E2E project: ${project} ##########`);
  const result = spawnSync(process.execPath, [cli, 'test', `--project=${project}`], {
    cwd: root,
    stdio: 'inherit',
  });
  if (result.status !== 0) {
    failed = true;
  }
}
process.exit(failed ? 1 : 0);
