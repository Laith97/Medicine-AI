import { execFileSync } from 'node:child_process';

export default function globalSetup() {
  execFileSync('php', ['tests/e2e/e2e-accounts.php'], {
    cwd: process.cwd(),
    stdio: 'inherit',
  });
}
