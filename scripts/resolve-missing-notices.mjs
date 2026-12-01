// Maintainer-only migration helper; remove from CI after committing reviewed notices.
// Not a normal build step. Fetch only known upstream repositories and immutable gitHead.
import { readFileSync, readdirSync, mkdirSync, writeFileSync, existsSync } from "node:fs";
import { execFileSync } from "node:child_process";
import { join } from "node:path";

const known = {
  "react-remove-scroll-bar": "theKashey/react-remove-scroll-bar",
  "react-style-singleton": "theKashey/react-style-singleton",
  "react-remove-scroll": "theKashey/react-remove-scroll",
  "use-callback-ref": "theKashey/use-callback-ref",
  "use-sidecar": "theKashey/use-sidecar",
  "get-nonce": "theKashey/get-nonce",
};
const lock = JSON.parse(readFileSync("package-lock.json", "utf8"));
const files = {};
for (const [path, meta] of Object.entries(lock.packages)) {
  if (!path || meta.dev) continue;
  const names = readdirSync(path);
  if (names.some((name) => /^(license|licence|copying|notice)([._-].*)?$/i.test(name))) continue;
  const name = path.split("node_modules/").at(-1);
  const local = join("third-party/npm", name, meta.version);
  if (existsSync(join(local, "LICENSE")) && existsSync(join(local, "SOURCE.txt"))) continue;
  const repo = known[name];
  if (!repo) throw new Error("Unreviewed source repository for " + name);
  const info = JSON.parse(execFileSync("npm", ["view", name + "@" + meta.version, "gitHead", "repository.url", "license", "--json"], { encoding: "utf8" }));
  console.log("Review metadata", name, JSON.stringify(info));
  if (info.license !== "MIT" || typeof info.gitHead !== "string" || !/^[0-9a-f]{40}$/.test(info.gitHead) ||
      !String(info["repository.url"]).toLowerCase().includes("github.com/" + repo.toLowerCase())) {
    throw new Error("Unverified exact-source metadata for " + name);
  }
  const url = "https://raw.githubusercontent.com/" + repo + "/" + info.gitHead + "/LICENSE";
  const license = execFileSync("curl", ["--fail", "--silent", "--show-error", "--location", "--max-time", "20", url], { encoding: "utf8" });
  if (!license.includes("MIT License") || !license.includes("Permission is hereby granted")) throw new Error("Unexpected license for " + name);
  const dir = join("third-party/npm", name, meta.version);
  mkdirSync(dir, { recursive: true });
  const source = "Registry metadata: " + name + "@" + meta.version + "\nSource: " + url + "\n";
  for (const [file, contents] of [["LICENSE", license], ["SOURCE.txt", source]]) {
    writeFileSync(join(dir, file), contents);
    files[join(dir, file)] = contents;
  }
}
console.log("CHAPCLICK_NOTICES_BEGIN");
console.log(Buffer.from(JSON.stringify(files)).toString("base64").match(/.{1,120}/g).join("\n"));
console.log("CHAPCLICK_NOTICES_END");
