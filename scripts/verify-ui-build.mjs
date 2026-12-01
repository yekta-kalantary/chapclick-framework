import { readFileSync, readdirSync, statSync } from "node:fs";
import { gzipSync } from "node:zlib";
import { join } from "node:path";
import postcss from "postcss";
import selectorParser from "postcss-selector-parser";

const dir = "dist";
const manifest = JSON.parse(readFileSync(join(dir, "manifest.json"), "utf8"));
const entry = manifest["resources/admin/main.tsx"];
if (!entry?.isEntry) throw new Error("Missing Vite entry");
const paths = readdirSync(join(dir, "assets"));
let js = 0, css = 0;
for (const name of paths) {
  const file = join(dir, "assets", name);
  if (!statSync(file).isFile()) throw new Error("Unexpected asset directory");
  const source = readFileSync(file);
  if (name.endsWith(".js")) js += gzipSync(source).length;
  if (!name.endsWith(".css")) continue;
  css += gzipSync(source).length;
  const ast = postcss.parse(source.toString("utf8"));
  ast.walkDecls((decl) => {
    if (/--tw-[a-zA-Z0-9_-]+/.test(decl.prop.replaceAll("--cc-tw-", "--cc-internal-")) ||
        /--tw-[a-zA-Z0-9_-]+/.test(decl.value.replaceAll("--cc-tw-", "--cc-internal-"))) {
      throw new Error("Unprefixed Tailwind internals: " + decl.prop);
    }
  });
  ast.walkAtRules((rule) => {
    if (rule.name === "property" && !rule.params.startsWith("--cc-"))
      throw new Error("Unscoped CSS property: " + rule.params);
    if (/keyframes$/i.test(rule.name) && !rule.params.startsWith("cc-"))
      throw new Error("Unscoped keyframe: " + rule.params);
    if (["import", "font-face"].includes(rule.name)) throw new Error("Unexpected global at-rule: " + rule.name);
  });
  ast.walkRules((rule) => {
    for (let parent = rule.parent; parent; parent = parent.parent) {
      if (parent.type === "rule") return;
      if (parent.type === "atrule" && /keyframes$/i.test(parent.name)) return;
    }
    selectorParser((selectors) => {
      selectors.each((selector) => {
        if (selector.first?.type !== "attribute" || selector.first.attribute !== "data-chapclick-root")
          throw new Error("Unscoped emitted selector: " + selector.toString());
      });
    }).processSync(rule.selector);
  });
}
if (js === 0 || css === 0 || js > 150 * 1024 || css > 35 * 1024)
  throw new Error("Missing assets or exceeded provisional gzip budgets");
console.log("Verified scoped production CSS; gzip JS=" + js + " bytes; CSS=" + css + " bytes.");
