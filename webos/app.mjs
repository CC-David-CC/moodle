export function mount(host) {
  const element = document.createElement('div');
  element.className = 'window-content';
  element.style.cssText = 'display:flex;flex-direction:column;padding:0;overflow:hidden';
  element.textContent = 'Opening Classes…';
  const session = host.session();
  const owner = host.storage.signedInSubject();
  if (!owner || owner !== host.w.ownerSub) throw Error('Sign in to WebOS to open Classes.');
  const ready = (async () => {
    const ctx = await host.storage.accountFileContext();
    const valid = () => !host.signal.aborted && ctx.valid() && session === host.session();
    if (!valid()) return;
    const {ticket} = await ctx.files.request('launch',{resource:'moodle',username:session.public.name});
    if (!valid()) return;
    if (!/^[\w-]{43}$/.test(ticket))
      throw Error('Moodle launch unavailable.');
    const frame = document.createElement('iframe');
    frame.name = 'moodle-'+crypto.randomUUID();
    frame.title = 'Classes';
    frame.referrerPolicy = 'no-referrer';
    frame.style.cssText = 'width:100%;height:100%;flex:1;border:0';
    const form = document.createElement('form');
    form.method = 'post';
    form.action = '/moodle/auth/webos/launch.php';
    form.target = frame.name;
    const field = document.createElement('input');
    field.type = 'hidden'; field.name = 'ticket'; field.value = ticket;
    form.append(field);
    const nav = document.createElement('nav');
    nav.setAttribute('aria-label', 'Classes');
    nav.style.cssText = 'display:flex;gap:.5rem;flex-wrap:wrap;padding:.4rem .75rem;border-bottom:1px solid #66727d';
    for (const [label, path] of [
      ['My classes', '/moodle/my/courses.php'],
      ['Browse open classes', '/moodle/auth/webos/classes.php'],
      ['Class calendar', '/moodle/calendar/view.php?view=month'],
    ]) {
      const link = document.createElement('a');
      link.textContent = label;
      link.href = path;
      link.target = frame.name;
      link.style.cssText = 'padding:.35rem .6rem;color:inherit;text-decoration:underline;text-underline-offset:.2em';
      nav.append(link);
    }
    const study = document.createElement('button');
    study.type = 'button';
    study.textContent = 'Ask AI Chat';
    study.addEventListener('click', () => { if (valid()) host.desktop.launch('ai-chat'); });
    nav.append(study);
    nav.style.display = 'none';
    frame.addEventListener('load', () => {
      if (!valid()) return;
      const page = frame.contentDocument;
      if (!page || page.URL === 'about:blank') return;
      nav.style.display = 'flex';
      for (const logout of page.querySelectorAll('#user-action-menu a[href*="/login/logout.php"]')) {
        logout.remove();
      }
      for (const link of nav.querySelectorAll('a')) {
        if (new URL(page.URL).pathname === link.pathname) {
          link.setAttribute('aria-current', 'page');
          link.style.fontWeight = 'bold';
        } else {
          link.removeAttribute('aria-current');
          link.style.fontWeight = '';
        }
      }
    });
    element.replaceChildren(nav,frame,form);
    form.submit();
    form.remove();
  })();
  return {element,ready,dispose(){element.replaceChildren();}};
}
