import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const publicDir = path.join(root, 'public');
const outputRoot = path.join(root, 'dist-vercel');
const outputDir = path.join(outputRoot, 'static');
const marker = path.join(outputRoot, '.sehati-generated');

const buildExtensions = new Set([
    '.css', '.js', '.mjs',
    '.png', '.jpg', '.jpeg',
    '.webp', '.gif', '.avif', '.ico', '.svg',
    '.woff', '.woff2', '.ttf', '.otf',
]);

const imageExtensions = new Set([
    '.png', '.jpg', '.jpeg',
    '.webp', '.gif', '.avif', '.ico',
]);

const markerContent = 'SEHATI_GENERATED_STATIC_OUTPUT\n';
const files = [];

function fail(message) {
    throw new Error(message);
}

function sha256(file) {
    return crypto
        .createHash('sha256')
        .update(fs.readFileSync(file))
        .digest('hex');
}

function collect(directory, category) {
    if (!fs.existsSync(directory)) {
        return;
    }

    const stat = fs.lstatSync(directory);

    if (stat.isSymbolicLink() || !stat.isDirectory()) {
        fail(`Invalid asset directory: ${directory}`);
    }

    for (const entry of fs.readdirSync(directory, {
        withFileTypes: true,
    })) {
        const source = path.join(directory, entry.name);
        const relative = path.relative(publicDir, source);

        if (entry.isSymbolicLink()) {
            fail(`Symbolic link rejected: ${relative}`);
        }

        if (entry.name.startsWith('.')) {
            continue;
        }

        if (entry.isDirectory()) {
            collect(source, category);
            continue;
        }

        if (!entry.isFile()) {
            fail(`Unsupported file: ${relative}`);
        }

        const extension = path.extname(entry.name)
            .toLowerCase();

        const isManifest =
            relative === path.join('build', 'manifest.json');

        const allowed = category === 'build'
            ? buildExtensions.has(extension) || isManifest
            : imageExtensions.has(extension);

        if (!allowed) {
            if (extension === '.map') {
                continue;
            }

            fail(`Unapproved static file: ${relative}`);
        }

        files.push({ source, relative });
    }
}

const manifestPath = path.join(
    publicDir,
    'build',
    'manifest.json'
);

if (!fs.existsSync(manifestPath)) {
    fail('Vite manifest is missing. Run npm run build first.');
}

if (fs.lstatSync(manifestPath).isSymbolicLink()) {
    fail('Vite manifest must not be a symbolic link.');
}

const manifest = JSON.parse(
    fs.readFileSync(manifestPath, 'utf8')
);

collect(path.join(publicDir, 'build'), 'build');
collect(path.join(publicDir, 'images'), 'images');
collect(path.join(publicDir, 'icons'), 'icons');

const allowedPaths = new Set(
    files.map(file =>
        file.relative.split(path.sep).join('/')
    )
);

for (const entry of [
    'resources/css/app.css',
    'resources/js/app.js',
]) {
    if (!manifest[entry]?.file) {
        fail(`Required Vite entry missing: ${entry}`);
    }
}

for (const entry of Object.values(manifest)) {
    const references = [
        entry.file,
        ...(entry.css ?? []),
        ...(entry.assets ?? []),
    ].filter(Boolean);

    for (const asset of references) {
        if (!allowedPaths.has(`build/${asset}`)) {
            fail(`Referenced Vite asset missing: ${asset}`);
        }
    }
}

const outputStat = fs.lstatSync(outputRoot, {
    throwIfNoEntry: false,
});

if (outputStat) {
    if (
        outputStat.isSymbolicLink()
        || !outputStat.isDirectory()
    ) {
        fail('Refusing to overwrite invalid output path.');
    }

    const markerStat = fs.lstatSync(marker, {
        throwIfNoEntry: false,
    });

    const managed = markerStat
        && markerStat.isFile()
        && !markerStat.isSymbolicLink()
        && fs.readFileSync(marker, 'utf8') === markerContent;

    if (managed) {
        console.log('Output state: managed');

        fs.rmSync(outputRoot, {
            recursive: true,
            force: true,
        });
    } else {
        const entries = fs.readdirSync(outputRoot);

        const staticStat = fs.lstatSync(outputDir, {
            throwIfNoEntry: false,
        });

        const emptyStaticOnly =
            entries.length === 1
            && entries[0] === 'static'
            && staticStat
            && staticStat.isDirectory()
            && !staticStat.isSymbolicLink()
            && fs.readdirSync(outputDir).length === 0;

        if (entries.length === 0 || emptyStaticOnly) {
            console.log('Output state: empty pre-created directory');

            if (emptyStaticOnly) {
                fs.rmdirSync(outputDir);
            }

            fs.rmdirSync(outputRoot);
        } else {
            console.error(
                `Unmanaged output entries: ${entries.length}`
            );

            console.error(
                `Valid ownership marker: ${Boolean(managed)}`
            );

            fail('Refusing to overwrite unmanaged output.');
        }
    }
} else {
    console.log('Output state: absent');
}

fs.mkdirSync(outputDir, { recursive: true });
fs.writeFileSync(marker, markerContent);

for (const file of files) {
    const destination = path.join(
        outputDir,
        file.relative
    );

    fs.mkdirSync(path.dirname(destination), {
        recursive: true,
    });

    fs.copyFileSync(file.source, destination);

    if (sha256(file.source) !== sha256(destination)) {
        fail(`Asset checksum mismatch: ${file.relative}`);
    }

    console.log(`PASS: ${file.relative}`);
}

console.log('');
console.log(`Static files prepared: ${files.length}`);
console.log('Vite manifest validation: PASS');
console.log('Static asset SHA-256 verification: PASS');
console.log('Static deployment preparation: PASS');
