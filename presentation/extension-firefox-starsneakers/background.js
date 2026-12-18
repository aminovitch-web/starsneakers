function createMenus() {
  browser.menus.removeAll().then(() => {
    for (const [id, label] of [
      ['malik', 'Malik Diarra'],
      ['theo', 'Théo Mbala'],
      ['yanis', 'Yanis Traoré'],
    ]) {
      browser.menus.create({
        id: `starsneakers-fill-${id}`,
        title: `Star Sneakers : remplir avec ${label}`,
        contexts: ['page', 'editable'],
        documentUrlPatterns: ['http://localhost/*', 'http://127.0.0.1/*'],
      });
    }
  }).catch((error) => console.error('Impossible de créer le menu Star Sneakers.', error));
}

browser.runtime.onInstalled.addListener(createMenus);
browser.runtime.onStartup.addListener(createMenus);

browser.menus.onClicked.addListener((info, tab) => {
  const prefix = 'starsneakers-fill-';
  if (!tab?.id || typeof info.menuItemId !== 'string' || !info.menuItemId.startsWith(prefix)) return;

  browser.tabs.sendMessage(tab.id, {
    type: 'starsneakers-fill-form',
    player: info.menuItemId.slice(prefix.length),
  }).catch(() => {});
});
