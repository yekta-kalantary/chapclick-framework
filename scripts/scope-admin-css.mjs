import selectorParser from "postcss-selector-parser";

const rootAttribute = () =>
  selectorParser.attribute({ attribute: "data-chapclick-root" });

/** Scope the compiled Tailwind stylesheet, including theme selectors.
 * No global resets, global keyframes or unprefixed CSS custom-property registration.
 */
export function scopeAdminCss() {
  return {
    postcssPlugin: "chapclick-admin-scope",
    OnceExit(root) {
      // Tailwind v4 prefixes theme tokens but may retain internal --tw-* names.
      // Namespace both declarations and all references, including @property and @supports.
      const namespace = (value) => value.replace(/--tw-[a-zA-Z0-9_-]+/g, (name) => "--cc-" + name.slice(2));
      root.walkDecls((decl) => {
        if (decl.prop.startsWith("--tw-")) decl.prop = namespace(decl.prop);
        decl.value = namespace(decl.value);
      });
      root.walkAtRules((rule) => {
        rule.params = namespace(rule.params);
        if (rule.name === "property" && !rule.params.startsWith("--cc-")) {
          throw rule.error("Unscoped CSS property registration: " + rule.params);
        }
        if (/keyframes$/i.test(rule.name) && !rule.params.startsWith("cc-")) {
          throw rule.error("Unscoped keyframe: " + rule.params);
        }
      });
      root.walkRules((rule) => {
        // Nested selectors are relative to their already scoped ancestor.
        for (let parent = rule.parent; parent; parent = parent.parent) {
          if (parent.type === "rule") return;
          if (parent.type === "atrule" && /keyframes$/i.test(parent.name)) return;
        }
        rule.selector = selectorParser((selectors) => {
          selectors.each((selector) => {
            const first = selector.first;
            if (first?.type === "pseudo" && [":root", ":host"].includes(first.value)) {
              if (first.nodes?.length) throw rule.error("Unsupported host selector");
              first.replaceWith(rootAttribute());
            } else {
              selector.prepend(selectorParser.combinator({ value: " " }));
              selector.prepend(rootAttribute());
            }
          });
        }).processSync(rule.selector);
      });
    },
  };
}
