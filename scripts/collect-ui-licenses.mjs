import { readFileSync, readdirSync, mkdirSync, writeFileSync } from "node:fs";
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
  // Optional dependencies for other platforms are not installed.
  let names;
  try { names = readdirSync(path); } catch (error) {
    if (metadata.optional && error.code === "ENOENT") continue;
    throw error;
  }
  const licenseFiles = names.filter((name) => /^(license|licence|copying|notice)([._-].*)?$/i.test(name));
  if (licenseFiles.length === 0) throw new Error("No local license notice: " + path);
  notices.push("\n--- " + path + "@" + metadata.version + " ---");
  for (const name of licenseFiles) notices.push(name + "\n" + readFileSync(join(path, name), "utf8"));
}
mkdirSync("dist", { recursive: true });
writeFileSync("dist/THIRD-PARTY-NOTICES.txt", notices.join("\n\n") + "\n");
console.log("Collected frontend license notices.");
