// Läuft vor dem ersten Zeichnen, damit nichts aufblitzt: gespeicherte Wahl, sonst die Einstellung des Systems
(() => {
  const root = document.documentElement;
  let theme = null;
  try {
    theme = localStorage.getItem('theme');
  } catch {
    // Speicher gesperrt: dann gilt das System
  }
  if (theme !== 'dark' && theme !== 'light') {
    theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  root.dataset.theme = theme;
  root.classList.add('js');
})();
