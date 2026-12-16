// Kleine Helfer. Alle Seiten funktionieren auch ohne JavaScript.
for (const el of document.querySelectorAll('[data-confirm]')) {
  el.addEventListener(el.tagName === 'FORM' ? 'submit' : 'click', (ev) => {
    if (!confirm(el.dataset.confirm)) ev.preventDefault();
  });
}

// Passwort anzeigen
for (const input of document.querySelectorAll('[data-reveal]')) {
  const wrap = document.createElement('div');
  wrap.className = 'reveal';
  input.before(wrap);
  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = 'Anzeigen';
  button.setAttribute('aria-controls', input.id);
  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Verbergen' : 'Anzeigen';
  });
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
