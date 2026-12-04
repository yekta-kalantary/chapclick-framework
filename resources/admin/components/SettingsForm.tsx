import { useEffect, useId, useRef, useState, type ComponentProps, type CSSProperties, type FormEvent } from "react";
import { Input, Textarea, Select, Switch, Checkbox, Radio } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { MediaControl } from "./MediaControl";
import { fieldError, visible, project, type Field, type FieldValue, type Node, type Schema } from "@/contracts/schema";
import type { Bootstrap } from "@/contracts/bootstrap";
import { settingsRequest, SettingsError } from "@/lib/settings-client";

type Messages = Bootstrap["messages"];
interface RenderProps {
  mediaAvailable: boolean;
  values: ReadonlyMap<string, FieldValue>;
  change: (name: string, value: FieldValue) => void;
  messages: Messages;
  errors: ReadonlyMap<string, string>;
}

// Keep the native edit buffer intact for a partially typed minus/decimal/exponent.
function NumberControl({ field, value, change, control }: {
  field: Extract<Field, { type: "number" }>;
  value: FieldValue;
  change: (value: FieldValue) => void;
  control: ComponentProps<"input">;
}) {
  const ref = useRef<HTMLInputElement>(null);
  const initial = useRef(typeof value === "number" && Number.isFinite(value) ? String(value) : "");
  useEffect(() => {
    const input = ref.current;
    if (!input || (typeof value === "number" && !Number.isFinite(value))) return;
    if (value === null) {
      if (input.value !== "" || input.validity.badInput) input.value = "";
    } else if (typeof value === "number" && (input.validity.badInput || input.valueAsNumber !== value)) {
      // External reset/save/visibility restoration, not a local input event.
      input.value = String(value);
    }
  }, [value]);
  return <Input {...control} ref={ref} type="number" min={field.min ?? undefined} max={field.max ?? undefined}
    step={field.step ?? "any"} defaultValue={initial.current}
    onInput={(event) => {
      const input = event.currentTarget;
      change(input.validity.badInput ? Number.NaN : input.value === "" ? null : input.valueAsNumber);
    }} />;
}

// Preserve the native partial date/time editing buffer instead of coercing badInput to empty.
function TemporalControl({ field, value, change, control }: {
  field: Extract<Field, { type: "date" | "time" }>;
  value: FieldValue;
  change: (value: FieldValue) => void;
  control: ComponentProps<"input">;
}) {
  const ref = useRef<HTMLInputElement>(null);
  const initial = useRef(typeof value === "string" && value !== "!" ? value : "");
  useEffect(() => {
    const input = ref.current;
    if (!input || typeof value !== "string" || value === "!") return;
    if (input.value !== value || input.validity.badInput) input.value = value;
  }, [value]);
  return <Input {...control} ref={ref} type={field.type} min={field.min ?? undefined} max={field.max ?? undefined}
    step={field.type === "time" ? 60 : undefined} defaultValue={initial.current}
    onInput={e => change(e.currentTarget.validity.badInput ? "!" : e.currentTarget.value)} />;
}

function FieldControl({ field, values, change, messages, errors, mediaAvailable }: RenderProps & { field: Field }) {
  const id = useId();
  if (!visible(field, values)) return null;
  const value = values.get(field.name) ?? null;
  const localError = fieldError(field, value);
  const error = errors.get(field.name) ?? (localError ? messages[localError] : null);
  const describedBy = [field.description ? id + "-description" : "", error ? id + "-error" : ""].filter(Boolean).join(" ") || undefined;
  const required = field.type !== "toggle" && field.required;
  const props = { id, "aria-describedby": describedBy, "aria-invalid": !!error, "aria-required": required };
  if (field.type === "image" || field.type === "file" || field.type === "gallery") {
    return <fieldset className="cc-field cc-radio-group" data-field={field.name} aria-describedby={describedBy}>
      <legend className="cc-field-label">{field.label}{required && <span aria-hidden="true"> *</span>}</legend>
      <MediaControl field={field} value={value} available={mediaAvailable} messages={messages} change={next => change(field.name,next)}
        describedBy={describedBy} error={error} />
      {field.description && <p id={id + "-description"} className="cc-field-help">{field.description}</p>}
      {error && <p id={id + "-error"} className="cc-field-error" aria-live="polite">{error}</p>}
    </fieldset>;
  }
  if (field.type === "multiselect") {
    const selected: string[] = Array.isArray(value) ? value.filter((item): item is string => typeof item === "string") : [];
    return (
      <fieldset className="cc-field cc-radio-group" data-field={field.name} aria-describedby={describedBy} aria-invalid={!!error}>
        <legend className="cc-field-label">{field.label}{required && <span aria-hidden="true"> *</span>}</legend>
        <div className="cc-multiselect-options">
          {field.options.map(o => <label key={o.value} className="cc-radio-option">
            <Checkbox aria-describedby={describedBy} aria-invalid={!!error} checked={selected.includes(o.value)} onChange={e => {
              const next = new Set(selected);
              if (e.target.checked) next.add(o.value); else next.delete(o.value);
              change(field.name, field.options.filter(option => next.has(option.value)).map(option => option.value));
            }} />{o.label}
          </label>)}
        </div>
        <p className="cc-field-help">{selected.length} / {field.maxItems}</p>
        {field.description && <p id={id + "-description"} className="cc-field-help">{field.description}</p>}
        {error && <p id={id + "-error"} className="cc-field-error" aria-live="polite">{error}</p>}
      </fieldset>
    );
  }
  if (field.type === "radio") {
    return (
      <fieldset className="cc-field cc-radio-group" data-field={field.name} aria-describedby={describedBy} aria-invalid={!!error}>
        <legend className="cc-field-label">{field.label}{required && <span aria-hidden="true"> *</span>}</legend>
        {!required && <label className="cc-radio-option"><Radio aria-describedby={describedBy} aria-invalid={!!error} name={id} checked={value === null} onChange={() => change(field.name, null)} />{messages.choose}</label>}
        {field.options.map((o) => <label key={o.value} className="cc-radio-option">
          <Radio aria-describedby={describedBy} aria-invalid={!!error} name={id} checked={value === o.value} aria-required={required} onChange={() => change(field.name, o.value)} />{o.label}
        </label>)}
        {field.description && <p id={id + "-description"} className="cc-field-help">{field.description}</p>}
        {error && <p id={id + "-error"} className="cc-field-error" aria-live="polite">{error}</p>}
      </fieldset>
    );
  }
  const sliderValue = field.type === "slider" ? (typeof value === "number" ? value : field.min) : 0;
  return (
    <div className="cc-field" data-field={field.name}>
      <label htmlFor={id} className="cc-field-label">{field.label}{required && <span aria-hidden="true"> *</span>}</label>
      {field.type === "toggle" ? (
        <Switch {...props} checked={value === true} onChange={(e) => change(field.name, e.target.checked)} />
      ) : field.type === "checkbox" ? (
        <Checkbox {...props} checked={value === true} onChange={(e) => change(field.name, e.target.checked)} />
      ) : field.type === "slider" ? (
        <div className="cc-slider">
          <Input {...props} type="range" className="cc-form-range" style={{ "--cc-range-fill": `${Math.max(0, Math.min(100, (sliderValue - field.min) / (field.max - field.min || 1) * 100))}%` } as CSSProperties} min={field.min} max={field.max} step={field.step}
            value={sliderValue} onChange={e => change(field.name, e.target.valueAsNumber)} />
          <output htmlFor={id}>{sliderValue}</output>
        </div>
      ) : field.type === "color" ? (
        <div className="cc-color-controls">
          <input data-slot="color-picker" className="cc-form-color" type="color" aria-describedby={describedBy} aria-invalid={!!error} aria-label={field.label + " — " + messages.choose} value={typeof value === "string" && /^#[0-9A-F]{6}$/.test(value) ? value.toLowerCase() : "#000000"}
            onChange={e => change(field.name, e.target.value.toUpperCase())} />
          <Input {...props} type="text" placeholder="#000000" value={typeof value === "string" ? value : ""}
            onChange={e => change(field.name, e.target.value.toUpperCase())} />
          {field.palette.map(color => <button key={color} type="button" className="cc-color-swatch" aria-label={color}
            aria-pressed={value === color} style={{backgroundColor: color}} onClick={() => change(field.name, color)} />)}
        </div>
      ) : field.type === "date" || field.type === "time" ? (
        <TemporalControl field={field} value={value} control={props} change={next => change(field.name, next)} />
      ) : field.type === "number" ? (
        <NumberControl field={field} value={value} control={props} change={(next) => change(field.name, next)} />
      ) : field.type === "select" ? (
        <Select {...props} value={typeof value === "string" ? value : ""} onChange={(e) => change(field.name, e.target.value || null)}>
          <option value="">{messages.choose}</option>
          {field.options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
        </Select>
      ) : field.type === "textarea" ? (
        <Textarea {...props} value={typeof value === "string" ? value : ""} onChange={(e) => change(field.name, e.target.value)} />
      ) : (
        <Input {...props} type={field.type === "email" || field.type === "url" ? field.type : "text"} value={typeof value === "string" ? value : ""} onChange={(e) => change(field.name, e.target.value)} />
      )}
      {field.description && <p id={id + "-description"} className="cc-field-help">{field.description}</p>}
      {error && <p id={id + "-error"} className="cc-field-error" aria-live="polite">{error}</p>}
    </div>
  );
}

function RenderNodes({ nodes, ...props }: RenderProps & { nodes: Node[] }) {
  return <>{nodes.map((node, index) => {
    if (node.type === "section") {
      return <fieldset key={index} className="cc-form-section"><legend>{node.label}</legend><RenderNodes nodes={node.children} {...props} /></fieldset>;
    }
    if (node.type === "grid") {
      return <div key={index} className="cc-form-grid" data-columns={node.columns}><RenderNodes nodes={node.children} {...props} /></div>;
    }
    return <FieldControl key={node.name} field={node} {...props} />;
  })}</>;
}

export function SettingsForm({ config }: { config: Bootstrap }) {
  const [document, setDocument] = useState<{ schema: Schema; values: Map<string, FieldValue> } | null>(null);
  const [draft, setDraft] = useState<Map<string, FieldValue>>(new Map());
  const [errors, setErrors] = useState<Map<string, string>>(new Map());
  const [status, setStatus] = useState("");
  const [blocked, setBlocked] = useState(false);
  const [saving, setSaving] = useState(false);
  const request = useRef<AbortController | null>(null);

  useEffect(() => {
    const controller = new AbortController();
    request.current = controller;
    const timer = setTimeout(() => controller.abort(), 20_000);
    let active = true;
    void settingsRequest(config, "GET", controller.signal).then((result) => {
      if (!active) return;
      setDocument(result);
      setDraft(new Map(result.values));
    }).catch((error: unknown) => {
      if (!active) return;
      setBlocked(true);
      setStatus(error instanceof SettingsError ? error.message : config.messages.failed);
    }).finally(() => {
      clearTimeout(timer);
      if (request.current === controller) request.current = null;
    });
    return () => {
      active = false;
      clearTimeout(timer);
      request.current?.abort();
      request.current = null;
    };
  }, [config]);

  if (!document) return (
    <p role={blocked ? "alert" : "status"}>{blocked ? status + " " + config.messages.reload : config.messages.loading}</p>
  );
  const current = project(document.schema.nodes, draft, document.values);
  const change = (name: string, value: FieldValue) => {
    setDraft((old) => new Map(old).set(name, value));
    setErrors(new Map());
    setStatus("");
  };

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving || blocked || !document || request.current !== null) return;
    // JSON.stringify would turn NaN into null. Never send a malformed numeric draft as an empty value.
    if ([...current.active.values()].some((value) => typeof value === "number" && !Number.isFinite(value))) {
      setStatus(config.messages.invalidValue);
      return;
    }
    setSaving(true);
    setStatus(config.messages.saving);
    setErrors(new Map());
    const controller = new AbortController();
    request.current = controller;
    const timer = setTimeout(() => controller.abort(), 20_000);
    const liveConfig = { ...config, schema: document.schema };
    try {
      const result = await settingsRequest(liveConfig, "PUT", controller.signal, current.active);
      if (request.current !== controller) return;
      setDocument(result);
      setDraft(new Map(result.values));
      setStatus(config.messages.saved);
    } catch (error: unknown) {
      if (request.current !== controller) return;
      if (error instanceof SettingsError && error.status === 422) {
        setErrors(error.fields);
        setStatus(error.message);
      } else {
        // A write may already have committed. Require reload rather than replay it.
        setBlocked(true);
        setStatus((error instanceof SettingsError ? error.message : config.messages.failed) + " " + config.messages.reload);
      }
    } finally {
      clearTimeout(timer);
      if (request.current === controller) {
        request.current = null;
        setSaving(false);
      }
    }
  }

  return (
    <form className="cc-form-preview" data-chapclick-settings-form="" noValidate onSubmit={(event) => void save(event)}>
      <p className="cc-preview-notice">{config.messages.preview}</p>
      <fieldset className="cc-settings-controls" disabled={saving || blocked}>
        <RenderNodes nodes={document.schema.nodes} mediaAvailable={config.mediaAvailable} values={current.values} change={change} messages={config.messages} errors={errors} />
        <div className="cc-form-actions">
          <Button type="submit">{saving ? config.messages.saving : config.messages.save}</Button>
          <Button variant="outline" onClick={() => { setDraft(new Map(document.values)); setErrors(new Map()); setStatus(""); }}>{config.messages.reset}</Button>
        </div>
      </fieldset>
      <p role="status" aria-live="polite" className="cc-settings-status">{status}</p>
    </form>
  );
}
