import { readFileSync, readdirSync, mkdirSync, writeFileSync, existsSync } from "node:fs";
import { join } from "node:path";
import { createHash } from "node:crypto";

const lock = JSON.parse(readFileSync("package-lock.json", "utf8"));
const notices = [
  "ChapClick frontend — third-party notices",
  "Generated from the installed npm lockfile. Includes runtime dependency notices and selected build-time code emitted into the assets.",
  "shadcn/ui adapted source:",
  readFileSync("third-party/shadcn/LICENSE.md", "utf8"),
];
const inventory = [];
for (const [path, metadata] of Object.entries(lock.packages).sort(([a], [b]) => a < b ? -1 : a > b ? 1 : 0)) {
  if (!path || (metadata.dev && !["node_modules/vite", "node_modules/tailwindcss"].includes(path))) continue;
  if (!["MIT", "ISC", "0BSD", "BSD-2-Clause", "BSD-3-Clause"].includes(metadata.license)) {
    throw new Error("Review GPLv2 compatibility before shipping: " + path + " (" + metadata.license + ")");
  }
  let names;
  try { names = readdirSync(path); } catch (error) {
    if (metadata.optional && error.code === "ENOENT") continue;
    throw error;
  }
  const licenseFiles = names.filter((name) => /^(license|licence|copying|notice)([._-].*)?$/i.test(name)).sort();
  const entry = { path, name: path.split("node_modules/").at(-1), version: metadata.version, license: metadata.license, integrity: metadata.integrity ?? null, role: metadata.dev ? "selected-build-output" : "runtime", notices: [] };
  inventory.push(entry);
  const addNotice = (name, contents) => {
    entry.notices.push({ name, sha256: createHash("sha256").update(contents).digest("hex") });
    notices.push(name + "\n" + contents);
  };
  notices.push("\n--- " + path + "@" + metadata.version + " ---");
  if (licenseFiles.length === 0) {
    // Exact-version source notice required when the registry tarball omits it.
    const name = path.split("node_modules/").at(-1);
    const fallback = join("third-party/npm", name, metadata.version, "LICENSE");
    const provenance = join("third-party/npm", name, metadata.version, "SOURCE.txt");
    if (!existsSync(fallback) || !existsSync(provenance)) {
      throw new Error("No verified local license notice: " + path + "@" + metadata.version);
    }
    addNotice(provenance, readFileSync(provenance, "utf8"));
    addNotice(fallback, readFileSync(fallback, "utf8"));
  } else {
    for (const name of licenseFiles) addNotice(name, readFileSync(join(path, name), "utf8"));
  }
}
mkdirSync("dist", { recursive: true });
writeFileSync("dist/THIRD-PARTY-NOTICES.txt", notices.join("\n\n") + "\n");
writeFileSync("dist/DEPENDENCIES.json", JSON.stringify({ format: 1, scope: "npm runtime and selected build-output dependencies; not a complete SBOM", packages: inventory }, null, 2) + "\n");
console.log("Collected frontend license notices and dependency inventory.");
