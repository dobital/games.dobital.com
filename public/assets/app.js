// Kleine Helfer. Alle Seiten funktionieren auch ohne JavaScript.
for (const el of document.querySelectorAll('[data-confirm]')) {
  el.addEventListener(el.tagName === 'FORM' ? 'submit' : 'click', (ev) => {
    if (!confirm(el.dataset.confirm)) ev.preventDefault();
  });
}

const root = document.documentElement;
const words = document.body.dataset;

// Helles und dunkles Design. Ohne eigene Wahl folgt die Seite dem System.
const themeButton = document.querySelector('[data-theme-toggle]');
const themeColor = document.querySelector('meta[name="theme-color"]');
const applyTheme = (theme) => {
  root.dataset.theme = theme;
  themeColor.content = theme === 'dark' ? '#0d1a2d' : '#0062c4';
  if (themeButton) {
    themeButton.title = theme === 'dark' ? themeButton.dataset.toLight : themeButton.dataset.toDark;
    themeButton.setAttribute('aria-label', themeButton.title);
  }
};
const system = matchMedia('(prefers-color-scheme: dark)');
const storedTheme = () => {
  try {
    return localStorage.getItem('theme');
  } catch {
    return null;
  }
};
applyTheme(root.dataset.theme === 'dark' ? 'dark' : 'light');
system.addEventListener('change', () => {
  if (!storedTheme()) applyTheme(system.matches ? 'dark' : 'light');
});
if (themeButton) {
  themeButton.hidden = false;
  themeButton.addEventListener('click', () => {
    const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    applyTheme(theme);
    try {
      localStorage.setItem('theme', theme);
    } catch {
      // gilt dann nur bis zum nächsten Seitenaufruf
    }
  });
}

// Sprachwahl: schließt bei Klick daneben und mit Escape. Die Spiele übernehmen die gewählte Sprache.
const langMenu = document.querySelector('[data-lang-menu]');
if (langMenu) {
  document.addEventListener('click', (ev) => {
    if (langMenu.open && !langMenu.contains(ev.target)) langMenu.open = false;
  });
  langMenu.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape' && langMenu.open) {
      langMenu.open = false;
      langMenu.querySelector('summary').focus();
    }
  });
  for (const link of langMenu.querySelectorAll('[data-lang]')) {
    link.addEventListener('click', () => {
      try {
        for (const key of JSON.parse(langMenu.dataset.gameKeys)) localStorage.setItem(key, link.dataset.lang);
      } catch {
        // dann behält jedes Spiel seine eigene Wahl
      }
    });
  }
}

// Begrüßung nach der Uhrzeit des Besuchers
const greeting = document.querySelector('[data-greeting]');
if (greeting) {
  const hour = new Date().getHours();
  const text = hour >= 5 && hour < 11 ? greeting.dataset.morning : hour >= 18 ? greeting.dataset.evening : greeting.dataset.hello;
  const [before, after] = text.split('{name}');
  const name = document.createElement('span');
  name.className = 'arcade';
  name.textContent = greeting.dataset.name;
  greeting.replaceChildren(before, name, after ?? '');
  greeting.dataset.ready = '';
}

// Passwort wiederholen: Abweichung schon beim Tippen melden, dann hält der Browser das Formular an.
// Der Server prüft trotzdem.
for (const repeat of document.querySelectorAll('[data-match]')) {
  const first = document.getElementById(repeat.dataset.match);
  const check = () => repeat.setCustomValidity(repeat.value !== '' && repeat.value !== first.value ? repeat.dataset.mismatch : '');
  first.addEventListener('input', check);
  repeat.addEventListener('input', check);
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
    button.title = show ? words.hidePassword : words.showPassword;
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
    preview.textContent = name.value.trim().toLocaleUpperCase('de') || preview.dataset.namePreview;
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
