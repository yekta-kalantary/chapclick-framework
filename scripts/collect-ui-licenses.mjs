import { readFileSync, readdirSync, mkdirSync, writeFileSync, existsSync } from "node:fs";
import { join } from "node:path";

const lock = JSON.parse(readFileSync("package-lock.json", "utf8"));
const notices = [
  "ChapClick frontend — third-party notices",
  "Generated from the installed npm lockfile. Includes runtime dependency notices and selected build-time code emitted into the assets.",
  "shadcn/ui adapted source:",
  readFileSync("third-party/shadcn/LICENSE.md", "utf8"),
];
for (const [path, metadata] of Object.entries(lock.packages)) {
  if (!path || (metadata.dev && !["node_modules/vite", "node_modules/tailwindcss"].includes(path))) continue;
  if (!["MIT", "ISC", "0BSD", "BSD-2-Clause", "BSD-3-Clause"].includes(metadata.license)) {
    throw new Error("Review GPLv2 compatibility before shipping: " + path + " (" + metadata.license + ")");
  }
  let names;
  try { names = readdirSync(path); } catch (error) {
    if (metadata.optional && error.code === "ENOENT") continue;
    throw error;
  }
  const licenseFiles = names.filter((name) => /^(license|licence|copying|notice)([._-].*)?$/i.test(name));
  notices.push("\n--- " + path + "@" + metadata.version + " ---");
  if (licenseFiles.length === 0) {
    // Exact-version source notice required when the registry tarball omits it.
    const name = path.split("node_modules/").at(-1);
    const fallback = join("third-party/npm", name, metadata.version, "LICENSE");
    const provenance = join("third-party/npm", name, metadata.version, "SOURCE.txt");
    if (!existsSync(fallback) || !existsSync(provenance)) {
      throw new Error("No verified local license notice: " + path + "@" + metadata.version);
    }
    notices.push(readFileSync(provenance, "utf8"), readFileSync(fallback, "utf8"));
  } else {
    for (const name of licenseFiles) notices.push(name + "\n" + readFileSync(join(path, name), "utf8"));
  }
}
mkdirSync("dist", { recursive: true });
writeFileSync("dist/THIRD-PARTY-NOTICES.txt", notices.join("\n\n") + "\n");
console.log("Collected frontend license notices.");
