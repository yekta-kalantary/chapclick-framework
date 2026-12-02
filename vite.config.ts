import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tailwind from "@tailwindcss/postcss";
import { fileURLToPath } from "node:url";
import { scopeAdminCss } from "./scripts/scope-admin-css.mjs";

export default defineConfig({
  base: "./",
  plugins: [react()],
  resolve: {
    alias: { "@": fileURLToPath(new URL("./resources/admin", import.meta.url)) },
    dedupe: ["react", "react-dom"],
  },
  css: {
    postcss: {
      plugins: [tailwind(), scopeAdminCss()],
    },
  },
  build: {
    outDir: "dist",
    manifest: "manifest.json",
    emptyOutDir: true,
    target: ["chrome111", "firefox128", "safari16.4"],
    rollupOptions: {
      input: "resources/admin/main.tsx",
    },
  },
});
