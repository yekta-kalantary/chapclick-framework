import { describe, expect, it } from "vitest";
import postcss from "postcss";
import { scopeAdminCss } from "../../scripts/scope-admin-css.mjs";

describe("CSS scoping", () => {
  it("scopes theme, utilities and comma-separated selectors", async () => {
    const result = await postcss([scopeAdminCss()]).process(
      ":root,:host{--cc-token:red} .cc\\:flex,button{display:flex} @media(min-width:1px){.demo{color:red}}",
      { from: undefined },
    );
    expect(result.css).toContain("[data-chapclick-root]{--cc-token:red}");
    expect(result.css).toContain("[data-chapclick-root] .cc\\:flex");
    expect(result.css).toContain("[data-chapclick-root] button");
    expect(result.css).toContain("[data-chapclick-root] .demo");
  });
  it("namespaces Tailwind internal variables and property registrations", async () => {
    const result = await postcss([scopeAdminCss()]).process(
      "@property --tw-font-weight { syntax: '*'; inherits: false; } .demo { --tw-font-weight: 600; font-weight: var(--tw-font-weight); }",
      { from: undefined },
    );
    expect(result.css).toContain("@property --cc-tw-font-weight");
    expect(result.css).toContain("var(--cc-tw-font-weight)");
    expect(result.css).not.toContain("var(--tw-font-weight)");
  });
  it("rejects a global property registration", async () => {
    await expect(postcss([scopeAdminCss()]).process(
      "@property --leak { syntax: '<color>'; inherits: false; initial-value: red; }",
      { from: undefined },
    )).rejects.toThrow("Unscoped CSS property");
  });
});
