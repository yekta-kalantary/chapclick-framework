import { DirectionProvider } from "@radix-ui/react-direction";
import { Button } from "@/components/ui/button";
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from "@/components/ui/card";
import { Dialog, DialogTrigger, DialogContent, DialogTitle, DialogDescription, DialogClose } from "@/components/ui/dialog";
import { SettingsForm } from "@/components/SettingsForm";
import type { Bootstrap } from "@/contracts/bootstrap";

export function App({ config, portals }: { config: Bootstrap; portals: HTMLElement }) {
  const m = config.messages;
  return (
    <DirectionProvider dir={config.dir}>
      <div className="cc-shell" data-chapclick-mounted="" dir={config.dir}>
        <Card>
          <CardHeader>
            <div className="cc-status"><span aria-hidden="true" className="cc-status-dot" />{m.status}</div>
            <CardTitle>{config.title}</CardTitle>
            <CardDescription>{m.description}</CardDescription>
          </CardHeader>
          <CardContent>
            <dl className="cc-metadata cc:grid cc:gap-3 cc:sm:grid-cols-2">
              <div><dt>{m.module}</dt><dd><code dir="ltr">{config.module}</code></dd></div>
              <div><dt>{m.page}</dt><dd><code dir="ltr">{config.page}</code></dd></div>
            </dl>
            {config.schema.nodes.length > 0 && <SettingsForm config={config} />}
          </CardContent>
          <CardFooter>
            <Dialog>
              <DialogTrigger asChild><Button>{m.openDialog}</Button></DialogTrigger>
              <DialogContent container={portals} dir={config.dir}>
                <DialogTitle>{m.dialogTitle}</DialogTitle>
                <DialogDescription>{m.dialogDescription}</DialogDescription>
                <div className="cc:flex cc:justify-end">
                  <DialogClose asChild><Button variant="outline">{m.close}</Button></DialogClose>
                </div>
              </DialogContent>
            </Dialog>
          </CardFooter>
        </Card>
      </div>
    </DirectionProvider>
  );
}
