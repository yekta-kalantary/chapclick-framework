import "vite/modulepreload-polyfill";
import "./styles.css";
import { Component, type ReactNode } from "react";
import { createRoot, type Root } from "react-dom/client";
import { decodeBootstrap } from "@/contracts/bootstrap";
import { App } from "@/App";

class ErrorBoundary extends Component<{ children: ReactNode; message: string }, { failed: boolean }> {
  state = { failed: false };
  static getDerivedStateFromError() { return { failed: true }; }
  render() {
    return this.state.failed ? <p role="alert">{this.props.message}</p> : this.props.children;
  }
}

const mounted = new Map<HTMLElement, { app: HTMLElement; root: Root }>();

function mount() {
  document.querySelectorAll<HTMLElement>("[data-chapclick-root]").forEach((host) => {
    if (mounted.has(host)) return;
    const app = host.querySelector<HTMLElement>(":scope > [data-chapclick-app]");
    const portals = host.querySelector<HTMLElement>(":scope > [data-chapclick-portals]");
    if (!app || !portals) return;
    const config = decodeBootstrap(app.dataset.chapclickBootstrap ?? "");
    if (!config || config.module !== host.dataset.module || config.page !== host.dataset.page || config.dir !== host.dir) {
      // Preserve the server-rendered, localized fallback; never guess an invalid config.
      return;
    }
    const root = createRoot(app, { identifierPrefix: host.id + "-" });
    mounted.set(host, { app, root });
    root.render(<ErrorBoundary message={config.messages.error}><App config={config} portals={portals} /></ErrorBoundary>);
  });

  if (mounted.size > 0) {
    const observer = new MutationObserver(() => {
      for (const [host, value] of mounted) {
        if (!host.isConnected || !value.app.isConnected || !host.contains(value.app)) {
          value.root.unmount();
          mounted.delete(host);
        }
      }
      if (!mounted.size) observer.disconnect();
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", mount, { once: true });
} else {
  mount();
}
