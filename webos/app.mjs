export function mount(host) {
  const element = document.createElement('div');
  element.className = 'window-content';
  element.style.cssText = 'display:flex;padding:0;overflow:hidden';
  element.textContent = 'Opening Moodle…';
  const session = host.session();
  const owner = host.storage.signedInSubject();
  if (!owner || owner !== host.w.ownerSub) throw Error('Sign in to WebOS to open Moodle.');
  const ready = (async () => {
    const ctx = await host.storage.accountFileContext();
    const valid = () => !host.signal.aborted && ctx.valid() && session === host.session();
    if (!valid()) return;
    const {origin,ticket} = await ctx.files.request('launch',{resource:'moodle',username:session.public.name});
    if (!valid()) return;
    const url = new URL(origin);
    const loopback = url.protocol === 'http:' && ['localhost','127.0.0.1'].includes(url.hostname);
    if (url.origin !== origin || !(url.protocol === 'https:' || loopback) || !/^[\w-]{43}$/.test(ticket))
      throw Error('Moodle launch unavailable.');
    const frame = document.createElement('iframe');
    frame.name = 'moodle-'+crypto.randomUUID();
    frame.title = 'Moodle classroom';
    frame.referrerPolicy = 'no-referrer';
    frame.style.cssText = 'width:100%;height:100%;flex:1;border:0';
    const form = document.createElement('form');
    form.method = 'post';
    form.action = origin+'/auth/webos/launch.php';
    form.target = frame.name;
    const field = document.createElement('input');
    field.type = 'hidden'; field.name = 'ticket'; field.value = ticket;
    form.append(field);
    element.replaceChildren(frame,form);
    form.submit();
    form.remove();
  })();
  return {element,ready,dispose(){element.replaceChildren();}};
}
