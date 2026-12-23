(() => {
  const preferenceKey = 'ham-theme-preference';
  const allowedPreferences = ['light', 'dark', 'system'];
  const readPreference = () => {
    try {
      const storedPreference = window.localStorage.getItem(preferenceKey);
      return allowedPreferences.includes(storedPreference) ? storedPreference : 'system';
    } catch (error) {
      console.error('Unable to read the saved theme preference.', error);
      return 'system';
    }
  };
  let preference = readPreference();

  const systemTheme = window.matchMedia
    ? window.matchMedia('(prefers-color-scheme: dark)')
    : { matches: false };
  const applyTheme = (selectedPreference) => {
    const theme = selectedPreference === 'system'
      ? systemTheme.matches ? 'dark' : 'light'
      : selectedPreference;
    document.documentElement.dataset.theme = theme;
    document.documentElement.dataset.bsTheme = theme;
    window.dispatchEvent(new CustomEvent('ham-theme-change', {
      detail: { preference: selectedPreference, theme }
    }));
  };

  applyTheme(preference);
  const handleSystemThemeChange = () => {
    preference = readPreference();
    if (preference === 'system') applyTheme(preference);
  };
  if (typeof systemTheme.addEventListener === 'function') {
    systemTheme.addEventListener('change', handleSystemThemeChange);
  } else if (typeof systemTheme.addListener === 'function') {
    systemTheme.addListener(handleSystemThemeChange);
  }
  window.addEventListener('storage', (event) => {
    if (event.key !== preferenceKey) return;
    preference = allowedPreferences.includes(event.newValue) ? event.newValue : 'system';
    applyTheme(preference);
  });
})();
