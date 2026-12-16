/**
 * Builds the assets for WP Custom Fields
 *
 * - src/assets/js/app.ts                    -> public/js/wpcf.js
 * - src/assets/less/wp-custom-fields.less   -> public/css/wp-custom-fields.min.css
 *
 * The output file names are part of the public API (they are registered as the wp-custom-fields-js and wpc-css handles),
 * so they should never be renamed.
 *
 * Usage:
 *   node build.mjs          Production build (minified, no sourcemaps)
 *   node build.mjs --watch  Development build (unminified, inline sourcemaps) and rebuilds on changes
 */
import * as esbuild from "esbuild";
import less from "less";
import fs from "node:fs/promises";
import { watch } from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const root = path.dirname(fileURLToPath(import.meta.url));
const isWatch = process.argv.includes("--watch");

const paths = {
  script: { in: path.join(root, "src/assets/js/app.ts"), out: path.join(root, "public/js/wpcf.js") },
  style: { in: path.join(root, "src/assets/less/wp-custom-fields.less"), out: path.join(root, "public/css/wp-custom-fields.min.css") },
  lessDir: path.join(root, "src/assets/less"),
};

const time = () => new Date().toLocaleTimeString();

/**
 * Compiles the LESS files and minifies the resulting css with esbuild.
 * Urls within the css are kept as they are, so no assets are copied or rewritten.
 */
const buildStyles = async () => {
  const source = await fs.readFile(paths.style.in, "utf8");
  const { css } = await less.render(source, { filename: paths.style.in });
  const result = await esbuild.transform(css, {
    loader: "css",
    minify: !isWatch,
    target: ["chrome109", "firefox115", "safari15"],
  });

  await fs.mkdir(path.dirname(paths.style.out), { recursive: true });
  await fs.writeFile(paths.style.out, result.code);
  console.log(`[${time()}] ✓ ${path.relative(root, paths.style.out)}`);
};

/**
 * Bundles the TypeScript application into a single browser script (an iife, as it is enqueued as a classic script)
 */
const scriptContext = await esbuild.context({
  entryPoints: [paths.script.in],
  outfile: paths.script.out,
  bundle: true,
  format: "iife",
  platform: "browser",
  target: "es2022",
  minify: !isWatch,
  sourcemap: isWatch ? "inline" : false,
  legalComments: "none",
  logLevel: "warning",
  plugins: [
    {
      name: "wpcf-notify",
      setup(build) {
        build.onEnd((result) => {
          if (!result.errors.length) {
            console.log(`[${time()}] ✓ ${path.relative(root, paths.script.out)}`);
          }
        });
      },
    },
  ],
});

const safely = (task) =>
  task().catch((error) => {
    console.error(`[${time()}] ✗ ${error.message ?? error}`);
    if (!isWatch) {
      process.exitCode = 1;
    }
  });

if (isWatch) {
  await scriptContext.watch();
  await safely(buildStyles);

  // LESS is compiled outside of esbuild, so watch the LESS directory separately (debounced)
  let timeout;
  watch(paths.lessDir, { recursive: true }, (event, file) => {
    if (!file || !file.endsWith(".less")) {
      return;
    }
    clearTimeout(timeout);
    timeout = setTimeout(() => safely(buildStyles), 50);
  });

  console.log("Watching for changes...");
} else {
  await Promise.all([safely(() => scriptContext.rebuild()), safely(buildStyles)]);
  await scriptContext.dispose();
}
