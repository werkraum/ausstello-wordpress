import {defineConfig, devices} from '@playwright/test';

// Laeuft auf dem Host gegen die DDEV-Testinstanz (vorher `ddev seed`). Dem
// mkcert-Zertifikat vertraut Chromium ueber den Zertifikatsspeicher des Hosts
// (mkcert -install), Node ueber NODE_EXTRA_CA_CERTS (package.json). Rechner, auf denen
// Chromium das mkcert-CA nicht kennt (ohne ~/.pki/nssdb, z. B. Server ohne Desktop):
// AUSSTELLO_E2E_INSECURE=1 schaltet die Zertifikatspruefung des Test-Browsers ab.
export default defineConfig({
    testDir: './tests',
    use: {
        baseURL: process.env.DDEV_PRIMARY_URL ?? 'https://ausstello-wp-plugin.ddev.site',
        ignoreHTTPSErrors: process.env.AUSSTELLO_E2E_INSECURE === '1',
        locale: 'de-DE',
        timezoneId: 'Europe/Berlin',
    },
    projects: [
        {name: 'chromium', use: {...devices['Desktop Chrome']}, testIgnore: /(admin|editor)\.spec\.ts/},
        // Beide aendern Einstellungen (Editor-Vorschau, Backend-Adresse): nacheinander, nie gleichzeitig
        {name: 'admin', use: {...devices['Desktop Chrome']}, testMatch: /admin\.spec\.ts/},
        {name: 'editor', use: {...devices['Desktop Chrome']}, testMatch: /editor\.spec\.ts/, dependencies: ['admin']},
    ],
});
