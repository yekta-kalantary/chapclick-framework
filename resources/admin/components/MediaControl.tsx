import { useEffect, useRef, useState } from "react";
import { Button } from "@/components/ui/button";
import { attachmentId, attachmentIds } from "@/contracts/media-rules";
import type { Bootstrap } from "@/contracts/bootstrap";
import type { Field, FieldValue } from "@/contracts/schema";

type MediaField = Extract<Field, {type: "image" | "file" | "gallery"}>;
interface Selection { toJSON(): unknown; reset(): void }
interface Frame {
  on(event: string, handler: () => void): void;
  off(event: string, handler: () => void): void;
  state(): {get(name: "selection"): Selection};
  open(): void;
  close(): void;
  remove(): void;
}
type Factory = (options: {title: string; button: {text: string}; multiple: false | "add"; library: {type: string[]}}) => Frame;

// Native WP modal is the only source of selection candidates. Server checks again on save.
// No attachment URL, HTML, thumbnail, or arbitrary post metadata enters our settings form.
export function MediaControl({field,value,change,messages,available,describedBy,error}: {
  field: MediaField;
  value: FieldValue;
  change: (value: FieldValue) => void;
  messages: Bootstrap["messages"];
  available: boolean;
  describedBy?: string;
  error: string | null;
}) {
  const [notice,setNotice] = useState("");
  const frameRef = useRef<{frame: Frame; select: () => void; close: () => void} | null>(null);
  const trigger = useRef<HTMLButtonElement>(null);
  const latest = useRef(change);
  useEffect(() => { latest.current = change; }, [change]);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  function dispose() {
    const current = frameRef.current;
    if (!current) return;
    frameRef.current = null;
    current.frame.off("select", current.select);
    current.frame.off("close", current.close);
    current.frame.remove();
  }
  useEffect(() => () => {
    if (timer.current !== null) clearTimeout(timer.current);
    const current = frameRef.current;
    if (current) {
      current.frame.off("select", current.select);
      current.frame.off("close", current.close);
      current.frame.close();
      current.frame.remove();
      frameRef.current = null;
    }
  }, []);
  const ids = field.type === "gallery" ? (attachmentIds(value) ? value : []) : (attachmentId(value) ? [value] : []);
  function open() {
    const factory = (window as Window & {wp?: {media?: Factory}}).wp?.media;
    if (!available || typeof factory !== "function") { setNotice(messages.mediaUnavailable); return; }
    if (timer.current !== null) { clearTimeout(timer.current); timer.current = null; }
    dispose();
    setNotice("");
    try {
      const frame = factory({title: field.label, button:{text:messages.selectMedia}, multiple:field.type === "gallery" ? "add" : false, library:{type:field.mimeTypes}});
      const select = () => {
        try {
          const selected = frame.state().get("selection").toJSON();
          if (!Array.isArray(selected) || selected.length < 1 ||
              (field.type === "gallery" ? selected.length > field.maxItems : selected.length !== 1)) throw new Error("invalid selection");
          const next: number[] = [];
          for (const item of selected) {
            if (typeof item !== "object" || item === null || !attachmentId(item.id) ||
                typeof item.mime !== "string" || !field.mimeTypes.includes(item.mime)) throw new Error("invalid attachment");
            next.push(item.id);
          }
          if (!attachmentIds(next)) throw new Error("invalid attachments");
          latest.current(field.type === "gallery" ? next : next[0]!);
          setNotice("");
        } catch { setNotice(messages.invalidValue); }
      };
      // Core can emit close before select; defer cleanup until the event stack finishes.
      const close = () => {
        timer.current = setTimeout(() => {
          timer.current = null;
          dispose();
          trigger.current?.focus();
        },0);
      };
      frameRef.current = {frame,select,close};
      frame.on("select",select);
      frame.on("close",close);
      frame.open();
    } catch { dispose(); setNotice(messages.mediaUnavailable); }
  }
  function update(next: number[]) {
    setNotice("");
    change(field.type === "gallery" ? next : next[0] ?? null);
  }
  function move(index: number, offset: number) {
    const next = [...ids];
    const other = index + offset;
    if (other < 0 || other >= next.length) return;
    [next[index],next[other]] = [next[other]!,next[index]!];
    update(next);
  }
  return <div className="cc-media-control" aria-describedby={describedBy} aria-invalid={!!error}>
    {ids.length > 0 && <ol className="cc-media-list">{ids.map((id,index) =>
      <li key={id}><span>{messages.mediaReference}: {id}</span>
        {available && <div className="cc-media-actions">
          {field.type === "gallery" && <>
            <Button type="button" variant="outline" disabled={index === 0} onClick={() => move(index,-1)} aria-label={messages.moveEarlier + " " + id}>{messages.moveEarlier}</Button>
            <Button type="button" variant="outline" disabled={index === ids.length - 1} onClick={() => move(index,1)} aria-label={messages.moveLater + " " + id}>{messages.moveLater}</Button>
          </>}
          <Button type="button" variant="outline" onClick={() => update(ids.filter(item => item !== id))} aria-label={messages.removeMedia + " " + id}>{messages.removeMedia}</Button>
        </div>}
      </li>)}</ol>}
    {field.type === "gallery" && <p className="cc-field-help">{ids.length} / {field.maxItems}</p>}
    <Button ref={trigger} type="button" variant="outline" disabled={!available} onClick={open}>{messages.selectMedia}</Button>
    {!available && <p className="cc-field-help">{messages.mediaUnavailable}</p>}
    {notice && <p className="cc-field-error" role="alert">{notice}</p>}
  </div>;
}
