import { useId, useState } from "react";
import { Input, Textarea, Select, Switch } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { defaults, fieldError, visible, type Field, type FieldValue, type Node } from "@/contracts/schema";
import type { Bootstrap } from "@/contracts/bootstrap";

type Messages = Bootstrap["messages"];
interface RenderProps {
  values: ReadonlyMap<string, FieldValue>;
  change: (name: string, value: FieldValue) => void;
  messages: Messages;
}

function FieldControl({ field, values, change, messages }: RenderProps & { field: Field }) {
  const id = useId();
  if (!visible(field, values)) return null;
  const value = values.get(field.name) ?? null;
  const error = fieldError(field, value);
  const describedBy = [field.description ? id + "-description" : "", error ? id + "-error" : ""].filter(Boolean).join(" ") || undefined;
  const required = field.type !== "toggle" && field.required;
  const props = { id, "aria-describedby": describedBy, "aria-invalid": !!error, "aria-required": required };
  return (
    <div className="cc-field" data-field={field.name}>
      <label htmlFor={id} className="cc-field-label">{field.label}{required && <span aria-hidden="true"> *</span>}</label>
      {field.type === "toggle" ? (
        <Switch {...props} checked={value === true} onChange={(e) => change(field.name, e.target.checked)} />
      ) : field.type === "select" ? (
        <Select {...props} value={typeof value === "string" ? value : ""} onChange={(e) => change(field.name, e.target.value || null)}>
          <option value="">{messages.choose}</option>
          {field.options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
        </Select>
      ) : field.type === "textarea" ? (
        <Textarea {...props} value={typeof value === "string" ? value : ""} onChange={(e) => change(field.name, e.target.value)} />
      ) : (
        <Input {...props} type="text" value={typeof value === "string" ? value : ""} onChange={(e) => change(field.name, e.target.value)} />
      )}
      {field.description && <p id={id + "-description"} className="cc-field-help">{field.description}</p>}
      {error && <p id={id + "-error"} className="cc-field-error" aria-live="polite">{messages[error]}</p>}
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

export function FormPreview({ config }: { config: Bootstrap }) {
  const [values, setValues] = useState(() => defaults(config.schema.nodes));
  const change = (name: string, value: FieldValue) => setValues((old) => new Map(old).set(name, value));
  return (
    <div className="cc-form-preview" data-chapclick-form-preview="">
      <p className="cc-preview-notice" role="status">{config.messages.preview}</p>
      <RenderNodes nodes={config.schema.nodes} values={values} change={change} messages={config.messages} />
      <div><Button variant="outline" onClick={() => setValues(defaults(config.schema.nodes))}>{config.messages.reset}</Button></div>
    </div>
  );
}
