// Kleine Helfer. Alle Seiten funktionieren auch ohne JavaScript.
for (const el of document.querySelectorAll('[data-confirm]')) {
  el.addEventListener(el.tagName === 'FORM' ? 'submit' : 'click', (ev) => {
    if (!confirm(el.dataset.confirm)) ev.preventDefault();
  });
}

// Passwort anzeigen: Auge, bei sichtbarem Passwort durchgestrichen
const eye = (slash) => `<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>${slash ? '<path d="M4 3l16 18"/>' : ''}</svg>`;
for (const input of document.querySelectorAll('[data-reveal]')) {
  const wrap = document.createElement('div');
  wrap.className = 'reveal';
  input.before(wrap);
  const button = document.createElement('button');
  button.type = 'button';
  button.setAttribute('aria-controls', input.id);
  const reveal = (show) => {
    input.type = show ? 'text' : 'password';
    button.innerHTML = eye(show);
    button.title = show ? 'Passwort verbergen' : 'Passwort anzeigen';
    button.setAttribute('aria-label', button.title);
  };
  reveal(false);
  button.addEventListener('click', () => reveal(input.type === 'password'));
  const focused = document.activeElement === input;
  wrap.append(input, button);
  if (focused) input.focus();
}

// Spielname: Vorschau in der Bestenliste und Prüfung, ob er frei ist
const name = document.querySelector('[data-name-check]');
if (name) {
  const preview = document.querySelector('[data-name-preview]');
  const state = document.querySelector('[data-name-state]');
  let timer = 0;
  let latest = 0;
  const show = () => {
    preview.textContent = name.value.trim().toLocaleUpperCase('de') || 'DEIN NAME';
  };
  const check = async () => {
    const id = ++latest;
    const value = name.value.trim();
    if (value.length < name.minLength) {
      state.textContent = '';
      return;
    }
    try {
      const res = await fetch(`/name-frei?name=${encodeURIComponent(value)}`);
      const data = await res.json();
      if (id !== latest || !data.ok) return;
      state.textContent = data.message;
      state.className = data.free ? 'good' : 'error';
    } catch {
      // ohne Verbindung prüft der Server beim Absenden
    }
  };
  name.addEventListener('input', () => {
    show();
    clearTimeout(timer);
    timer = setTimeout(check, 350);
  });
  show();
}
